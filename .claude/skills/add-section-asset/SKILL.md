---
name: add-section-asset
description: 프로모션 빌더에 새 에셋(섹션 타입)을 추가하거나 기존 에셋의 입력 항목을 바꿀 때 사용. 예) "타임라인 섹션 만들어줘", "탭 에셋 추가", "카드 그리드에 링크 항목 추가"
---

# 새 에셋(섹션 타입) 추가하기

에셋은 PHP 클래스 1개 + Blade 마크업 1개 + 설정 1줄로 만들어져요.
관리자 입력 폼(Vue)과 검증 규칙은 클래스의 `fields()` 를 보고 자동으로 만들어지니까 **Vue 코드는 고치지 않아요.**

## 0. 먼저 정하기

시작하기 전에 아래를 사용자와 맞춰요. 이미 요청에 있으면 바로 진행해요.

- 화면에 어떤 모양으로 보이는지 (참고 이미지가 있으면 그걸 기준으로)
- 친구(관리자)가 직접 바꿔야 하는 값이 무엇인지 → 이게 `fields()` 가 돼요
- 움직임(슬라이드, 탭 전환, 펼치기)이 있는지 → 있으면 `page.js` 수정이 필요해요
- 페이지 전체 규칙을 바꾸는지 (예: 한 페이지에 하나만) → 바꾸면 그 규칙만 `docs/policies/` 에 먼저 써요. 에셋 하나의 입력 항목과 모양은 정책서에 쓰지 않아요 (AGENTS.md "정책서, 스킬, 코드의 역할")

`key` 는 영문 소문자와 밑줄(`timeline`, `tab_content`)로 짓고, 한 번 정하면 바꾸지 않아요. 저장된 섹션 데이터가 이 값으로 연결돼요.

## 1. 클래스 만들기

`backend/app/Builder/SectionTypes/{PascalCase}.php`

```php
<?php

namespace App\Builder\SectionTypes;

class Timeline extends SectionType
{
    public function key(): string
    {
        return 'timeline';
    }

    public function label(): string
    {
        return '타임라인';
    }

    public function description(): string
    {
        return '일정이나 진행 단계를 순서대로 보여줘요';
    }

    public function fields(): array
    {
        return [
            ['name' => 'title', 'label' => '제목', 'type' => 'textarea'],
            ['name' => 'background_color', 'label' => '배경색', 'type' => 'color'],
            ['name' => 'items', 'label' => '단계', 'type' => 'list', 'max' => 10, 'fields' => [
                ['name' => 'date', 'label' => '날짜', 'type' => 'text', 'required' => true],
                ['name' => 'text', 'label' => '내용', 'type' => 'textarea'],
            ]],
        ];
    }

    public function defaultContent(): array
    {
        return [
            'title' => '진행 일정',
            'background_color' => '#ffffff',
            'items' => [
                ['date' => '1월 2일', 'text' => '이벤트 시작'],
            ],
        ];
    }
}
```

### fields 타입

| type | 입력창 | 검증 |
|---|---|---|
| `text` | 한 줄 입력 | 문자열, 255자 |
| `textarea` | 여러 줄 (줄바꿈 유지) | 문자열, 5000자 |
| `url` | 링크 | 문자열, 2048자, 허용 형식만 (`docs/policies/04-content-safety.md`) |
| `image` | 이미지 업로드 | 문자열, 2048자, 허용 형식만 (같은 정책서) |
| `color` | 색상 선택 | `#rrggbb` |
| `select` | 선택 상자, `options` 필요 | 목록 안의 값 |
| `list` | 반복 항목, 안쪽 `fields` 필요, `max` 선택 | 배열, 안쪽 항목도 검사 |

- 필수 항목은 `'required' => true`
- `list` 안에 `list` 는 넣지 않아요. (입력 화면과 검증이 너무 복잡해져요)
- 배경색이 있는 에셋은 `background_color` 이름을 그대로 써요. 어두우면 글자가 자동으로 흰색이 돼요.
- `defaultContent()` 는 `fields()` 규칙을 통과하는 값이어야 해요. 사용자가 섹션을 추가하자마자 저장해도 에러가 나면 안 돼요.

