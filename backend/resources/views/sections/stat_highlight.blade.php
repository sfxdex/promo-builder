<section id="{{ $anchor }}" class="pb-section {{ \App\Builder\ViewHelper::themeClass($content['background_color'] ?? null) }}"
    style="background-color: {{ \App\Builder\ViewHelper::safeColor($content['background_color'] ?? null, '#ffffff') }}">
    <div class="pb-inner">
        @include('sections._heading', ['content' => $content])

        <div class="pb-stats">
            @foreach ($content['items'] ?? [] as $item)
                <div class="pb-stats__item">
                    <strong class="pb-stats__value">{{ $item['value'] ?? '' }}</strong>
                    <span class="pb-stats__label">{{ $item['label'] ?? '' }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>
