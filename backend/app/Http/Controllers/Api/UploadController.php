<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Console\Commands\PruneTrialsCommand;
use App\Enums\ResultCode;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\UploadResource;
use App\Http\Responses\ApiResponse;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UploadController extends Controller
{
    private const PER_PAGE = 30;

    private const MAX_NAME_LENGTH = 255; // uploads.original_name 길이

    /** 이미지 보관함: 내가 올린 이미지 (최근 것부터) */
    public function index(Request $request): JsonResponse
    {
        return ApiResponse::paginated(
            Upload::where('user_id', $request->user()->id)->latest()->latest('id')->paginate(self::PER_PAGE),
            UploadResource::class,
        );
    }

    /** 파일 이름을 랜덤으로 저장해요. 이미지를 바꾸면 주소도 바뀌어서 브라우저 캐시 문제가 없어요. */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ]);

        $user = $request->user();
        $file = $request->file('file');

        $upload = DB::transaction(function () use ($user, $file) {
            $this->ensureTrialUploadLimit($user);

            // 체험판 이미지는 계정별 폴더에 따로 둬서 시간이 지나면 폴더째 지워요.
            $directory = $user->isTrial() ? PruneTrialsCommand::uploadDirectory($user->id) : 'uploads/'.now()->format('Y/m');

            return Upload::create([
                'user_id' => $user->id,
                'path' => $file->store($directory, 'public'),
                'original_name' => mb_substr($file->getClientOriginalName(), 0, self::MAX_NAME_LENGTH),
                'size' => (int) $file->getSize(),
            ]);
        });

        return ApiResponse::success(UploadResource::make($upload), ResultCode::FILE_UPLOADED);
    }

    /** 계정 행을 잠근 채로 세서 동시에 올려도 제한을 넘지 않게 해요. (docs/policies/05-trial-mode.md) */
    private function ensureTrialUploadLimit(User $user): void
    {
        if (! $user->isTrial()) {
            return;
        }

        User::whereKey($user->id)->lockForUpdate()->first();
        $max = (int) config('builder.trial.max_uploads');

        if ($user->uploads()->count() >= $max) {
            throw new ApiException(ResultCode::TRIAL_UPLOAD_LIMIT, ['max' => $max]);
        }
    }
}