## 2. 마크업 만들기

`backend/resources/views/sections/{key}.blade.php`

```blade
<section id="{{ $anchor }}" class="pb-section {{ \App\Builder\ViewHelper::themeClass($content['background_color'] ?? null) }}"
    style="background-color: {{ \App\Builder\ViewHelper::safeColor($content['background_color'] ?? null, '#ffffff') }}">
    <div class="pb-inner">
        @include('sections._heading', ['content' => $content])

        <ol class="pb-timeline">
            @foreach ($content['items'] ?? [] as $item)
                <li class="pb-timeline__item">
                    <strong>{{ $item['date'] ?? '' }}</strong>
                    <p>{!! nl2br(e($item['text'] ?? '')) !!}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
```

꼭 지킬 것

- 받는 변수는 `$content`(입력값)와 `$anchor`(섹션 id) 두 개예요.
- 값이 비어 있을 수 있으니 항상 `?? ''`, `?? []` 로 기본값을 줘요.
- 출력은 `{{ }}` 로 이스케이프해요. 줄바꿈이 필요하면 `{!! nl2br(e(...)) !!}` 만 써요.
- 링크, 이미지 주소, 배경색은 `docs/policies/04-content-safety.md` 의 출력 규칙대로 거쳐서 써요. 유튜브는 `youtubeEmbedUrl()` 을 거쳐요.
- 제목/윗글/설명은 `sections._heading` 을 재사용해요. (`eyebrow`, `title`, `description` 이름을 쓰면 자동으로 나와요)
- 클래스 이름은 `pb-{에셋이름}__{요소}` 형태로 지어요.

## 3. 스타일과 동작

- CSS: `backend/public/builder/page.css` 에 추가해요. 모바일 기준으로 먼저 쓰고, `@media (min-width: 768px)` 안에서 넓은 화면을 늘려요.
- 움직임이 있으면 `backend/public/builder/page.js` 에 jQuery 로 추가해요. `data-` 속성(`data-timeline`)으로 찾고, 같은 에셋이 한 페이지에 여러 개 있어도 각각 동작하게 `.each()` 로 감싸요.

## 4. 등록

`backend/config/builder.php` 의 `section_types` 에 한 줄 추가해요. 순서대로 관리자 화면의 선택 목록에 나와요.

```php
SectionTypes\Timeline::class,
```

## 5. 테스트

`PublicPageTest::test_모든_에셋이_에러_없이_그려진다` 가 등록된 모든 에셋을 기본값으로 추가하고 미리보기를 그려요.
새 에셋도 자동으로 포함되니까, 추가로 아래만 확인해요.

- 필수 항목이 있으면 `SectionCrudTest` 에 "필수 항목이 없으면 422" 테스트 추가
- 링크나 이미지 주소를 출력하면 위험한 값이 그대로 나가지 않는지 `PublicPageTest` 에 테스트 추가

```bash
docker compose exec php php artisan test
```

## 6. 확인

- 관리자 화면에서 섹션 추가 → 기본값으로 미리보기에 바로 보이는지
- 모바일/PC 미리보기 둘 다 깨지지 않는지
- 배경색을 어둡게 바꿨을 때 글자가 읽히는지
- 이미지가 있으면: 비율이 다른 이미지(아주 긴 세로, 작은 이미지)를 넣어도 잘리거나 흐려지지 않는지, 잘라서 보여 주는 에셋이면 권장 비율을 `help` 에 적었는지, 휴대폰에서 이미지 속 글자가 읽히는지
- 발행 후 공개 페이지(`/p/{slug}`)에서도 같은지

## 기존 에셋을 바꿀 때 주의

이미 저장된 섹션 데이터는 예전 `fields()` 모양 그대로 DB 에 있어요.

- 항목 추가: Blade 에서 `?? 기본값` 으로 처리하면 기존 데이터도 문제없어요.
- 항목 이름 변경, 삭제: 기존 데이터가 깨질 수 있어요. 바꾸기 전에 사용자에게 알리고, 필요하면 데이터를 옮기는 마이그레이션을 따로 만들어요. (기존 데이터를 지우는 방식은 쓰지 않아요)
- `key` 변경은 하지 않아요.
