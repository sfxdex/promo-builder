<section id="{{ $anchor }}" class="pb-section {{ \App\Builder\ViewHelper::themeClass($content['background_color'] ?? null) }}"
    style="background-color: {{ \App\Builder\ViewHelper::safeColor($content['background_color'] ?? null, '#eef3ff') }}">
    <div class="pb-inner pb-inner--narrow">
        @include('sections._heading', ['content' => $content])

        <form class="pb-form" data-apply-form data-success="{{ $content['success_message'] ?? '신청이 완료되었습니다.' }}" novalidate>
            <label class="pb-form__field">
                <span>이름</span>
                <input type="text" name="name" maxlength="50" autocomplete="name" required>
            </label>
            <label class="pb-form__field">
                <span>휴대폰 번호</span>
                <input type="tel" name="phone" maxlength="13" placeholder="010-1234-5678" autocomplete="tel" required>
            </label>

            @php($questions = \App\Builder\ApplyFormQuestions::normalize($content['questions'] ?? []))

            {{-- 페이지 주인이 만든 추가 질문. 답변은 answers[순서] 로 보내요. --}}
            @foreach ($questions as $index => $question)
                <div class="pb-form__field" data-question data-index="{{ $index }}" data-type="{{ $question['type'] }}"
                    data-label="{{ $question['label'] }}" data-required="{{ $question['required'] ? '1' : '0' }}">
                    <span>
                        {{ $question['label'] }}
                        @unless ($question['required'])
                            <em class="pb-form__optional">(선택)</em>
                        @endunless
                    </span>

                    @switch($question['type'])
                        @case('long_text')
                            <textarea name="answers[{{ $index }}]" rows="3" maxlength="1000"></textarea>
                            @break
                        @case('number')
                            <input type="number" name="answers[{{ $index }}]" inputmode="numeric">
                            @break
                        @case('date')
                            <input type="date" name="answers[{{ $index }}]">
                            @break
                        @case('single_choice')
                            <div class="pb-form__choices">
                                @foreach ($question['options'] as $option)
                                    <label><input type="radio" name="answers[{{ $index }}]" value="{{ $option }}"> {{ $option }}</label>
                                @endforeach
                            </div>
                            @break
                        @case('multi_choice')
                            <div class="pb-form__choices">
                                @foreach ($question['options'] as $option)
                                    <label><input type="checkbox" name="answers[{{ $index }}][]" value="{{ $option }}"> {{ $option }}</label>
                                @endforeach
                            </div>
                            @break
                        @default
                            <input type="text" name="answers[{{ $index }}]" maxlength="200">
                    @endswitch
                </div>
            @endforeach

            <div class="pb-form__privacy">
                {!! nl2br(e($content['privacy_text'] ?? '')) !!}
                @if (count($questions) > 0)
                    <br>{{ __('legal.apply_form.extra_items', ['items' => implode(', ', array_column($questions, 'label'))]) }}
                @endif
                <br>{{ __('legal.apply_form.right_to_refuse') }}
            </div>

            <label class="pb-form__agree">
                <input type="checkbox" name="agree" value="1">
                <span>{{ __('legal.apply_form.consent_label') }}</span>
            </label>

            <button type="submit" class="pb-btn pb-btn--primary pb-btn--block">{{ $content['button_text'] ?? '신청하기' }}</button>
            <p class="pb-form__message" data-form-message role="status"></p>
        </form>
    </div>
</section>
