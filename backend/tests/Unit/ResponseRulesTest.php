<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** 응답은 ApiResponse 로만, HTTP 상태는 ResultCode 에서만, 한글 문구는 lang 에만 있는지 소스를 읽어 검사해요. */
class ResponseRulesTest extends TestCase
{
    /** 응답을 만드는 한 곳. 여기만 규칙 1, 2 예외예요. */
    private const RESPONSE_FILES = [
        'Enums/ResultCode.php',
        'Http/Responses/ApiResponse.php',
        'Exceptions/ApiException.php',
        'Exceptions/ApiExceptionRenderer.php',
    ];

    /** 에셋 입력 폼의 항목 이름(라벨)은 화면 구성 정보라 규칙 3 에서 빼요. */
    private const KOREAN_ALLOWED_DIRS = [
        'Builder/SectionTypes/',
    ];

    public function test_json_응답은_api_response_로만_만든다(): void
    {
        $patterns = [
            '/response\(\)\s*->\s*(json|noContent)\s*\(/' => 'response()->json / noContent 대신 ApiResponse 를 쓰세요',
            '/\babort(_if|_unless)?\s*\(/' => 'abort() 대신 throw new ApiException(ResultCode::...) 를 쓰세요',
            '/new\s+JsonResponse\b/' => 'new JsonResponse 대신 ApiResponse 를 쓰세요',
            '/::withMessages\s*\(/' => 'ValidationException::withMessages 대신 ApiException::forField 를 쓰세요',
        ];

        $this->assertNoViolations($this->scan($patterns, self::RESPONSE_FILES));
    }

    public function test_http_상태는_result_code_에서만_정한다(): void
    {
        $patterns = [
            '/Response::HTTP_[A-Z_]+/' => 'HTTP 상태는 ResultCode::status() 에서만 정하세요',
            '/,\s*[1-5]\d\d\s*[,)]/' => 'HTTP 상태 숫자를 직접 쓰지 말고 ResultCode 를 쓰세요',
            '/(setStatusCode|status)\s*\(\s*[1-5]\d\d\b/' => 'HTTP 상태 숫자를 직접 쓰지 말고 ResultCode 를 쓰세요',
        ];

        $this->assertNoViolations($this->scan($patterns, self::RESPONSE_FILES));
    }

    public function test_화면에_나가는_한글_문구는_lang_파일에만_둔다(): void
    {
        $found = [];

        foreach ($this->phpFiles() as $relative => $path) {
            if ($this->startsWithAny($relative, self::KOREAN_ALLOWED_DIRS)) {
                continue;
            }

            foreach (token_get_all(file_get_contents($path)) as $token) {
                if (is_array($token)
                    && in_array($token[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)
                    && preg_match('/[\x{AC00}-\x{D7A3}]/u', $token[1])) {
                    $found[] = "{$relative}:{$token[2]}  한글 문구는 lang/ko 로 옮기고 __() 나 ResultCode 로 쓰세요\n    ".trim($token[1]);
                }
            }
        }

        $this->assertNoViolations($found);
    }

    // ---------------------------------------------------------------------

    /** 주석과 문자열을 지운 코드에서 패턴을 찾아요. (줄 번호는 그대로) */
    private function scan(array $patterns, array $skipFiles): array
    {
        $found = [];

        foreach ($this->phpFiles() as $relative => $path) {
            if (in_array($relative, $skipFiles, true)) {
                continue;
            }

            $lines = explode("\n", $this->codeOnly(file_get_contents($path)));

            foreach ($lines as $index => $line) {
                foreach ($patterns as $pattern => $hint) {
                    if (preg_match($pattern, $line)) {
                        $found[] = "{$relative}:".($index + 1)."  {$hint}\n    ".trim($line);
                    }
                }
            }
        }

        return $found;
    }

    private function codeOnly(string $source): string
    {
        $code = '';

        foreach (token_get_all($source) as $token) {
            if (! is_array($token)) {
                $code .= $token;

                continue;
            }

            [$id, $text] = $token;
            $newlines = str_repeat("\n", substr_count($text, "\n"));

            $code .= match ($id) {
                T_COMMENT, T_DOC_COMMENT => $newlines,
                T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE => "''".$newlines,
                default => $text,
            };
        }

        return $code;
    }

    /** @return array<string, string> app 기준 상대 경로 => 실제 경로 */
    private function phpFiles(): array
    {
        $root = dirname(__DIR__, 2).'/app/';
        $files = [];

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $files[str_replace($root, '', $file->getPathname())] = $file->getPathname();
            }
        }

        ksort($files);

        return $files;
    }

    private function startsWithAny(string $value, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if (str_starts_with($value, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function assertNoViolations(array $found): void
    {
        $this->assertSame([], $found, "응답 규칙 위반:\n".implode("\n", $found));
    }
}
