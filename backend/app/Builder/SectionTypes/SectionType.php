<?php

declare(strict_types=1);

namespace App\Builder\SectionTypes;

use App\Rules\ImageUrl;
use App\Rules\LinkUrl;
use Illuminate\Validation\Rule;

/** 섹션 타입(에셋)의 부모 클래스. 새 에셋 추가 순서는 .claude/skills/add-section-asset 을 보세요. */
abstract class SectionType
{
    /** 저장용 고유 이름. 예) main_banner */
    abstract public function key(): string;

    /** 관리자 화면에 보이는 이름. 예) 메인 배너 */
    abstract public function label(): string;

    /** 입력 항목 정의. type: text, textarea, image, url, color, select, list (list 는 fields 에 하위 항목) */
    abstract public function fields(): array;

    /** 섹션을 처음 추가했을 때 들어갈 기본값 */
    abstract public function defaultContent(): array;

    public function description(): string
    {
        return '';
    }

    public function view(): string
    {
        return 'sections.'.$this->key();
    }

    /**
     * fields() 정의를 Laravel 검증 규칙으로 바꿔요.
     * 결과 예) ['content.title' => ['required', 'string', 'max:255'], ...]
     */
    public function rules(): array
    {
        $rules = [];

        foreach ($this->fields() as $field) {
            $key = 'content.'.$field['name'];
            $rules[$key] = $this->rulesForField($field);

            if ($field['type'] === 'list') {
                foreach ($field['fields'] as $child) {
                    $rules[$key.'.*.'.$child['name']] = $this->rulesForField($child);
                }
            }
        }

        return $rules;
    }

    private function rulesForField(array $field): array
    {
        $rules = [($field['required'] ?? false) ? 'required' : 'nullable'];

        switch ($field['type']) {
            case 'text':
                $rules[] = 'string';
                $rules[] = 'max:255';
                break;
            case 'textarea':
                $rules[] = 'string';
                $rules[] = 'max:5000';
                break;
            case 'image':
                $rules[] = 'string';
                $rules[] = 'max:2048';
                $rules[] = new ImageUrl;
                break;
            case 'url':
                $rules[] = 'string';
                $rules[] = 'max:2048';
                $rules[] = new LinkUrl;
                break;
            case 'color':
                $rules[] = 'regex:/^#[0-9a-fA-F]{6}$/';
                break;
            case 'select':
                $rules[] = Rule::in(array_column($field['options'], 'value'));
                break;
            case 'list':
                $rules[] = 'array';
                $rules[] = 'max:'.($field['max'] ?? 20);
                break;
        }

        return $rules;
    }

    /** 관리자 화면(Vue)에 내려줄 정보 */
    public function toArray(): array
    {
        return [
            'key' => $this->key(),
            'label' => $this->label(),
            'description' => $this->description(),
            'fields' => $this->fields(),
            'default_content' => $this->defaultContent(),
        ];
    }
}
