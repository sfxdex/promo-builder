<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** 사용자에게 보이는 문구에 해요체가 있으면 실패해요. (AGENTS.md "문구 톤앤매너", 프론트는 ToneRules.spec.js) */
class ToneRulesTest extends TestCase
{
    /** 해요체 끝맺음. "주세요", "보세요" 처럼 정중한 요청은 허용해요. */
    public const CASUAL_PATTERN = '/(해|어|아|에|예|돼|줘|봐|와|가|져|워|네|게|래|대|지|죠|려|까|나|써|겨|춰|둬|거|군|커|파|빠|내|러|라|싸|떠|퍼|잖|데)요(?=[\s.,!?\'"<)`]|$)/u';

    private const DIRS = ['lang/ko', 'resources/views', 'app/Builder'];

    public function test_서비스_문구는_정중한_표현으로_쓴다(): void
    {
        $found = [];

        foreach (self::DIRS as $dir) {
            foreach ($this->files($dir) as $relative => $path) {
                foreach ($this->casualLines($path, (string) file_get_contents($path)) as [$line, $text]) {
                    $found[] = "{$relative}:{$line}  해요체 대신 정중한 표현(합니다, 해 주세요)으로 써 주세요\n    {$text}";
                }
            }
        }

        $this->assertSame([], $found, "문구 톤앤매너 위반:\n".implode("\n", $found));
    }

    public function test_검사기가_해요체를_찾아낸다(): void
    {
        $this->assertMatchesRegularExpression(self::CASUAL_PATTERN, '저장했어요.');
        $this->assertMatchesRegularExpression(self::CASUAL_PATTERN, '삭제할까요?');
        $this->assertMatchesRegularExpression(self::CASUAL_PATTERN, '이미 사용 중인 주소예요.');
        $this->assertDoesNotMatchRegularExpression(self::CASUAL_PATTERN, '저장했습니다. 다시 시도해 주세요.');
        $this->assertDoesNotMatchRegularExpression(self::CASUAL_PATTERN, '첫 페이지를 만들어 보세요.');

        $php = "<?php\n// 주석은 해요체여도 괜찮아요\n\$a = '저장했어요.';\n";
        $this->assertSame([[3, "\$a = '저장했어요.';"]], $this->casualLines('sample.php', $php));
    }

    // ---------------------------------------------------------------------

    /** @return array<int, array{0: int, 1: string}> */
    private function casualLines(string $path, string $source): array
    {
        $lines = explode("\n", $source);
        $numbers = [];

        if (str_ends_with($path, '.blade.php')) {
            $blank = fn ($m) => preg_replace('/[^\n]/', ' ', $m[0]);
            $text = (string) preg_replace_callback('/\{\{--.*?--\}\}|<!--.*?-->/s', $blank, $source);
            foreach (explode("\n", $text) as $index => $line) {
                if (preg_match(self::CASUAL_PATTERN, $line)) {
                    $numbers[] = $index + 1;
                }
            }
        } else {
            foreach (token_get_all($source) as $token) {
                if (is_array($token) && in_array($token[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML], true)) {
                    foreach (explode("\n", $token[1]) as $offset => $part) {
                        if (preg_match(self::CASUAL_PATTERN, $part)) {
                            $numbers[] = $token[2] + $offset;
                        }
                    }
                }
            }
        }

        $result = [];
        foreach (array_unique($numbers) as $number) {
            $result[] = [$number, trim($lines[$number - 1] ?? '')];
        }

        return $result;
    }

    /** @return array<string, string> */
    private function files(string $dir): array
    {
        $base = dirname(__DIR__, 2);
        $files = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base.'/'.$dir, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if (str_ends_with($file->getFilename(), '.php')) {
                $files[substr($file->getPathname(), strlen($base) + 1)] = $file->getPathname();
            }
        }

        ksort($files);

        return $files;
    }
}
