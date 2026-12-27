<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** 주석 한 덩어리가 설명 2줄을 넘으면 실패해요. @property 같은 타입 표시 줄은 세지 않아요. (AGENTS.md "주석 규칙") */
class CommentRulesTest extends TestCase
{
    public const MAX_LINES = 2;

    private const TYPE_TAG = '/^@(property|param|return|var|extends|mixin|use|template|throws|implements|method|phpstan|see|deprecated)\b/';

    private const PATHS = ['app', 'routes', 'database', 'lang', 'resources/views', 'public/builder', 'tests', 'config/builder.php', 'bootstrap/app.php'];

    public function test_주석은_2줄까지만_쓴다(): void
    {
        $found = [];

        foreach ($this->files() as $relative => $path) {
            foreach ($this->longComments($path, (string) file_get_contents($path)) as [$line, $count]) {
                $found[] = "{$relative}:{$line}  주석 {$count}줄 (최대 ".self::MAX_LINES.'줄). 요약하거나 함수 이름으로 풀어 주세요.';
            }
        }

        $this->assertSame([], $found, "주석 규칙 위반:\n".implode("\n", $found));
    }

    public function test_검사기가_긴_주석을_찾아낸다(): void
    {
        $php = "<?php\n/**\n * 하나\n * 둘\n * 셋\n */\nclass A {}\n// 하나\n// 둘\n/**\n * 설명\n * @property int \$id\n * @property string \$name\n */\n";
        $this->assertSame([[2, 3]], $this->longComments('a.php', $php));

        $js = "/* 하나\n둘\n셋 */\n// 하나\n// 둘\n// 셋\n";
        $this->assertSame([[1, 3], [4, 3]], $this->longComments('a.js', $js));
    }

    // ---------------------------------------------------------------------

    /** @return array<int, array{0: int, 1: int}> [시작 줄, 설명 줄 수] */
    private function longComments(string $path, string $source): array
    {
        $blocks = str_ends_with($path, '.php') && ! str_ends_with($path, '.blade.php')
            ? $this->phpComments($source)
            : $this->textComments($source, str_ends_with($path, '.blade.php') ? '/\{\{--.*?--\}\}|<!--.*?-->/s' : '#/\*.*?\*/|<!--.*?-->#s');

        $long = [];
        foreach ($blocks as [$line, $text]) {
            $count = $this->proseLines($text);
            if ($count > self::MAX_LINES) {
                $long[] = [$line, $count];
            }
        }

        return $long;
    }

    /** @return array<int, array{0: int, 1: string}> 이어진 // 줄은 한 덩어리로 봐요. */
    private function phpComments(string $source): array
    {
        $blocks = [];
        $group = null;

        foreach (token_get_all($source) as $token) {
            if (! is_array($token)) {
                $group = $this->flush($blocks, $group);

                continue;
            }

            [$type, $text, $line] = $token;
            $isLineComment = $type === T_COMMENT && (str_starts_with($text, '//') || str_starts_with($text, '#'));

            if ($type === T_WHITESPACE) {
                if (substr_count($text, "\n") > 1) {
                    $group = $this->flush($blocks, $group);
                }
            } elseif ($isLineComment && $group !== null && $line === $group['end'] + 1) {
                $group['text'] .= "\n".$text;
                $group['end'] = $line;
            } elseif ($isLineComment) {
                $group = $this->flush($blocks, $group);
                $group = ['start' => $line, 'end' => $line, 'text' => $text];
            } else {
                $group = $this->flush($blocks, $group);
                if ($type === T_COMMENT || $type === T_DOC_COMMENT) {
                    $blocks[] = [$line, $text];
                }
            }
        }

        $this->flush($blocks, $group);

        return $blocks;
    }

    private function flush(array &$blocks, ?array $group): null
    {
        if ($group !== null) {
            $blocks[] = [$group['start'], $group['text']];
        }

        return null;
    }

    /** @return array<int, array{0: int, 1: string}> */
    private function textComments(string $source, string $blockPattern): array
    {
        $blocks = [];
        preg_match_all($blockPattern, $source, $matches, PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as [$text, $offset]) {
            $blocks[] = [substr_count(substr($source, 0, $offset), "\n") + 1, $text];
        }

        $lines = explode("\n", $source);
        for ($i = 0; $i < count($lines); $i++) {
            if (! preg_match('#^\s*//#', $lines[$i])) {
                continue;
            }
            $start = $i;
            while ($i + 1 < count($lines) && preg_match('#^\s*//#', $lines[$i + 1])) {
                $i++;
            }
            $blocks[] = [$start + 1, implode("\n", array_slice($lines, $start, $i - $start + 1))];
        }

        usort($blocks, fn ($a, $b) => $a[0] <=> $b[0]);

        return $blocks;
    }

    private function proseLines(string $comment): int
    {
        $count = 0;
        foreach (explode("\n", $comment) as $line) {
            $text = trim((string) preg_replace('#^\s*(/\*\*?|\*/|\*|//|\#|<!--|\{\{--)|(\*/|-->|--\}\})\s*$#', '', $line));
            if ($text !== '' && ! preg_match(self::TYPE_TAG, $text)) {
                $count++;
            }
        }

        return $count;
    }

    /** @return array<string, string> */
    private function files(): array
    {
        $base = dirname(__DIR__, 2);
        $files = [];

        foreach (self::PATHS as $path) {
            $full = $base.'/'.$path;
            if (is_file($full)) {
                $files[$path] = $full;

                continue;
            }
            if (! is_dir($full)) {
                continue;
            }
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($full, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
                if (preg_match('/\.(php|js|css)$/', $file->getFilename())) {
                    $files[substr($file->getPathname(), strlen($base) + 1)] = $file->getPathname();
                }
            }
        }

        ksort($files);

        return $files;
    }
}
