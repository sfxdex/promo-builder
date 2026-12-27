<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $title }}">
    @if ($description !== '')
        <meta name="description" content="{{ $description }}">
        <meta property="og:description" content="{{ $description }}">
    @endif
    @if ($image)
        <meta property="og:image" content="{{ $image }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    @if ($isTrial)
        <meta name="robots" content="noindex, nofollow">
    @elseif ($isPreview)
        <meta name="robots" content="noindex">
    @endif
    <link rel="stylesheet" href="{{ $fontCssUrl }}">
    {{-- 파일이 바뀌면 ?v= 숫자가 바뀌어서 브라우저가 새 파일을 받아요 --}}
    <link rel="stylesheet" href="/builder/page.css?v={{ filemtime(public_path('builder/page.css')) }}">
    {{-- 페이지 테마 (버튼·강조색, 글꼴). 값은 App\Builder\PageTheme 에서 검사한 것만 들어와요. --}}
    <style>:root { @foreach ($themeVariables as $name => $value){{ $name }}: {!! $value !!}; @endforeach }</style>
</head>
<body data-slug="{{ $page->slug }}" data-preview="{{ $isPreview ? '1' : '0' }}" @class(['pb-has-sticky-apply' => $stickyApply])>
    @if ($isTrial)
        <div class="pb-trial-bar" role="note">{{ __('legal.trial.page_notice') }}</div>
    @endif
    @if ($isPreview)
        <div class="pb-preview-bar">미리보기 화면입니다. 발행 전 내용이라 방문 기록과 신청이 저장되지 않습니다.</div>
    @endif

    <div @class(['pb-layout--sticky' => $stickyApply])>
    <main>
        @forelse ($sections as $section)
            @if ($isPreview && $section['id'])
                {{-- 에디터에서 섹션을 고르면 미리보기가 이 섹션으로 스크롤해요 --}}
                <div data-section-id="{{ $section['id'] }}">
                    @include($section['view'], ['content' => $section['content'], 'anchor' => $section['anchor']])
                </div>
            @else
                @include($section['view'], ['content' => $section['content'], 'anchor' => $section['anchor']])
            @endif
        @empty
            <section class="pb-section is-light">
                <div class="pb-inner pb-empty">아직 섹션이 없습니다. 관리자 화면에서 섹션을 추가해 주세요.</div>
            </section>
        @endforelse
    </main>

    @if ($stickyApply)
        {{-- 따라다니는 신청폼: PC 는 오른쪽 고정, 모바일은 아래에서 올라오는 창 (docs/policies/02-apply-layout.md) --}}
        <aside class="pb-sticky-apply" data-sticky-apply aria-label="{{ __('builder.public_page.sticky_apply_label') }}">
            <button type="button" class="pb-sticky-apply__close" data-sticky-apply-close aria-label="{{ __('builder.public_page.sticky_apply_close') }}">&times;</button>
            <div @if ($isPreview && $stickyApply['id']) data-section-id="{{ $stickyApply['id'] }}" @endif>
                @include($stickyApply['view'], ['content' => $stickyApply['content'], 'anchor' => $stickyApply['anchor']])
            </div>
        </aside>
        <div class="pb-sticky-backdrop" data-sticky-apply-close></div>
        <div class="pb-sticky-bar">
            <button type="button" class="pb-btn pb-btn--primary pb-btn--block" data-sticky-apply-open>
                {{ $stickyApply['content']['button_text'] ?? __('builder.public_page.sticky_apply_label') }}
            </button>
        </div>
    @endif
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    {{-- page.js 가 쓰는 문구는 서버 문구 파일에서 가져와요. (app/Support/ClientMessages.php) --}}
    <script>window.PB_MESSAGES = @json(\App\Support\ClientMessages::forPublicPage());</script>
    <script src="/builder/page.js?v={{ filemtime(public_path('builder/page.js')) }}"></script>
</body>
</html>
