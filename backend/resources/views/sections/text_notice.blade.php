<section id="{{ $anchor }}" class="pb-section {{ \App\Builder\ViewHelper::themeClass($content['background_color'] ?? null) }}"
    style="background-color: {{ \App\Builder\ViewHelper::safeColor($content['background_color'] ?? null, '#f9fafb') }}">
    <div class="pb-inner pb-inner--narrow">
        @if (! empty($content['title']))
            <h2 class="pb-notice__title">{{ $content['title'] }}</h2>
        @endif
        <div class="pb-notice__body">{!! nl2br(e($content['body'] ?? '')) !!}</div>
    </div>
</section>
