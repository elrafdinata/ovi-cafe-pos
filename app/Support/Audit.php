<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/** Catat kejadian penting (siapa, kapan, apa). Kegagalan mencatat TIDAK boleh mengganggu proses utama. */
class Audit
{
    public static function log(string $action, string $description, ?Model $subject = null, array $meta = []): void
    {
        try {
            AuditLog::create([
                'user_id'      => auth()->id() ?? ($meta['user_id'] ?? null),
                'action'       => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id'   => $subject?->getKey(),
                'description'  => mb_substr($description, 0, 250),
                'meta'         => $meta ?: null,
                'ip'           => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
