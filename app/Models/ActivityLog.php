<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'description', 'meta', 'ip_address'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    /** Label tampilan dan nada badge per jenis aktivitas. */
    private const ACTIONS = [
        'login.success' => ['Masuk', 'success'],
        'login.failed' => ['Masuk gagal', 'danger'],
        'login.locked' => ['Login diblokir', 'warning'],
        'logout' => ['Keluar', 'neutral'],
        'profile.updated' => ['Profil diperbarui', 'info'],
        'password.changed' => ['Kata sandi diganti', 'info'],
        'criterion.created' => ['Kriteria ditambah', 'success'],
        'criterion.updated' => ['Kriteria diubah', 'info'],
        'criterion.toggled' => ['Status kriteria diubah', 'info'],
        'criterion.deleted' => ['Kriteria dihapus', 'danger'],
        'criterion.maps_changed' => ['Pemetaan nilai diubah', 'warning'],
        'alternative.created' => ['Alternatif ditambah', 'success'],
        'alternative.updated' => ['Alternatif diubah', 'info'],
        'alternative.deleted' => ['Alternatif dihapus', 'danger'],
        'ahp.calculated' => ['AHP dihitung', 'info'],
        'weights.manual_saved' => ['Bobot manual diaktifkan', 'warning'],
        'weights.ahp_applied' => ['Bobot AHP diterapkan', 'warning'],
        'saw.calculated' => ['SAW dihitung', 'success'],
        'import.committed' => ['Import alternatif', 'warning'],
        'export.downloaded' => ['Ekspor data', 'info'],
                'price_category.updated' => ['Kategori harga diubah', 'warning'],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getLabelAttribute(): string
    {
        return self::ACTIONS[$this->action][0] ?? $this->action;
    }

    public function getToneAttribute(): string
    {
        return self::ACTIONS[$this->action][1] ?? 'neutral';
    }
}