@php
    $image = \App\Builder\ViewHelper::safeImageUrl($content['image'] ?? null);
    $mobileImage = \App\Builder\ViewHelper::safeImageUrl($content['mobile_image'] ?? null);
    $width = in_array($content['width'] ?? '', ['detail', 'content', 'full'], true) ? $content['width'] : 'detail';
    $link = trim((string) ($content['link'] ?? ''));
@endphp
<section id="{{ $anchor }}" class="pb-section pb-single-image pb-single-image--{{ $width }} {{ ($content['spacing'] ?? '') === 'none' ? 'pb-single-image--flush' : '' }} {{ \App\Builder\ViewHelper::themeClass($content['background_color'] ?? null) }}"
    style="background-color: {{ \App\Builder\ViewHelper::safeColor($content['background_color'] ?? null, '#ffffff') }}">
    <div class="pb-single-image__frame">
        @if ($image === '')
            <p class="pb-empty">이미지를 추가해 주세요.</p>
        @else
            @if ($link !== '')<a href="{{ \App\Builder\ViewHelper::link($link) }}" class="pb-single-image__link">@endif
            <picture>
                @if ($mobileImage !== '')
                    <source media="(max-width: 767px)" srcset="{{ $mobileImage }}">
                @endif
                <img class="pb-single-image__img" src="{{ $image }}" alt="{{ $content['image_alt'] ?? '' }}" loading="lazy">
            </picture>
            @if ($link !== '')</a>@endif
        @endif
    </div>
</section>
