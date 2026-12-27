<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ResultCode;
use App\Models\Application;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'slug' => 'event',
            'name' => '홍길동',
            'phone' => '010-1234-5678',
            'agree' => true,
            'utm_source' => 'instagram',
        ], $overrides);
    }

    public function test_신청하면_전화번호가_암호화되어_저장된다(): void
    {
        $page = Page::factory()->published()->create(['slug' => 'event']);

        $this->postJson('/api/public/applications', $this->validData())
            ->assertCreated()
            ->assertJsonPath('code', ResultCode::APPLICATION_RECEIVED->value)
            ->assertJsonPath('message', ResultCode::APPLICATION_RECEIVED->message());

        $application = Application::first();
        $this->assertSame($page->id, $application->page_id);
        $this->assertSame('01012345678', $application->phone); // 숫자만 남기고 저장
        $this->assertSame('instagram', $application->utm_source);

        // DB 에 들어간 실제 값은 평문이 아니어야 해요.
        $raw = DB::table('applications')->value('phone');
        $this->assertNotSame('01012345678', $raw);
    }

    public function test_개인정보_동의를_안_하면_신청할_수_없다(): void
    {
        Page::factory()->published()->create(['slug' => 'event']);

        $this->postJson('/api/public/applications', $this->validData(['agree' => false]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('agree');
    }

    public function test_휴대폰_번호_형식이_틀리면_신청할_수_없다(): void
    {
        Page::factory()->published()->create(['slug' => 'event']);

        $this->postJson('/api/public/applications', $this->validData(['phone' => '1234']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    }

    public function test_같은_번호로_두_번_신청할_수_없다(): void
    {
        Page::factory()->published()->create(['slug' => 'event']);

        $this->postJson('/api/public/applications', $this->validData())->assertCreated();

        // 하이픈 없이 같은 번호
        $this->postJson('/api/public/applications', $this->validData(['phone' => '01012345678']))
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::DUPLICATE_APPLICATION->value)
            ->assertJsonValidationErrors('phone');

        $this->assertSame(1, Application::count());
    }

    public function test_초안_페이지에는_신청할_수_없다(): void
    {
        Page::factory()->create(['slug' => 'event']);

        $this->postJson('/api/public/applications', $this->validData())
            ->assertNotFound()
            ->assertJsonPath('code', ResultCode::NOT_FOUND->value);
    }

    public function test_종료된_이벤트에는_신청할_수_없다(): void
    {
        Page::factory()->published()->create(['slug' => 'event', 'ends_at' => now()->subDay()]);

        $this->postJson('/api/public/applications', $this->validData())
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::APPLICATION_PERIOD_CLOSED->value);
    }

    public function test_주인은_신청_목록을_본다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        Application::factory()->count(3)->for($page)->create();
        Sanctum::actingAs($user);

        $this->getJson("/api/pages/{$page->id}/applications")
            ->assertOk()
            ->assertJsonCount(3, 'data.items')
            ->assertJsonPath('data.pagination.total', 3)
            ->assertJsonMissingPath('data.items.0.phone_hash');
    }

    public function test_다른_사람은_신청_목록을_볼_수_없다(): void
    {
        $page = Page::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/pages/{$page->id}/applications")->assertForbidden();
        $this->get("/api/pages/{$page->id}/applications/export")->assertForbidden();
    }

    public function test_신청_목록을_csv_로_내려받는다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        Application::factory()->for($page)->create(['name' => '김철수']);
        Sanctum::actingAs($user);

        $response = $this->get("/api/pages/{$page->id}/applications/export");

        $response->assertOk();
        $this->assertStringContainsString('김철수', $response->streamedContent());
    }

    public function test_신청을_지운다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        $application = Application::factory()->for($page)->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/pages/{$page->id}/applications/{$application->id}")
            ->assertOk()
            ->assertJsonPath('code', ResultCode::APPLICATION_DELETED->value);

        $this->assertModelMissing($application);
    }

    public function test_보관_기간이_지난_신청은_자동으로_지워진다(): void
    {
        config(['builder.application_retention_days' => 180]);
        $old = Application::factory()->create(['created_at' => now()->subDays(181)]);
        $recent = Application::factory()->create(['created_at' => now()->subDays(10)]);

        $this->artisan('model:prune', ['--model' => [Application::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }

    /** 추가 질문이 있는 신청 폼으로 발행된 페이지 */
    private function pageWithQuestions(): Page
    {
        return Page::factory()->published([
            [
                'type' => 'apply_form',
                'content' => [
                    'title' => '예약',
                    'questions' => [
                        ['label' => '희망 날짜', 'type' => 'date', 'required' => '1', 'options' => ''],
                        ['label' => '인원', 'type' => 'number', 'required' => '1', 'options' => ''],
                        ['label' => '코스', 'type' => 'single_choice', 'required' => '0', 'options' => "런치\n디너"],
                        ['label' => '알레르기', 'type' => 'multi_choice', 'required' => '0', 'options' => "갑각류\n견과류\n없음"],
                        ['label' => '', 'type' => 'short_text', 'required' => '1', 'options' => ''], // 이름 없는 질문은 무시
                    ],
                ],
            ],
        ])->create(['slug' => 'event']);
    }

    public function test_추가_질문_답변을_질문_이름과_함께_암호화해서_저장한다(): void
    {
        $this->pageWithQuestions();

        $this->postJson('/api/public/applications', $this->validData([
            'answers' => ['2027-01-15', '4', '디너', ['갑각류', '견과류']],
        ]))->assertCreated();

        $this->assertSame([
            ['label' => '희망 날짜', 'type' => 'date', 'value' => '2027-01-15'],
            ['label' => '인원', 'type' => 'number', 'value' => '4'],
            ['label' => '코스', 'type' => 'single_choice', 'value' => '디너'],
            ['label' => '알레르기', 'type' => 'multi_choice', 'value' => ['갑각류', '견과류']],
        ], Application::first()->answers);

        $this->assertStringNotContainsString('디너', (string) DB::table('applications')->value('answers'));
    }

    public function test_필수_질문을_비우면_질문_이름으로_알려준다(): void
    {
        $this->pageWithQuestions();

        $response = $this->postJson('/api/public/applications', $this->validData(['answers' => ['', '4']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('answers.0');

        $this->assertSame('희망 날짜 항목을 입력해 주세요.', $response->json('errors')['answers.0'][0]);
    }

    public function test_질문_종류에_맞지_않는_답변은_받지_않는다(): void
    {
        $this->pageWithQuestions();

        $this->postJson('/api/public/applications', $this->validData([
            'answers' => ['1월 15일', '네 명', '브런치', ['초콜릿']],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['answers.0', 'answers.1', 'answers.2', 'answers.3.0']);
    }

    public function test_신청_목록과_csv_에_추가_질문_답변이_나온다(): void
    {
        $user = User::factory()->create();
        $page = $this->pageWithQuestions();
        $page->update(['user_id' => $user->id]);
        $this->postJson('/api/public/applications', $this->validData(['answers' => ['2027-01-15', '4', '런치', []]]))->assertCreated();
        Sanctum::actingAs($user);

        $this->getJson("/api/pages/{$page->id}/applications")
            ->assertOk()
            ->assertJsonPath('data.items.0.answers.1.label', '인원')
            ->assertJsonPath('data.items.0.answers.1.value', '4');

        $csv = $this->get("/api/pages/{$page->id}/applications/export")->streamedContent();
        $this->assertStringContainsString('"희망 날짜",인원,코스,알레르기', $csv); // 띄어쓰기가 있는 칸은 따옴표로 감싸져요
        $this->assertStringContainsString('2027-01-15,4,런치,', $csv);
    }

    public function test_신청_상태와_메모를_저장한다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        $application = Application::factory()->for($page)->create();
        Sanctum::actingAs($user);

        $this->patchJson("/api/pages/{$page->id}/applications/{$application->id}", ['status' => 'confirmed', 'memo' => '창가 자리 요청'])
            ->assertOk()
            ->assertJsonPath('code', ResultCode::APPLICATION_UPDATED->value)
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.memo', '창가 자리 요청');

        // 메모는 암호화해서 저장해요.
        $this->assertStringNotContainsString('창가', (string) DB::table('applications')->value('memo'));
    }

    public function test_없는_상태로는_바꿀_수_없다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        $application = Application::factory()->for($page)->create();
        Sanctum::actingAs($user);

        $this->patchJson("/api/pages/{$page->id}/applications/{$application->id}", ['status' => 'done'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_다른_사람의_신청은_바꿀_수_없다(): void
    {
        $application = Application::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson("/api/pages/{$application->page_id}/applications/{$application->id}", ['status' => 'confirmed'])
            ->assertForbidden();
    }

    public function test_상태로_거르고_이름이나_전화번호로_찾는다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        Application::factory()->for($page)->create(['name' => '김철수', 'status' => 'confirmed']);
        Application::factory()->for($page)->create([
            'name' => '이영희',
            'phone' => '01055556666',
            'phone_hash' => Application::hashPhone('01055556666'),
        ]);
        Sanctum::actingAs($user);

        $this->getJson("/api/pages/{$page->id}/applications?status=confirmed")
            ->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.name', '김철수');

        $this->getJson("/api/pages/{$page->id}/applications?q=".urlencode('철수'))
            ->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.name', '김철수');

        $this->getJson("/api/pages/{$page->id}/applications?q=010-5555-6666")
            ->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.name', '이영희');
    }

    public function test_csv_에서_수식으로_시작하는_칸은_글자로_내려간다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        Application::factory()->for($page)->create(['name' => '=HYPERLINK("http://evil")', 'memo' => '@SUM(1)']);
        Sanctum::actingAs($user);

        $csv = $this->get("/api/pages/{$page->id}/applications/export")->streamedContent();

        $this->assertStringContainsString("\"'=HYPERLINK(\"\"http://evil\"\")\"", $csv);
        $this->assertStringContainsString("'@SUM(1)", $csv);
    }

    public function test_이름_검색의_퍼센트와_밑줄은_글자_그대로_찾는다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        Application::factory()->for($page)->create(['name' => '김철수']);
        Application::factory()->for($page)->create(['name' => '100%당첨']);
        Sanctum::actingAs($user);

        $this->getJson("/api/pages/{$page->id}/applications?q=".urlencode('%'))
            ->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.name', '100%당첨');
    }

    public function test_같은_번호가_동시에_들어와_유니크_제약에_걸려도_500_이_아니라_중복_안내를_준다(): void
    {
        $page = Page::factory()->published()->create(['slug' => 'event']);

        // 중복 확인을 통과한 직후 다른 요청이 먼저 저장한 상황을 만들어요.
        Application::creating(function (Application $application) use ($page) {
            if (Application::count() === 0) {
                Application::withoutEvents(fn () => Application::factory()->for($page)->create(['phone_hash' => $application->phone_hash]));
            }
        });

        $this->postJson('/api/public/applications', $this->validData())
            ->assertUnprocessable()
            ->assertJsonPath('code', ResultCode::DUPLICATE_APPLICATION->value)
            ->assertJsonValidationErrors('phone');

        $this->assertSame(1, Application::count());
    }

    public function test_csv_전화번호는_하이픈을_넣어서_앞자리_0_이_지워지지_않게_한다(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->for($user)->create();
        Application::factory()->for($page)->create(['phone' => '01012345678']);
        Sanctum::actingAs($user);

        $csv = $this->get("/api/pages/{$page->id}/applications/export")->streamedContent();

        $this->assertStringContainsString('010-1234-5678', $csv);
    }
}
