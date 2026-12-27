<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Builder\ViewHelper;
use PHPUnit\Framework\TestCase;

class ViewHelperTest extends TestCase
{
    public function test_어두운_배경색을_구분한다(): void
    {
        $this->assertTrue(ViewHelper::isDark('#0b2a6b'));
        $this->assertFalse(ViewHelper::isDark('#ffffff'));
        $this->assertFalse(ViewHelper::isDark('잘못된값'));
    }

    public function test_위험한_링크는_막는다(): void
    {
        $this->assertSame('#', ViewHelper::safeUrl('javascript:alert(1)'));
        $this->assertSame('#apply', ViewHelper::safeUrl('#apply'));
        $this->assertSame('https://example.com', ViewHelper::safeUrl('https://example.com'));
        $this->assertSame('tel:01012345678', ViewHelper::safeUrl('tel:01012345678'));
    }

    public function test_앵커_별칭은_실제_앵커로_바꾼다(): void
    {
        $aliases = ['#form' => '#apply'];

        $this->assertSame('#apply', ViewHelper::safeUrl('#form', $aliases));
        $this->assertSame('#other', ViewHelper::safeUrl('#other', $aliases));
    }

    public function test_유튜브_주소를_embed_주소로_바꾼다(): void
    {
        $expected = 'https://www.youtube.com/embed/dQw4w9WgXcQ';

        $this->assertSame($expected, ViewHelper::youtubeEmbedUrl('https://youtu.be/dQw4w9WgXcQ'));
        $this->assertSame($expected, ViewHelper::youtubeEmbedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10'));
        $this->assertSame($expected, ViewHelper::youtubeEmbedUrl('https://youtube.com/shorts/dQw4w9WgXcQ'));
        $this->assertNull(ViewHelper::youtubeEmbedUrl('https://example.com/video'));
    }

    public function test_배경이미지_주소에_따옴표가_있으면_버린다(): void
    {
        $this->assertSame('/storage/uploads/a.jpg', ViewHelper::safeImageUrl('/storage/uploads/a.jpg'));
        $this->assertSame('', ViewHelper::safeImageUrl("x'); color: red"));
    }

    public function test_슬래시_두_개로_시작하는_외부_주소는_막는다(): void
    {
        $this->assertSame('#', ViewHelper::safeUrl('//evil.example.com'));
        $this->assertSame('/p/event', ViewHelper::safeUrl('/p/event'));
        $this->assertSame('', ViewHelper::safeImageUrl('//evil.example.com/a.jpg'));
        $this->assertSame('/storage/a.jpg', ViewHelper::safeImageUrl('/storage/a.jpg'));
    }

    public function test_색이_형식에_맞지_않으면_기본색을_쓴다(): void
    {
        $this->assertSame('#123abc', ViewHelper::safeColor('#123abc', '#ffffff'));
        $this->assertSame('#ffffff', ViewHelper::safeColor('red;background:url(x)', '#ffffff'));
    }

    public function test_이미지는_http_주소를_쓰지_않는다(): void
    {
        $this->assertSame('', ViewHelper::safeImageUrl('http://example.com/a.jpg'));
        $this->assertSame('https://example.com/a.jpg', ViewHelper::safeImageUrl('https://example.com/a.jpg'));
    }
}
