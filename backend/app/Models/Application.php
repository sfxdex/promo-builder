<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 공개 페이지에서 받은 신청 한 건.
 *
 * @property int $id
 * @property int $page_id
 * @property string $name
 * @property string $phone 암호화 저장, 읽을 때는 평문
 * @property string $phone_hash
 * @property string|null $utm_source
 * @property array<int, array{label: string, type: string, value: string|array<int, string>|null}>|null $answers
 * @property string $status 처리 상태 (config/builder.php 의 application_statuses)
 * @property string|null $memo 관리자 메모
 * @property Carbon $agreed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Application extends Model
{
    use HasFactory, Prunable;

    public const STATUS_PENDING = 'pending';

    /** 새 신청은 "대기" 로 시작해요. (DB 기본값과 같게 해서, 만들자마자 응답에도 상태가 들어가요) */
    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected $fillable = [
        'page_id',
        'name',
        'phone',
        'phone_hash',
        'utm_source',
        'answers',
        'status',
        'memo',
        'agreed_at',
    ];

    protected $hidden = [
        'phone_hash',
    ];

    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',  // DB에는 암호문, 코드에서는 평문으로 보여요
            'answers' => 'encrypted:array', // 추가 질문 답변 (주소 등 개인정보가 들어올 수 있어서 암호화)
            'memo' => 'encrypted', // 관리자 메모 (고객 정보가 들어갈 수 있어서 암호화)
            'agreed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * 전화번호를 숫자만 남겨서 통일해요. 010-1234-5678 -> 01012345678
     */
    public static function normalizePhone(string $phone): string
    {
        return preg_replace('/[^0-9]/', '', $phone);
    }

    /**
     * 암호화된 값은 매번 달라지기 때문에, 중복 확인용 해시를 따로 저장해요.
     */
    /** 01012345678 → 010-1234-5678. 엑셀이 앞자리 0 을 지우지 않게 CSV 에서 써요. */
    public static function formatPhone(?string $phone): string
    {
        $digits = self::normalizePhone((string) $phone);

        return preg_match('/^(\d{3})(\d{3,4})(\d{4})$/', $digits, $m) ? "{$m[1]}-{$m[2]}-{$m[3]}" : $digits;
    }

    public static function hashPhone(string $phone): string
    {
        return hash_hmac('sha256', self::normalizePhone($phone), config('app.key'));
    }

    /**
     * 보관 기간이 지난 신청 정보는 model:prune 명령이 매일 지워요. (routes/console.php)
     */
    public function prunable(): Builder
    {
        $days = (int) config('builder.application_retention_days');

        return static::where('created_at', '<', now()->subDays($days));
    }
}
