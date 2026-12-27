<?php

declare(strict_types=1);

namespace App\Enums;

use Symfony\Component\HttpFoundation\Response;

/**
 * API 결과 코드. HTTP 상태는 status() 에서만, 문구는 lang/ko/results.php 에서만 정해요. (backend/AGENTS.md "응답 규칙")
 */
enum ResultCode: string
{
    // ---------- 성공 ----------
    case OK = 'OK';
    case CREATED = 'CREATED';
    case UPDATED = 'UPDATED';
    case DELETED = 'DELETED';
    case LOGGED_IN = 'LOGGED_IN';
    case LOGGED_OUT = 'LOGGED_OUT';
    case PAGE_CREATED = 'PAGE_CREATED';
    case PAGE_DUPLICATED = 'PAGE_DUPLICATED';
    case PAGE_DELETED = 'PAGE_DELETED';
    case PAGE_PUBLISHED = 'PAGE_PUBLISHED';
    case PAGE_UNPUBLISHED = 'PAGE_UNPUBLISHED';
    case SECTION_CREATED = 'SECTION_CREATED';
    case SECTION_DELETED = 'SECTION_DELETED';
    case SECTION_DUPLICATED = 'SECTION_DUPLICATED';
    case SECTIONS_REORDERED = 'SECTIONS_REORDERED';
    case FILE_UPLOADED = 'FILE_UPLOADED';
    case APPLICATION_RECEIVED = 'APPLICATION_RECEIVED';
    case APPLICATION_DELETED = 'APPLICATION_DELETED';
    case APPLICATION_UPDATED = 'APPLICATION_UPDATED';
    case VISIT_RECORDED = 'VISIT_RECORDED';
    case VISIT_SKIPPED = 'VISIT_SKIPPED';
    case REGISTRATION_CODE_SENT = 'REGISTRATION_CODE_SENT';
    case REGISTRATION_COMPLETED = 'REGISTRATION_COMPLETED';
    case REGISTRATION_COMPLETED_LOGIN_REQUIRED = 'REGISTRATION_COMPLETED_LOGIN_REQUIRED';
    case PASSWORD_RESET_CODE_SENT = 'PASSWORD_RESET_CODE_SENT';
    case PASSWORD_RESET_COMPLETED = 'PASSWORD_RESET_COMPLETED';
    case TRIAL_STARTED = 'TRIAL_STARTED';
    case PASSWORD_CHANGED = 'PASSWORD_CHANGED';

    // ---------- 요청 문제 (4xx) ----------
    case BAD_REQUEST = 'BAD_REQUEST';
    case UNAUTHENTICATED = 'UNAUTHENTICATED';
    case FORBIDDEN = 'FORBIDDEN';
    case NOT_FOUND = 'NOT_FOUND';
    case METHOD_NOT_ALLOWED = 'METHOD_NOT_ALLOWED';
    case PAYLOAD_TOO_LARGE = 'PAYLOAD_TOO_LARGE';
    case SESSION_EXPIRED = 'SESSION_EXPIRED';
    case VALIDATION_FAILED = 'VALIDATION_FAILED';
    case TOO_MANY_REQUESTS = 'TOO_MANY_REQUESTS';
    case LOGIN_FAILED = 'LOGIN_FAILED';
    case LOGIN_THROTTLED = 'LOGIN_THROTTLED';
    case PUBLISH_NO_VISIBLE_SECTION = 'PUBLISH_NO_VISIBLE_SECTION';
    case PUBLISH_NO_VISIBLE_SECTION_KEEPS_LIVE = 'PUBLISH_NO_VISIBLE_SECTION_KEEPS_LIVE';
    case SECTION_ORDER_MISMATCH = 'SECTION_ORDER_MISMATCH';
    case APPLICATION_PERIOD_CLOSED = 'APPLICATION_PERIOD_CLOSED';
    case DUPLICATE_APPLICATION = 'DUPLICATE_APPLICATION';
    case APPLY_FORM_ALREADY_EXISTS = 'APPLY_FORM_ALREADY_EXISTS';
    case CURRENT_PASSWORD_MISMATCH = 'CURRENT_PASSWORD_MISMATCH';
    case TRIAL_EXPIRED = 'TRIAL_EXPIRED';
    case TRIAL_PAGE_LIMIT = 'TRIAL_PAGE_LIMIT';
    case TRIAL_UPLOAD_LIMIT = 'TRIAL_UPLOAD_LIMIT';
    case TRIAL_IP_LIMIT = 'TRIAL_IP_LIMIT';
    case TRIAL_FULL = 'TRIAL_FULL';
    case VERIFICATION_CODE_INVALID = 'VERIFICATION_CODE_INVALID';
    case VERIFICATION_CODE_EXPIRED = 'VERIFICATION_CODE_EXPIRED';
    case VERIFICATION_CODE_LOCKED = 'VERIFICATION_CODE_LOCKED';
    case VERIFICATION_RESEND_TOO_SOON = 'VERIFICATION_RESEND_TOO_SOON';
    case VERIFICATION_SEND_LIMIT = 'VERIFICATION_SEND_LIMIT';
    case REGISTRATION_THROTTLED = 'REGISTRATION_THROTTLED';

    // ---------- 서버 문제 (5xx) ----------
    case SERVER_ERROR = 'SERVER_ERROR';
    case SERVICE_UNAVAILABLE = 'SERVICE_UNAVAILABLE';

