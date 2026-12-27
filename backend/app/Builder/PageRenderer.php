<?php

declare(strict_types=1);

namespace App\Builder;

use App\Builder\SectionTypes\ApplyForm;
use App\Models\Page;

/**
 * 섹션 데이터(JSON)를 HTML 로 바꾸는 클래스.
 * 미리보기(작성 중인 내용)와 공개 페이지(발행 스냅샷) 둘 다 여기서 그려요.
 */
class PageRenderer
{
    public function __construct(private SectionTypeRegistry $registry) {}

    /** 관리자 미리보기: DB 에 저장된 섹션으로 그리기 (새 탭 미리보기) */
    public function renderPreview(Page $page): string
    {
        $sections = $page->sections()
            ->where('is_visible', true)
            ->get(['id', 'type', 'content'])
            ->toArray();

        return $this->render($page, $page->title, $page->variables ?? [], $sections, $this->meta($page->toArray()), $page->theme ?? [], true);
    }

    /**
     * 관리자 에디터 미리보기: 아직 저장하지 않은 내용으로 그리기.
     * 에디터가 지금 화면의 상태(제목, 변수, 섹션 목록)를 그대로 보내면 DB 에 저장하지 않고 그려서 돌려줘요.
     *
     * @param  array<int, array{id?: int|null, type: string, content: array, is_visible: bool}>  $sections
     */
    public function renderDraft(Page $page, string $title, array $variables, array $sections, array $theme = []): string
    {
        $visible = array_values(array_filter($sections, fn (array $section) => $section['is_visible']));

        return $this->render($page, $title, $variables, $visible, $this->meta($page->toArray()), $theme, true);
    }

    /** 공개 페이지: 발행 버튼을 눌렀을 때 저장한 스냅샷으로 그리기 */
    public function renderPublished(Page $page): string
    {
        $snapshot = $page->published_snapshot ?? [];

        return $this->render(
            $page,
            $snapshot['title'] ?? $page->title,
            $snapshot['variables'] ?? [],
            $snapshot['sections'] ?? [],
            $this->meta($snapshot),
            $snapshot['theme'] ?? [],
            false
        );
    }

    /**
     * 발행할 때 저장할 스냅샷 만들기.
     * 발행 후 관리자에서 내용을 고쳐도, 다시 발행하기 전까지는 공개 페이지가 바뀌지 않아요.
     */
    public function makeSnapshot(Page $page): array
    {
        return [
            'title' => $page->title,
            'variables' => $page->variables ?? [],
            'theme' => PageTheme::normalize($page->theme),
            'og_description' => $page->og_description,
            'og_image' => $page->og_image,
            'sections' => $page->sections()
                ->where('is_visible', true)
                ->get(['type', 'content'])
                ->toArray(),
        ];
    }

    /** 공유(og) 정보만 뽑기. 페이지 값이든 스냅샷이든 같은 키를 써요. */
    private function meta(array $source): array
    {
        return [
            'description' => $source['og_description'] ?? null,
            'image' => $source['og_image'] ?? null,
        ];
    }

    private function render(Page $page, string $title, array $variables, array $sections, array $meta, array $theme, bool $isPreview): string
    {
        $replacements = $this->makeReplacements($variables);
        $items = [];

        foreach ($sections as $index => $section) {
            // 나중에 에셋을 지웠는데 예전 스냅샷에 남아 있을 수 있으니 모르는 타입은 건너뛰어요.
            if (! $this->registry->has($section['type'])) {
                continue;
            }

            $items[] = [
                'id' => $section['id'] ?? null, // 에디터 미리보기에서 고른 섹션으로 스크롤할 때 써요.
                'view' => $this->registry->get($section['type'])->view(),
                'type' => $section['type'],
                'content' => $this->replaceVariables($section['content'] ?? [], $replacements),
                'anchor' => $section['type'] === ApplyForm::KEY ? 'apply' : 'section-'.($index + 1),
            ];
        }

        [$items, $stickyApply] = $this->splitStickyApply($items, PageTheme::normalize($theme)['apply_layout']);

        return view('published.page', [
            'page' => $page,
            'title' => strtr($title, $replacements),
            'description' => strtr((string) ($meta['description'] ?? ''), $replacements),
            'image' => $this->absoluteImageUrl($meta['image'] ?? null),
            'fontCssUrl' => PageTheme::fontCssUrl($theme),
            'themeVariables' => PageTheme::cssVariables($theme),
            'sections' => $items,
            'stickyApply' => $stickyApply,
            'isPreview' => $isPreview,
            'isTrial' => (bool) $page->user?->isTrial(),
        ])->render();
    }

    /** 따라다니기면 신청폼을 섹션 목록에서 빼서 따로 그려요. 신청폼이 없으면 기본 배치. (docs/policies/02-apply-layout.md) */
    private function splitStickyApply(array $items, string $applyLayout): array
    {
        $applyItems = array_filter($items, fn (array $item) => $item['type'] === ApplyForm::KEY);

        if ($applyLayout !== 'sticky' || $applyItems === []) {
            return [$items, null];
        }

        $others = array_values(array_filter($items, fn (array $item) => $item['type'] !== ApplyForm::KEY));

        return [$others, reset($applyItems)];
    }

    /** 공유 썸네일은 다른 사이트(카카오톡 등)가 가져가서 전체 주소가 필요해요. /storage/a.jpg -> https://도메인/storage/a.jpg */
    private function absoluteImageUrl(?string $image): ?string
    {
        $image = ViewHelper::safeImageUrl($image);

        if ($image === '') {
            return null;
        }

        return str_starts_with($image, '/') ? url($image) : $image;
    }

    /** [{"key":"기간","value":"1/1~1/31"}] -> ['{기간}' => '1/1~1/31'] */
    private function makeReplacements(array $variables): array
    {
        $replacements = [];

        foreach ($variables as $variable) {
            if (! empty($variable['key'])) {
                $replacements['{'.$variable['key'].'}'] = (string) ($variable['value'] ?? '');
            }
        }

        return $replacements;
    }

    /** 섹션 안의 모든 문자열에서 {변수} 를 실제 값으로 바꿔요. (리스트 안쪽까지) */
    private function replaceVariables(array $content, array $replacements): array
    {
        if ($replacements === []) {
            return $content;
        }

        array_walk_recursive($content, function (&$value) use ($replacements) {
            if (is_string($value)) {
                $value = strtr($value, $replacements);
            }
        });

        return $content;
    }
}
