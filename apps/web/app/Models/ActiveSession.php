<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Sesi latihan yang sedang berjalan, satu per (akun, perangkat). PRD §4.9 A. */
class ActiveSession extends Model
{
    public const LEGACY = 'legacy';

    protected $guarded = [];

    protected $casts = ['data' => 'array'];

    /** Ringkasan untuk daftar "Sesi yang belum selesai" (tanpa jawaban). */
    public function summary(?string $device): array
    {
        $d = $this->data ?? [];

        return [
            'id' => $this->id, 'code' => $d['code'] ?? null, 'mode' => $d['mode'] ?? null,
            'answered' => count($d['answers'] ?? []), 'total' => count($d['qids'] ?? []),
            'deadlineAt' => $d['deadlineAt'] ?? null, 'updatedAt' => $this->updated_at?->getTimestampMs(),
            'mine' => $device !== null && $this->device_id === $device,
        ];
    }
}
