<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/** 모든 라우트에 같은 메서드·주소로 호출하는 테스트가 하나 이상 있는지 검사해요. */
class RouteCoverageTest extends TestCase
{
    /** 우리가 만든 라우트만 검사해요. (Laravel, Sanctum 기본 라우트 제외) */
    private const CHECK_PREFIXES = ['api/', 'auth/', 'p/', 'preview/'];

    public function test_모든_라우트에_테스트가_있다(): void
    {
        $testSource = $this->allTestSource();
        $missing = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if (! $this->shouldCheck($uri)) {
                continue;
            }

            $methods = array_diff($route->methods(), ['HEAD']);

            if (! $this->isTested($testSource, $methods, $uri)) {
                $missing[] = implode('|', $methods).' /'.$uri;
            }
        }

        $this->assertSame([], $missing, "테스트가 없는 라우트가 있어요:\n".implode("\n", $missing));
    }

    private function shouldCheck(string $uri): bool
    {
        foreach (self::CHECK_PREFIXES as $prefix) {
            if (str_starts_with($uri, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function isTested(string $source, array $methods, string $uri): bool
    {
        // {page} 같은 자리는 {$page->id}, 3, event 처럼 아무 값이나 들어와도 되게
        $parts = explode('/', $uri);
        $pattern = implode('/', array_map(
            fn ($part) => preg_match('/^\{.+\}$/', $part) ? '[^\/\'"\s?]+' : preg_quote($part, '#'),
            $parts
        ));

        // getJson / postJson / get / post ... 같은 메서드 이름
        $verbs = implode('|', array_map('strtolower', $methods));

        return (bool) preg_match('#->('.$verbs.')(Json)?\(\s*["\']/'.$pattern.'(\?[^"\']*)?["\']#i', $source);
    }

    private function allTestSource(): string
    {
        $source = '';

        foreach (Finder::create()->files()->in(base_path('tests'))->name('*.php') as $file) {
            if ($file->getFilename() === 'RouteCoverageTest.php') {
                continue;
            }
            $source .= $file->getContents()."\n";
        }

        return $source;
    }
}
