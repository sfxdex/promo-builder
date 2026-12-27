<section id="{{ $anchor }}" class="pb-section {{ \App\Builder\ViewHelper::themeClass($content['background_color'] ?? null) }}"
    style="background-color: {{ \App\Builder\ViewHelper::safeColor($content['background_color'] ?? null, '#ffffff') }}">
    <div class="pb-inner">
        @include('sections._heading', ['content' => $content])

        <div class="pb-people">
            @foreach ($content['items'] ?? [] as $person)
                <div class="pb-person">
                    @if (! empty($person['photo']))
                        <img class="pb-person__photo" src="{{ \App\Builder\ViewHelper::safeImageUrl($person['photo']) }}" alt="{{ $person['name'] ?? '' }}" loading="lazy">
                    @else
                        <div class="pb-person__photo pb-person__photo--empty">{{ mb_substr($person['name'] ?? '?', 0, 1) }}</div>
                    @endif
                    <strong class="pb-person__name">{{ $person['name'] ?? '' }}</strong>
                    @if (! empty($person['role']))
                        <span class="pb-person__role">{{ $person['role'] }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
