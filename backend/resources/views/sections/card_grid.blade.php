<section id="{{ $anchor }}" class="pb-section {{ \App\Builder\ViewHelper::themeClass($content['background_color'] ?? null) }}"
    style="background-color: {{ \App\Builder\ViewHelper::safeColor($content['background_color'] ?? null, '#ffffff') }}">
    <div class="pb-inner">
        @include('sections._heading', ['content' => $content])

        @php($photoStyle = ($content['image_style'] ?? 'icon') === 'photo')
        <div class="pb-grid pb-grid--{{ $content['columns'] ?? '2' }}">
            @foreach ($content['items'] ?? [] as $item)
                <article class="pb-card {{ $photoStyle ? 'pb-card--photo' : '' }}">
                    @if (! empty($item['image']))
                        <img class="{{ $photoStyle ? 'pb-card__photo' : 'pb-card__image' }}" src="{{ \App\Builder\ViewHelper::safeImageUrl($item['image']) }}" alt="{{ $item['image_alt'] ?? '' }}" loading="lazy">
                    @endif
                    <h3 class="pb-card__title">{{ $item['title'] ?? '' }}</h3>
                    @if (! empty($item['description']))
                        <p class="pb-card__text">{!! nl2br(e($item['description'])) !!}</p>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>
