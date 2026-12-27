<?php

declare(strict_types=1);

namespace App\Builder;

use App\Models\Page;
use Illuminate\Validation\Rule;

/**
 * 신청 폼 추가 질문. 답변은 질문 이름과 함께 저장해서, 나중에 질문을 고쳐도 예전 답변의 뜻이 유지돼요.
 */
final class ApplyFormQuestions
{
    public const MAX_QUESTIONS = 10;

    private const MAX_OPTIONS = 20;

    private const MAX_SHORT_TEXT = 200;

    private const MAX_LONG_TEXT = 1000;

    public const TYPES = ['short_text', 'long_text', 'number', 'date', 'single_choice', 'multi_choice'];

    public const CHOICE_TYPES = ['single_choice', 'multi_choice'];

    /**
     * 발행 스냅샷의 신청 폼에서 질문 목록을 꺼내요. 신청 폼이 없으면 빈 배열.
     *
     * @return array<int, array{label: string, type: string, required: bool, options: array<int, string>}>
     */
    public static function fromPublishedPage(Page $page): array
    {
        foreach ($page->published_snapshot['sections'] ?? [] as $section) {
            if (($section['type'] ?? null) === 'apply_form') {
                return self::normalize($section['content']['questions'] ?? []);
            }
        }

        return [];
    }

    /**
     * 관리자 입력값(문자열 위주)을 다루기 쉬운 모양으로 정리해요.
     * 이름이 빈 질문은 버리고, 최대 개수까지만 써요.
     *
     * @return array<int, array{label: string, type: string, required: bool, options: array<int, string>}>
     */
    public static function normalize(mixed $questions): array
    {
        if (! is_array($questions)) {
            return [];
        }

        $result = [];

        foreach ($questions as $question) {
            $label = trim((string) ($question['label'] ?? ''));

            if ($label === '') {
                continue;
            }

            $type = in_array($question['type'] ?? null, self::TYPES, true) ? $question['type'] : 'short_text';

            $result[] = [
                'label' => $label,
                'type' => $type,
                'required' => (string) ($question['required'] ?? '0') === '1',
                'options' => in_array($type, self::CHOICE_TYPES, true) ? self::options($question['options'] ?? '') : [],
            ];
        }

        return array_slice($result, 0, self::MAX_QUESTIONS);
    }

    /**
     * "한 줄에 하나" 로 쓴 선택지를 목록으로. 빈 줄과 중복은 빼요.
     *
     * @return array<int, string>
     */
    public static function options(mixed $text): array
    {
        $lines = array_map('trim', explode("\n", (string) $text));

        return array_slice(array_values(array_unique(array_filter($lines, fn (string $line) => $line !== ''))), 0, self::MAX_OPTIONS);
    }

    /**
     * 질문 목록 -> 신청 API 검증 규칙. 답변은 answers[질문 순서] 로 받아요.
     *
     * @param  array<int, array{label: string, type: string, required: bool, options: array<int, string>}>  $questions
     */
    public static function rules(array $questions): array
    {
        $rules = ['answers' => ['nullable', 'array']];

        foreach ($questions as $index => $question) {
            $key = 'answers.'.$index;
            $rules[$key] = [$question['required'] ? 'required' : 'nullable'];

            switch ($question['type']) {
                case 'short_text':
                    array_push($rules[$key], 'string', 'max:'.self::MAX_SHORT_TEXT);
                    break;
                case 'long_text':
                    array_push($rules[$key], 'string', 'max:'.self::MAX_LONG_TEXT);
                    break;
                case 'number':
                    $rules[$key][] = 'numeric';
                    break;
                case 'date':
                    $rules[$key][] = 'date_format:Y-m-d';
                    break;
                case 'single_choice':
                    array_push($rules[$key], 'string', Rule::in($question['options']));
                    break;
                case 'multi_choice':
                    $rules[$key][] = 'array';
                    if ($question['required']) {
                        $rules[$key][] = 'min:1';
                    }
                    $rules[$key.'.*'] = ['string', Rule::in($question['options'])];
                    break;
            }
        }

        return $rules;
    }

    /**
     * 에러 문구의 :attribute 에 들어갈 질문 이름. 예) "인원 항목을 입력해 주세요."
     *
     * @param  array<int, array{label: string, type: string, required: bool, options: array<int, string>}>  $questions
     * @return array<string, string>
     */
    public static function attributes(array $questions): array
    {
        $attributes = [];

        foreach ($questions as $index => $question) {
            $attributes['answers.'.$index] = $question['label'];
            $attributes['answers.'.$index.'.*'] = $question['label'];
        }

        return $attributes;
    }

    /**
     * 검증된 답변을 저장할 모양으로. 질문 이름을 같이 저장해요.
     *
     * @param  array<int, array{label: string, type: string, required: bool, options: array<int, string>}>  $questions
     * @param  array<int|string, mixed>  $input
     * @return array<int, array{label: string, type: string, value: string|array<int, string>|null}>
     */
    public static function answers(array $questions, array $input): array
    {
        $answers = [];

        foreach ($questions as $index => $question) {
            $value = $input[$index] ?? null;

            if (is_array($value)) {
                $value = array_values(array_map('strval', $value));
            } elseif ($value !== null) {
                $value = trim((string) $value);
            }

            $answers[] = ['label' => $question['label'], 'type' => $question['type'], 'value' => $value];
        }

        return $answers;
    }

    /** CSV, 목록에 보여줄 한 칸짜리 글자. 여러 개 고르기는 쉼표로 이어요. */
    public static function display(mixed $value): string
    {
        return is_array($value) ? implode(', ', $value) : (string) $value;
    }
}
