<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Builder\ApplyFormQuestions;
use App\Enums\ResultCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Application;
use App\Models\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    /**
     * 신청 목록 (20개씩). ?status=confirmed 로 상태별, ?q= 로 이름이나 전화번호를 찾아요.
     * 전화번호는 암호화돼 있어서 LIKE 로 찾을 수 없어요. 숫자 10~11자리면 해시로 정확히 같은 번호를 찾아요.
     */
    public function index(Request $request, Page $page): JsonResponse
    {
        Gate::authorize('view', $page);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(config('builder.application_statuses')))],
            'q' => ['nullable', 'string', 'max:50'],
        ]);

        $query = $page->applications()->latest()->latest('id');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $keyword = trim($filters['q'] ?? '');
        if ($keyword !== '') {
            $digits = Application::normalizePhone($keyword);

            $query->where(function ($where) use ($keyword, $digits) {
                $where->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$this->escapeLike($keyword).'%']);

                if (preg_match('/^01[0-9]{8,9}$/', $digits)) {
                    $where->orWhere('phone_hash', Application::hashPhone($digits));
                }
            });
        }

        return ApiResponse::paginated($query->paginate(20)->withQueryString(), ApplicationResource::class);
    }

    /** 처리 상태, 메모 저장 */
    public function update(UpdateApplicationRequest $request, Page $page, Application $application): JsonResponse
    {
        Gate::authorize('update', $page);

        $application->fill($request->validated())->save();

        return ApiResponse::success(ApplicationResource::make($application), ResultCode::APPLICATION_UPDATED);
    }

    /** 엑셀에서 열 수 있는 CSV 다운로드 (JSON 이 아닌 파일 응답이라 응답 규칙의 예외예요) */
    public function export(Request $request, Page $page): StreamedResponse
    {
        Gate::authorize('view', $page);

        // 개인정보를 내려받는 행동이라 누가 언제 받았는지 남겨요.
        Log::info('applications.exported', [
            'user_id' => $request->user()->id,
            'page_id' => $page->id,
            'ip' => $request->ip(),
        ]);

        $fileName = $page->slug.'-applications-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($page) {
            $directSource = __('builder.export.direct_source');
            $statusLabels = config('builder.application_statuses');
            $questionLabels = $this->questionLabels($page);

            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // 엑셀에서 한글이 깨지지 않게 BOM 추가
            fputcsv($out, array_map($this->csvCell(...), [...(array) __('builder.export.columns'), ...$questionLabels]));

            // lazy(): 200개씩 나눠 읽어서 신청이 많아도 메모리를 적게 써요.
            foreach ($page->applications()->oldest()->lazy(200) as $application) {
                $answers = [];
                foreach ($application->answers ?? [] as $answer) {
                    $answers[$answer['label']] = ApplyFormQuestions::display($answer['value']);
                }

                fputcsv($out, array_map($this->csvCell(...), [
                    $application->created_at?->format('Y-m-d H:i'),
                    $application->name,
                    Application::formatPhone($application->phone),
                    $application->utm_source ?? $directSource,
                    $statusLabels[$application->status] ?? $application->status,
                    $application->memo,
                    ...array_map(fn (string $label) => $answers[$label] ?? '', $questionLabels),
                ]));
            }

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * CSV 의 추가 질문 열. 지금 발행된 질문 순서대로 먼저, 예전에 쓰다 지운 질문의 답변도 뒤에 붙여요.
     *
     * @return array<int, string>
     */
    private function questionLabels(Page $page): array
    {
        $labels = array_column(ApplyFormQuestions::fromPublishedPage($page), 'label');

        foreach ($page->applications()->whereNotNull('answers')->lazy(200) as $application) {
            foreach ($application->answers ?? [] as $answer) {
                if (! in_array($answer['label'], $labels, true)) {
                    $labels[] = $answer['label'];
                }
            }
        }

        return $labels;
    }

    public function destroy(Page $page, Application $application): JsonResponse
    {
        Gate::authorize('update', $page);

        $application->delete();

        return ApiResponse::success(code: ResultCode::APPLICATION_DELETED);
    }

    /** 이름에 % 나 _ 가 있어도 글자 그대로 찾게 해요. MySQL 과 SQLite 에서 똑같이 동작하게 ESCAPE 문자를 ! 로 정해요. */
    private function escapeLike(string $keyword): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
    }

    /** 엑셀이 =, +, -, @ 로 시작하는 칸을 수식으로 실행하지 않게 앞에 ' 를 붙여요. */
    private function csvCell(mixed $value): string
    {
        $text = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $text) ? "'".$text : $text;
    }
}
