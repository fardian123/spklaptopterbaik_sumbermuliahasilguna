<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alternative;
use App\Services\Activity\ActivityLogger;
use App\Services\Export\TabularExporter;
use App\Services\Import\AlternativeColumns;
use App\Services\Saw\SawService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /** Kolom sama dengan template import, sehingga hasil ekspor bisa diimpor kembali. */
    public function alternatives(string $format, TabularExporter $exporter): StreamedResponse
    {
        $rows = (function () {
            foreach (Alternative::orderBy('id')->cursor() as $a) {
                yield [
                    $a->code, $a->vendor, $a->product_title, $a->sku, $a->processor,
                    (int) $a->ram_gb, (int) $a->storage_gb, $a->gpu, $a->screen, $a->price_category,
                    $a->target_segment->value,
                    $a->actual_price !== null ? (int) $a->actual_price : null,
                    (int) $a->stock,
                    $a->is_active ? 'Ya' : 'Tidak',
                    $a->needs_review ? 'Ya' : 'Tidak',
                    $a->review_note,
                ];
            }
        })();

        ActivityLogger::record('export.downloaded', 'Ekspor data alternatif ('.$format.').', ['type' => 'alternatives', 'format' => $format]);

        return $exporter->download($format, 'retrotech-alternatif-'.now()->format('Ymd-His').'.'.$format, AlternativeColumns::labels(), $rows);
    }

    public function ranking(string $format, TabularExporter $exporter, SawService $saw): StreamedResponse|RedirectResponse
    {
        $run = $saw->latestRun();
        if (! $run) {
            return redirect()->route('admin.import.index')->with('error', 'Belum ada hasil SAW untuk diekspor. Jalankan perhitungan SAW terlebih dahulu.');
        }

        $results = $run->results()->get();
        $segmentRanks = $saw->segmentRanks($results);
        [$stateLabel] = \App\Models\SawRun::stateBadge($saw->stateOf($run));

        $rows = $results->map(fn ($r) => [
            $r->rank, $segmentRanks[$r->id] ?? null, $r->alternative_code, $r->vendor, $r->product_title,
            $r->target_segment, $r->price_category, round($r->score, 6), $stateLabel.' (SAW #'.$run->id.')',
        ]);

        ActivityLogger::record('export.downloaded', 'Ekspor ranking SAW #'.$run->id.' ('.$format.').', ['type' => 'ranking', 'run_id' => $run->id, 'format' => $format]);

        return $exporter->download(
            $format,
            'retrotech-ranking-'.now()->format('Ymd-His').'.'.$format,
            ['Rank Global', 'Rank Segmen', 'Kode', 'Vendor', 'Nama Produk', 'Segmen Target', 'Kategori Harga', 'Skor', 'Status Hasil'],
            $rows
        );
    }
}