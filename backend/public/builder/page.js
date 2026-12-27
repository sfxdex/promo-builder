/** 공개 프로모션 페이지 동작: 방문 기록, FAQ, 슬라이더, 앵커 이동, 신청 폼 전송 (jQuery) */
$(function () {
    var $body = $('body');
    var slug = $body.data('slug');
    var isPreview = String($body.data('preview')) === '1';

    // 문구는 직접 쓰지 않고 서버가 심어준 값을 써요. (page.blade.php 의 window.PB_MESSAGES)
    var MESSAGES = window.PB_MESSAGES || {};

    // ---------- 저장소 (사생활 보호 모드 등에서 막혀 있어도 에러 안 나게) ----------
    function storageGet(storage, key) {
        try { return window[storage].getItem(key); } catch (e) { return null; }
    }
    function storageSet(storage, key, value) {
        try { window[storage].setItem(key, value); } catch (e) { /* 무시 */ }
    }

    // 순방문자 계산용 랜덤 ID (이 브라우저에 한 번 만들고 계속 써요)
    function getVisitorId() {
        var id = storageGet('localStorage', 'pb_visitor_id');
        if (!id) {
            id = Date.now().toString(36) + Math.random().toString(36).slice(2, 10);
            storageSet('localStorage', 'pb_visitor_id', id);
        }
        return id;
    }

    // ?utm_source=instagram 처럼 들어온 값을 기억해 두고, 신청할 때도 같이 보내요.
    function getUtm() {
        var params = new URLSearchParams(window.location.search);
        var keys = ['utm_source', 'utm_medium', 'utm_campaign'];
        var utm = {};

        keys.forEach(function (key) {
            var value = params.get(key);
            if (value) {
                storageSet('sessionStorage', 'pb_' + key, value);
            }
            utm[key] = value || storageGet('sessionStorage', 'pb_' + key) || null;
        });

        return utm;
    }

    var utm = getUtm();

    function postJson(url, data) {
        return $.ajax({
            url: url,
            method: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            headers: { Accept: 'application/json' },
            data: JSON.stringify(data)
        });
    }

    // ---------- 방문 기록 ----------
    if (!isPreview && slug) {
        postJson('/api/public/visits', $.extend({
            slug: slug,
            visitor_id: getVisitorId(),
            referrer: document.referrer ? document.referrer.slice(0, 500) : null
        }, utm));
    }

    // ---------- 따라다니는 신청폼: 모바일에서 아래 창 열고 닫기 ----------
    var $stickyApply = $('[data-sticky-apply]');
    var isMobile = function () { return window.matchMedia('(max-width: 1023px)').matches; };
    var setStickyApply = function (open) { $('[data-sticky-apply], .pb-sticky-backdrop').toggleClass('is-open', open); };

    $('[data-sticky-apply-open]').on('click', function () { setStickyApply(true); });
    $('[data-sticky-apply-close]').on('click', function () { setStickyApply(false); });

    // ---------- 앵커 부드럽게 이동 (#apply 등) ----------
    $(document).on('click', 'a[href^="#"]', function (event) {
        // 모바일 따라다니기에서 #apply 는 신청폼 창을 열어요. (docs/policies/02-apply-layout.md)
        if ($stickyApply.length && isMobile() && $(this).attr('href') === '#apply') {
            event.preventDefault();
            setStickyApply(true);
            return;
        }

        var target = $(this).attr('href');
        if (target.length > 1 && $(target).length) {
            event.preventDefault();
            $('html, body').animate({ scrollTop: $(target).offset().top }, 400);
        }
    });

    // ---------- FAQ ----------
    $('.pb-faq__question').on('click', function () {
        var $item = $(this).closest('.pb-faq__item');
        var isOpen = $item.hasClass('is-open');

        $item.toggleClass('is-open', !isOpen);
        $item.find('.pb-faq__answer').prop('hidden', isOpen);
        $(this).attr('aria-expanded', String(!isOpen));
    });

    // ---------- 이미지 슬라이더 ----------
    $('[data-slider]').each(function () {
        var $slider = $(this);
        var $track = $slider.find('.pb-slider__track');
        var count = $slider.find('.pb-slider__slide').length;
        var $dots = $slider.find('[data-slider-dots]');
        var current = 0;

        for (var i = 0; i < count; i++) {
            $dots.append($('<button type="button">').attr('aria-label', String(MESSAGES.slide_label || '').replace('{n}', i + 1)).data('index', i));
        }

        function goTo(index) {
            current = (index + count) % count; // 끝에서 다음을 누르면 처음으로
            $track.css('transform', 'translateX(-' + (current * 100) + '%)');
            $dots.children().removeClass('is-active').eq(current).addClass('is-active');
        }

        $slider.find('[data-slider-prev]').on('click', function () { goTo(current - 1); });
        $slider.find('[data-slider-next]').on('click', function () { goTo(current + 1); });
        $dots.on('click', 'button', function () { goTo($(this).data('index')); });

        goTo(0);
    });

    // ---------- 신청 폼 ----------
    $('[data-apply-form]').on('submit', function (event) {
        event.preventDefault();

        var $form = $(this);
        var $message = $form.find('[data-form-message]');
        var $button = $form.find('button[type="submit"]');

        function showMessage(text, type) {
            $message.text(text).removeClass('is-error is-success').addClass('is-' + type);
        }

        if (isPreview) {
            showMessage(MESSAGES.preview_not_saved, 'error');
            return;
        }

        var data = {
            slug: slug,
            name: $.trim($form.find('[name="name"]').val()),
            phone: $.trim($form.find('[name="phone"]').val()),
            agree: $form.find('[name="agree"]').is(':checked'),
            utm_source: utm.utm_source
        };

        // 추가 질문 답변: answers[순서] (여러 개 고르기는 배열)
        var answers = [];
        var missingLabel = null;

        $form.find('[data-question]').each(function () {
            var $question = $(this);
            var index = Number($question.data('index'));
            var type = $question.data('type');
            var value;

            if (type === 'multi_choice') {
                value = $question.find('input:checked').map(function () { return this.value; }).get();
            } else if (type === 'single_choice') {
                value = $question.find('input:checked').val() || '';
            } else {
                value = $.trim($question.find('input, textarea').val());
            }

            answers[index] = value;

            var isEmpty = Array.isArray(value) ? value.length === 0 : value === '';
            if (missingLabel === null && String($question.data('required')) === '1' && isEmpty) {
                missingLabel = String($question.data('label'));
            }
        });
        data.answers = answers;

        // 서버에서도 검사하지만, 빈 칸은 먼저 알려줘요.
        if (!data.name) { showMessage(MESSAGES.name_required, 'error'); return; }
        if (!data.phone) { showMessage(MESSAGES.phone_required, 'error'); return; }
        if (missingLabel !== null) { showMessage(String(MESSAGES.question_required || '').replace(':attribute', missingLabel), 'error'); return; }
        if (!data.agree) { showMessage(MESSAGES.agree_required, 'error'); return; }

        $button.prop('disabled', true);

        postJson('/api/public/applications', data)
            .done(function () {
                showMessage($form.data('success'), 'success');
                $form[0].reset();
            })
            .fail(function (xhr) {
                // 서버 응답 규칙: { code, message, data, errors }
                var json = xhr.responseJSON;

                if (!json) {
                    showMessage(xhr.status === 0 ? MESSAGES.network_error : MESSAGES.server_error, 'error');
                    return;
                }

                if (json.errors) {
                    var firstKey = Object.keys(json.errors)[0];
                    showMessage(json.errors[firstKey][0], 'error');
                } else {
                    showMessage(json.message, 'error');
                }
            })
            .always(function () {
                $button.prop('disabled', false);
            });
    });
});
