{{-- 여러 섹션에서 같이 쓰는 제목 부분 --}}
@if (! empty($content['eyebrow']) || ! empty($content['title']))
    <header class="pb-heading">
        @if (! empty($content['eyebrow']))
            <p class="pb-heading__eyebrow">{{ $content['eyebrow'] }}</p>
        @endif
        @if (! empty($content['title']))
            <h2 class="pb-heading__title">{!! nl2br(e($content['title'])) !!}</h2>
        @endif
        @if (! empty($content['description']))
            <p class="pb-heading__text">{!! nl2br(e($content['description'])) !!}</p>
        @endif
    </header>
@endif
