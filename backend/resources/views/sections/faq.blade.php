<section id="{{ $anchor }}" class="pb-section is-light">
    <div class="pb-inner pb-inner--narrow">
        @include('sections._heading', ['content' => $content])

        <div class="pb-faq">
            @foreach ($content['items'] ?? [] as $item)
                <div class="pb-faq__item">
                    <button type="button" class="pb-faq__question" aria-expanded="false">
                        <span>Q. {{ $item['question'] ?? '' }}</span>
                        <i class="pb-faq__icon" aria-hidden="true"></i>
                    </button>
                    <div class="pb-faq__answer" hidden>{!! nl2br(e($item['answer'] ?? '')) !!}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>
