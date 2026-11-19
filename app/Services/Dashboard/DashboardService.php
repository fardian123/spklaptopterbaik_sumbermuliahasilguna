<?php

namespace App\Services\Dashboard;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data ringkasan dashboard. Nilai null berarti tabelnya belum ada (modul belum dibuat),
 * sehingga tampilan menunjukkan "belum tersedia", bukan angka palsu.
 */
class DashboardService
{
    public function summary(): array
    {
        return [
            'total_alternatif' => $this->countRows('alternatives'),
            'total_vendor' => $this->countDistinct('alternatives', 'vendor'),
            'kriteria_aktif' => $this->countRows('criteria', ['is_active' => true]),
        ];
    }

    public function recentActivities(int $limit = 8): Collection
    {
        return ActivityLog::with('user:id,name')->latest('id')->limit($limit)->get();
    }

    private function countRows(string $table, array $where = []): ?int
    {
        if (! Schema::hasTable($table)) {
            return null;
        }

        return DB::table($table)->where($where)->count();
    }

    private function countDistinct(string $table, string $column): ?int
    {
        if (! Schema::hasTable($table)) {
            return null;
        }

        return DB::table($table)->distinct()->count($column);
    }
}