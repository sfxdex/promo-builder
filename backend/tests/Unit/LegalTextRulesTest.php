<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** 법적 문구가 lang/ko/legal.php 밖에 있으면 실패해요. (AGENTS.md "법적 문구 규칙", 프론트는 LegalTextRules.spec.js) */
class LegalTextRulesTest extends TestCase
{
    /**
     * 법적 문구로 보는 말. 하나라도 들어 있으면 법적 문구로 봐요.
     * 프론트 검사(LegalTextRules.spec.js)의 목록과 같게 유지해요.
     */
    public const LEGAL_PATTERN = '/(약관|개인정보|처리방침|수집\s?항목|수집\s?목적|보유\s?기간|보관\s?기간|이용\s?기간|파기|제\s?3\s?자|위탁|동의합니다|동의하지\s?않|거부할\s?권리|법정대리인|통보\s?없이)/u';

    /** 검사하는 코드 폴더 */
    private const CODE_DIRS = ['app', 'resources/views', 'public/builder', 'routes', 'config', 'database'];

    /** 법적 문구를 둘 수 있는 문구 파일. validation.php 는 "동의해 주세요" 같은 입력 에러 문구라 허용해요. */
    private const LANG_ALLOWED = ['legal.php', 'validation.php'];

    public function test_코드에는_법적_문구를_직접_쓰지_않는다(): void
    {
        $found = [];

        foreach (self::CODE_DIRS as $dir) {
            foreach ($this->files($dir) as $relative => $path) {
                foreach ($this->legalLines($path) as [$line, $text]) {
                    $found[] = "{$relative}:{$line}  법적 문구는 lang/ko/legal.php 로 옮기고 __('legal.…') 로 쓰세요\n    {$text}";
                }
            }
        }

        $this->assertNoViolations($found);
    }

    public function test_법적_문구는_legal_php_에만_둔다(): void
    {
        $found = [];

        foreach ($this->files('lang') as $relative => $path) {
            if (in_array(basename($relative), self::LANG_ALLOWED, true)) {
                continue;
            }

            foreach ($this->legalLines($path) as [$line, $text]) {
                $found[] = "{$relative}:{$line}  법적 문구는 lang/ko/legal.php 에만 두세요\n    {$text}";
            }
        }

        $this->assertNoViolations($found);
    }

    public function test_검사기가_법적_문구를_찾아낸다(): void
    {
        // 검사기가 고장 나서 아무것도 못 찾는 상황을 막는 확인이에요.
        $this->assertMatchesRegularExpression(self::LEGAL_PATTERN, '개인정보 수집 및 이용에 동의합니다.');
        $this->assertMatchesRegularExpression(self::LEGAL_PATTERN, '보유 기간: 탈퇴 시 파기');
        $this->assertDoesNotMatchRegularExpression(self::LEGAL_PATTERN, '이메일을 입력해 주세요.');

        $php = "<?php\n// 개인정보 설명 주석은 괜찮아요\n\$a = '이용약관에 동의합니다';\n";
        $this->assertSame([[3, "\$a = '이용약관에 동의합니다';"]], $this->legalLinesIn('sample.php', $php));

        $blade = "{{-- 약관 주석 --}}\n<p>개인정보 수집에 동의합니다</p>\n";
        $this->assertSame([[2, '<p>개인정보 수집에 동의합니다</p>']], $this->legalLinesIn('sample.blade.php', $blade));
    }

    // ---------------------------------------------------------------------

    /** @return array<int, array{0: int, 1: string}> [줄 번호, 그 줄] */
    private function legalLines(string $path): array
    {
        return $this->legalLinesIn($path, (string) file_get_contents($path));
    }

    /** @return array<int, array{0: int, 1: string}> */
    private function legalLinesIn(string $path, string $source): array
    {
        $lines = explode("\n", $source);
        $hits = [];

        foreach ($this->lineNumbersWithLegalText($path, $source) as $number) {
            $hits[$number] = [$number, trim($lines[$number - 1] ?? '')];
        }

        ksort($hits);

        return array_values($hits);
    }

    /** 주석을 뺀 부분에서 법적 문구가 있는 줄 번호들 */
    private function lineNumbersWithLegalText(string $path, string $source): array
    {
        if (str_ends_with($path, '.blade.php')) {
            return $this->matchLines($this->blankComments($source, ['/\{\{--.*?--\}\}/s', '/<!--.*?-->/s']));
        }

        if (str_ends_with($path, '.php')) {
            $numbers = [];
            foreach (token_get_all($source) as $token) {
                if (is_array($token)
                    && in_array($token[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML], true)
                    && preg_match(self::LEGAL_PATTERN, $token[1])) {
                    // 여러 줄 문자열이면 실제로 걸린 줄을 찾아요.
                    foreach (explode("\n", $token[1]) as $offset => $part) {
                        if (preg_match(self::LEGAL_PATTERN, $part)) {
                            $numbers[] = $token[2] + $offset;
                        }
                    }
                }
            }

            return $numbers;
        }

        // js, css
        return $this->matchLines($this->blankComments($source, ['#/\*.*?\*/#s', '#(?<!:)//[^\n]*#']));
    }

    /** 주석을 같은 줄 수의 빈칸으로 바꿔요. (줄 번호가 밀리지 않게) */
    private function blankComments(string $source, array $patterns): string
    {
        foreach ($patterns as $pattern) {
            $source = (string) preg_replace_callback($pattern, fn ($m) => preg_replace('/[^\n]/', ' ', $m[0]), $source);
        }

        return $source;
    }

    private function matchLines(string $source): array
    {
        $numbers = [];
        foreach (explode("\n", $source) as $index => $line) {
            if (preg_match(self::LEGAL_PATTERN, $line)) {
                $numbers[] = $index + 1;
            }
        }

        return $numbers;
    }

    /** @return array<string, string> 상대 경로 => 전체 경로 */
    private function files(string $dir): array
    {
        $base = dirname(__DIR__, 2);
        $root = $base.'/'.$dir;
        $files = [];

        if (! is_dir($root)) {
            return $files;
        }

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if (preg_match('/\.(php|js|css)$/', $file->getFilename())) {
                $files[substr($file->getPathname(), strlen($base) + 1)] = $file->getPathname();
            }
        }

        ksort($files);

        return $files;
    }

    private function assertNoViolations(array $found): void
    {
        $this->assertSame([], $found, "법적 문구 규칙 위반:\n".implode("\n", $found));
    }
}
