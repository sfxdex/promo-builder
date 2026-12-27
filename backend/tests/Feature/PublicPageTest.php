<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicPageTest extends TestCase
{
    use RefreshDatabase;

    private function publishedPage(array $attributes = []): Page
    {
        return Page::factory()->published([
            [
                'type' => 'main_banner',
                'content' => [
                    'title' => '{기간} 특별 이벤트',
                    'button_text' => '신청',
                    'button_link' => 'javascript:alert(1)',
                    'background_color' => '#0b2a6b',
                ],
            ],
        ])->create($attributes);
    }

    public function test_발행된_페이지를_보여준다(): void
    {
        $page = $this->publishedPage(['slug' => 'event']);
        $snapshot = $page->published_snapshot;
        $snapshot['variables'] = [['key' => '기간', 'value' => '1월 한정']];
        $page->update(['published_snapshot' => $snapshot]);

        $response = $this->get('/p/event')
            ->assertOk()
            ->assertSee('1월 한정 특별 이벤트'); // {기간} 변수가 바뀌어야 해요

        $this->assertStringContainsString('max-age=60', $response->headers->get('Cache-Control'));
    }

    public function test_위험한_링크는_공개_페이지에_그대로_나가지_않는다(): void
    {
        $this->publishedPage(['slug' => 'event']);

        $this->get('/p/event')
            ->assertOk()
            ->assertDontSee('javascript:alert(1)', false);
    }

    public function test_신청_앵커_별칭은_신청_폼으로_연결된다(): void
    {
        Page::factory()->published([
            ['type' => 'main_banner', 'content' => ['title' => '이벤트', 'button_text' => '신청', 'button_link' => '#신청']],
        ])->create(['slug' => 'event']);

        $this->get('/p/event')
            ->assertOk()
            ->assertSee('href="#apply"', false);
    }

    public function test_공유_설명과_썸네일을_meta_태그로_넣는다(): void
    {
        $page = $this->publishedPage(['slug' => 'event']);
        $snapshot = $page->published_snapshot;
        $snapshot['og_description'] = '1월 한정 할인 이벤트';
        $snapshot['og_image'] = '/storage/uploads/share.jpg';
        $page->update(['published_snapshot' => $snapshot]);

        $this->get('/p/event')
            ->assertOk()
            ->assertSee('<meta name="description" content="1월 한정 할인 이벤트">', false)
            ->assertSee('<meta property="og:description" content="1월 한정 할인 이벤트">', false)
            // 카카오톡 같은 다른 사이트가 가져가야 해서 전체 주소로 바꿔요.
            ->assertSee('<meta property="og:image" content="'.url('/storage/uploads/share.jpg').'">', false);
    }

    public function test_초안_페이지는_404(): void
    {
        Page::factory()->create(['slug' => 'draft-page']);

        $this->get('/p/draft-page')->assertNotFound();
    }

    public function test_시작_전이면_오픈_전_안내를_보여준다(): void
    {
        $this->publishedPage(['slug' => 'soon', 'starts_at' => now()->addDay()]);

        $this->get('/p/soon')->assertOk()->assertSee(__('builder.public_page.not_started_title'));
    }

    public function test_종료되면_종료_안내를_보여준다(): void
    {
        $this->publishedPage(['slug' => 'ended', 'ends_at' => now()->subMinute()]);

        $this->get('/p/ended')->assertOk()->assertSee(__('builder.public_page.ended_title'));
    }

    public function test_발행_후_수정한_내용은_다시_발행해야_공개된다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create(['slug' => 'event']);
        $section = Section::factory()->for($page)->create([
            'content' => ['title' => '안내', 'body' => '처음 내용'],
        ]);

        Sanctum::actingAs($user);
        $this->postJson("/api/pages/{$page->id}/publish")->assertOk();
        $this->get('/p/event')->assertSee('처음 내용'); // 이때 캐시에 저장돼요

        $this->putJson("/api/pages/{$page->id}/sections/{$section->id}", [
            'content' => ['title' => '안내', 'body' => '바뀐 내용'],
        ])->assertOk();

        // 아직 발행 전이라 공개 페이지는 그대로
        $this->get('/p/event')->assertSee('처음 내용')->assertDontSee('바뀐 내용');

        // 다시 발행하면 캐시가 지워지고 새 내용이 보여요
        $this->postJson("/api/pages/{$page->id}/publish")->assertOk();
        $this->get('/p/event')->assertSee('바뀐 내용');
    }

    public function test_미리보기는_로그인하지_않으면_로그인_화면으로_보낸다(): void
    {
        $page = Page::factory()->create();

        $this->get("/preview/pages/{$page->id}")->assertRedirect('/admin/login');
    }

    public function test_미리보기는_작성_중인_내용을_보여준다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        Section::factory()->for($page)->create(['content' => ['title' => '안내', 'body' => '작성 중인 내용']]);

        $this->actingAs($user)
            ->get("/preview/pages/{$page->id}")
            ->assertOk()
            ->assertSee('작성 중인 내용')
            ->assertSee('미리보기 화면입니다');
    }

    public function test_다른_사람_페이지는_미리볼_수_없다(): void
    {
        $page = Page::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get("/preview/pages/{$page->id}")
            ->assertForbidden();
    }

    public function test_모든_에셋이_에러_없이_그려진다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        Sanctum::actingAs($user);

        // 에셋마다 기본값으로 하나씩 추가
        foreach ($this->getJson('/api/section-types')->json('data') as $type) {
            $this->postJson("/api/pages/{$page->id}/sections", ['type' => $type['key']])->assertCreated();
        }

        $this->actingAs($user)
            ->get("/preview/pages/{$page->id}")
            ->assertOk()
            ->assertSee('id="apply"', false);
    }

    public function test_페이지_테마의_색과_글꼴을_적용한다(): void
    {
        $page = $this->publishedPage(['slug' => 'event']);
        $snapshot = $page->published_snapshot;
        $snapshot['theme'] = ['primary_color' => '#8b5e34', 'font' => 'noto_serif'];
        $page->update(['published_snapshot' => $snapshot]);

        $this->get('/p/event')
            ->assertOk()
            ->assertSee('--pb-primary: #8b5e34;', false)
            ->assertSee('--pb-on-primary: #ffffff;', false) // 어두운 버튼 색이면 글자는 흰색
            ->assertSee('family=Noto+Serif+KR', false);
    }

    public function test_따라다니기면_신청폼을_오른쪽_칸과_하단_버튼으로_그린다(): void
    {
        $this->stickyPage('sticky');

        $html = $this->get('/p/event')->assertOk()->getContent();

        $this->assertStringContainsString('pb-layout--sticky', $html);
        $this->assertStringContainsString('data-sticky-apply', $html);
        $this->assertStringContainsString('data-sticky-apply-open', $html);
        $this->assertStringContainsString('지금 신청', $html); // 하단 버튼은 신청폼 버튼 문구
        $this->assertSame(1, substr_count($html, 'data-apply-form'), '신청폼은 한 번만 그려요');
    }

    public function test_기본_배치면_따라다니는_신청폼을_그리지_않는다(): void
    {
        $this->stickyPage('inline');

        $html = $this->get('/p/event')->assertOk()->getContent();

        $this->assertStringNotContainsString('pb-layout--sticky', $html);
        $this->assertStringContainsString('data-apply-form', $html);
    }

    public function test_신청폼이_없으면_따라다니기여도_기본_배치로_보여준다(): void
    {
        $page = $this->publishedPage(['slug' => 'event']);
        $snapshot = $page->published_snapshot;
        $snapshot['theme'] = ['apply_layout' => 'sticky'];
        $page->update(['published_snapshot' => $snapshot]);

        $this->get('/p/event')->assertOk()->assertDontSee('pb-layout--sticky', false)->assertDontSee('data-sticky-apply-open', false);
    }

    private function stickyPage(string $applyLayout): Page
    {
        $page = Page::factory()->published([
            ['type' => 'main_banner', 'content' => ['title' => '이벤트', 'button_text' => '신청', 'button_link' => '#apply']],
            ['type' => 'apply_form', 'content' => ['title' => '신청', 'button_text' => '지금 신청', 'privacy_text' => '안내', 'questions' => []]],
        ])->create(['slug' => 'event']);

        $snapshot = $page->published_snapshot;
        $snapshot['theme'] = ['apply_layout' => $applyLayout];
        $page->update(['published_snapshot' => $snapshot]);

        return $page;
    }

    public function test_큰_사진_카드는_사진과_대체_텍스트를_보여준다(): void
    {
        Page::factory()->published([
            ['type' => 'card_grid', 'content' => [
                'title' => '메뉴',
                'image_style' => 'photo',
                'items' => [['image' => '/storage/uploads/steak.jpg', 'image_alt' => '숙성 한우 스테이크', 'title' => '스테이크']],
            ]],
        ])->create(['slug' => 'event']);

        $this->get('/p/event')
            ->assertOk()
            ->assertSee('class="pb-card__photo"', false)
            ->assertSee('alt="숙성 한우 스테이크"', false);
    }

    public function test_단독_이미지는_모바일_이미지와_링크를_같이_그린다(): void
    {
        Page::factory()->published([
            ['type' => 'single_image', 'content' => [
                'image' => '/storage/uploads/detail.jpg',
                'mobile_image' => '/storage/uploads/detail-m.jpg',
                'image_alt' => '첫 달 20% 할인',
                'width' => 'full',
                'spacing' => 'none',
                'link' => '#신청',
            ]],
        ])->create(['slug' => 'event']);

        $this->get('/p/event')
            ->assertOk()
            ->assertSee('<source media="(max-width: 767px)" srcset="/storage/uploads/detail-m.jpg">', false)
            ->assertSee('src="/storage/uploads/detail.jpg" alt="첫 달 20% 할인"', false)
            ->assertSee('href="#apply"', false)
            ->assertSee('pb-single-image--full', false)
            ->assertSee('pb-single-image--flush', false);
    }

    public function test_단독_이미지에_위험한_주소는_그리지_않는다(): void
    {
        Page::factory()->published([
            ['type' => 'single_image', 'content' => [
                'image' => '//evil.example.com/a.jpg',
                'link' => 'javascript:alert(1)',
                'width' => '"><script>',
            ]],
        ])->create(['slug' => 'event']);

        $this->get('/p/event')
            ->assertOk()
            ->assertDontSee('evil.example.com', false)
            ->assertDontSee('javascript:alert(1)', false)
            ->assertDontSee('"><script>', false)
            ->assertSee('pb-single-image--detail', false);
    }

    public function test_대소문자만_다른_주소도_같은_캐시_키를_쓴다(): void
    {
        $this->assertSame(Page::cacheKey('qa-upper'), Page::cacheKey('QA-Upper'));
    }

    public function test_응답에_기본_보안_헤더를_붙인다(): void
    {
        $this->publishedPage(['slug' => 'event']);

        $this->get('/p/event')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_공개_페이지는_세션과_csrf_쿠키를_만들지_않는다(): void
    {
        $this->publishedPage(['slug' => 'event']);

        $this->get('/p/event')
            ->assertOk()
            ->assertCookieMissing(config('session.cookie'))
            ->assertCookieMissing('XSRF-TOKEN');
    }
}
