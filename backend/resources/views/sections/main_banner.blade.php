@php
    $backgroundImage = \App\Builder\ViewHelper::safeImageUrl($content['background_image'] ?? null);
    $hasImage = $backgroundImage !== '';
    $theme = $hasImage ? 'is-dark' : \App\Builder\ViewHelper::themeClass($content['background_color'] ?? null);
@endphp
<section id="{{ $anchor }}" class="pb-banner {{ $theme }}"
    style="background-color: {{ \App\Builder\ViewHelper::safeColor($content['background_color'] ?? null, '#0b2a6b') }};@if ($hasImage) background-image: url('{{ $backgroundImage }}');@endif">
    <div class="pb-inner pb-banner__inner">
        @if (! empty($content['eyebrow']))
            <p class="pb-banner__eyebrow">{{ $content['eyebrow'] }}</p>
        @endif

        <h1 class="pb-banner__title">{!! nl2br(e($content['title'] ?? '')) !!}</h1>

        @if (! empty($content['subtitle']))
            <p class="pb-banner__subtitle">{!! nl2br(e($content['subtitle'])) !!}</p>
        @endif

        @if (! empty($content['button_text']))
            <a class="pb-btn pb-btn--primary" href="{{ \App\Builder\ViewHelper::link($content['button_link'] ?? '#apply') }}">
                {{ $content['button_text'] }}
            </a>
        @endif

        @if (! empty($content['stats']))
            <div class="pb-banner__stats">
                @foreach ($content['stats'] as $stat)
                    <div class="pb-banner__stat">
                        <strong>{{ $stat['value'] ?? '' }}</strong>
                        <span>{{ $stat['label'] ?? '' }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
