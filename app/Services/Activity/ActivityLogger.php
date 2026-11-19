<?php

namespace App\Services\Activity;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Pencatat aktivitas admin. Kegagalan mencatat tidak boleh menggagalkan aksi utama,
 * sehingga error dilaporkan ke log aplikasi lalu diabaikan.
 */
final class ActivityLogger
{
    public static function record(string $action, ?string $description = null, array $meta = [], ?int $userId = null): void
    {
        try {
            ActivityLog::create([
                'user_id' => $userId ?? Auth::id(),
                'action' => $action,
                'description' => $description,
                'meta' => $meta ?: null,
                'ip_address' => request()?->ip(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}