    /** Laravel 이 CSRF 토큰 만료에 쓰는 상태. Symfony 에 상수가 없어서 여기서만 정의해요. */
    private const HTTP_SESSION_EXPIRED = 419;

    public function status(): int
    {
        return match ($this) {
            self::CREATED,
            self::PAGE_CREATED,
            self::PAGE_DUPLICATED,
            self::SECTION_CREATED,
            self::SECTION_DUPLICATED,
            self::FILE_UPLOADED,
            self::APPLICATION_RECEIVED,
            self::REGISTRATION_COMPLETED,
            self::REGISTRATION_COMPLETED_LOGIN_REQUIRED => Response::HTTP_CREATED,

            self::OK,
            self::UPDATED,
            self::DELETED,
            self::LOGGED_IN,
            self::LOGGED_OUT,
            self::PAGE_DELETED,
            self::PAGE_PUBLISHED,
            self::PAGE_UNPUBLISHED,
            self::SECTION_DELETED,
            self::SECTIONS_REORDERED,
            self::APPLICATION_DELETED,
            self::APPLICATION_UPDATED,
            self::VISIT_RECORDED,
            self::VISIT_SKIPPED,
            self::REGISTRATION_CODE_SENT,
            self::PASSWORD_RESET_CODE_SENT,
            self::PASSWORD_RESET_COMPLETED,
            self::PASSWORD_CHANGED,
            self::TRIAL_STARTED => Response::HTTP_OK,

            self::BAD_REQUEST => Response::HTTP_BAD_REQUEST,
            self::UNAUTHENTICATED,
            self::TRIAL_EXPIRED => Response::HTTP_UNAUTHORIZED,
            self::FORBIDDEN => Response::HTTP_FORBIDDEN,
            self::NOT_FOUND => Response::HTTP_NOT_FOUND,
            self::METHOD_NOT_ALLOWED => Response::HTTP_METHOD_NOT_ALLOWED,
            self::PAYLOAD_TOO_LARGE => Response::HTTP_REQUEST_ENTITY_TOO_LARGE,
            self::SESSION_EXPIRED => self::HTTP_SESSION_EXPIRED,

            self::VALIDATION_FAILED,
            self::LOGIN_FAILED,
            self::PUBLISH_NO_VISIBLE_SECTION,
            self::PUBLISH_NO_VISIBLE_SECTION_KEEPS_LIVE,
            self::SECTION_ORDER_MISMATCH,
            self::APPLICATION_PERIOD_CLOSED,
            self::DUPLICATE_APPLICATION,
            self::APPLY_FORM_ALREADY_EXISTS,
            self::CURRENT_PASSWORD_MISMATCH,
            self::TRIAL_PAGE_LIMIT,
            self::TRIAL_UPLOAD_LIMIT,
            self::VERIFICATION_CODE_INVALID,
            self::VERIFICATION_CODE_EXPIRED,
            self::VERIFICATION_CODE_LOCKED => Response::HTTP_UNPROCESSABLE_ENTITY,

            self::TOO_MANY_REQUESTS,
            self::LOGIN_THROTTLED,
            self::VERIFICATION_RESEND_TOO_SOON,
            self::VERIFICATION_SEND_LIMIT,
            self::REGISTRATION_THROTTLED,
            self::TRIAL_IP_LIMIT => Response::HTTP_TOO_MANY_REQUESTS,

            self::SERVER_ERROR => Response::HTTP_INTERNAL_SERVER_ERROR,
            self::SERVICE_UNAVAILABLE,
            self::TRIAL_FULL => Response::HTTP_SERVICE_UNAVAILABLE,
        };
    }

    /** 화면에 보여줄 문구 (lang/ko/results.php). :seconds 같은 값은 $args 로 넘겨요. */
    public function message(array $args = []): string
    {
        return __('results.'.$this->value, $args);
    }

    public function isSuccess(): bool
    {
        return $this->status() < Response::HTTP_BAD_REQUEST;
    }

    /** Laravel/Symfony 가 던진 HTTP 예외의 상태를 결과 코드로 바꿔요. */
    public static function fromHttpStatus(int $status): self
    {
        return match ($status) {
            Response::HTTP_BAD_REQUEST => self::BAD_REQUEST,
            Response::HTTP_UNAUTHORIZED => self::UNAUTHENTICATED,
            Response::HTTP_FORBIDDEN => self::FORBIDDEN,
            Response::HTTP_NOT_FOUND => self::NOT_FOUND,
            Response::HTTP_METHOD_NOT_ALLOWED => self::METHOD_NOT_ALLOWED,
            Response::HTTP_REQUEST_ENTITY_TOO_LARGE => self::PAYLOAD_TOO_LARGE,
            self::HTTP_SESSION_EXPIRED => self::SESSION_EXPIRED,
            Response::HTTP_UNPROCESSABLE_ENTITY => self::VALIDATION_FAILED,
            Response::HTTP_TOO_MANY_REQUESTS => self::TOO_MANY_REQUESTS,
            Response::HTTP_SERVICE_UNAVAILABLE => self::SERVICE_UNAVAILABLE,
            default => $status >= Response::HTTP_INTERNAL_SERVER_ERROR ? self::SERVER_ERROR : self::BAD_REQUEST,
        };
    }
}
