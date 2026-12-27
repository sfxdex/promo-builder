<section id="{{ $anchor }}" class="pb-section {{ \App\Builder\ViewHelper::themeClass($content['background_color'] ?? null) }}"
    style="background-color: {{ \App\Builder\ViewHelper::safeColor($content['background_color'] ?? null, '#ffffff') }}">
    <div class="pb-inner">
        @include('sections._heading', ['content' => $content])

        @if (empty($content['items']))
            <p class="pb-empty">이미지를 추가해 주세요.</p>
        @else
            <div class="pb-slider" data-slider>
                <div class="pb-slider__viewport">
                    <div class="pb-slider__track">
                        @foreach ($content['items'] as $item)
                            <figure class="pb-slider__slide">
                                <img src="{{ \App\Builder\ViewHelper::safeImageUrl($item['image'] ?? '') }}" alt="{{ $item['image_alt'] ?? ($item['caption'] ?? '') }}" loading="lazy">
                                @if (! empty($item['caption']))
                                    <figcaption>{{ $item['caption'] }}</figcaption>
                                @endif
                            </figure>
                        @endforeach
                    </div>
                </div>
                @if (count($content['items']) > 1)
                    <button type="button" class="pb-slider__arrow pb-slider__arrow--prev" data-slider-prev aria-label="이전">&lsaquo;</button>
                    <button type="button" class="pb-slider__arrow pb-slider__arrow--next" data-slider-next aria-label="다음">&rsaquo;</button>
                    <div class="pb-slider__dots" data-slider-dots></div>
                @endif
            </div>
        @endif
    </div>
</section>
