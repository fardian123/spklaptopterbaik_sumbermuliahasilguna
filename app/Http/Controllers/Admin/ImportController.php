<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TargetSegment;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImportUploadRequest;
use App\Models\PriceCategoryMap;
use App\Services\Activity\ActivityLogger;
use App\Services\Export\TabularExporter;
use App\Services\Import\AlternativeColumns;
use App\Services\Import\AlternativeImportService;
use App\Services\Import\ImportFileException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function __construct(private readonly AlternativeImportService $import)
    {
    }

    public function index(): View
    {
        return view('admin.import.index', [
            'policies' => AlternativeImportService::POLICIES,
            'columns' => AlternativeColumns::FIELDS,
            'segments' => TargetSegment::values(),
            'categories' => PriceCategoryMap::orderBy('sort_order')->pluck('category')->all(),
            'hasPending' => session()->has('import'),
        ]);
    }

    public function upload(ImportUploadRequest $request): RedirectResponse
    {
        $this->discardPending();

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension()) === 'xlsx' ? 'xlsx' : 'csv';
        $relative = $file->storeAs('imports', Str::uuid().'.'.$extension, 'local');
        $policy = $request->validated('policy');

        try {
            $this->import->analyze(Storage::disk('local')->path($relative), $extension, $policy);
        } catch (ImportFileException $e) {
            Storage::disk('local')->delete($relative);

            return back()->withErrors(['file' => $e->getMessage()])->withInput(['policy' => $policy]);
        }

        session(['import' => [
            'file' => $relative,
            'ext' => $extension,
            'policy' => $policy,
            'name' => $file->getClientOriginalName(),
        ]]);

        return redirect()->route('admin.import.preview');
    }

    public function preview(): View|RedirectResponse
    {
        $state = session('import');
        if (! $state) {
            return redirect()->route('admin.import.index')->with('error', 'Tidak ada berkas import yang menunggu. Unggah berkas terlebih dahulu.');
        }

        try {
            $analysis = $this->import->analyze(Storage::disk('local')->path($state['file']), $state['ext'], $state['policy']);
        } catch (ImportFileException $e) {
            $this->discardPending();

            return redirect()->route('admin.import.index')->with('error', $e->getMessage());
        }

        return view('admin.import.preview', [
            'analysis' => $analysis,
            'state' => $state,
            'policyLabel' => AlternativeImportService::POLICIES[$state['policy']],
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $state = session('import');
        if (! $state) {
            return redirect()->route('admin.import.index')->with('error', 'Tidak ada berkas import yang menunggu.');
        }

        try {
            $result = $this->import->commit(Storage::disk('local')->path($state['file']), $state['ext'], $state['policy']);
        } catch (ImportFileException $e) {
            return redirect()->route('admin.import.preview')->with('error', $e->getMessage());
        }

        ActivityLogger::record('import.committed', "Import alternatif: {$result['created']} dibuat, {$result['updated']} diperbarui, {$result['skipped']} dilewati.", [
            'file' => $state['name'],
            'policy' => $state['policy'],
            'result' => $result,
        ]);

        $this->discardPending();

        return redirect()->route('admin.import.index')->with('status',
            "Import selesai: {$result['created']} dibuat, {$result['updated']} diperbarui, {$result['skipped']} dilewati. "
            .'Bila data berubah, hasil SAW menjadi kedaluwarsa; jalankan ulang SAW.');
    }

    public function cancel(): RedirectResponse
    {
        $this->discardPending();

        return redirect()->route('admin.import.index')->with('status', 'Import dibatalkan.');
    }

    public function template(string $format, TabularExporter $exporter): StreamedResponse
    {
        $notes = [
            'Petunjuk' => array_merge(
                [
                    ['Kolom', 'Keterangan'],
                    ['Kode, Vendor, Nama Produk, SKU, Prosesor, RAM, Storage, GPU, Layar, Kategori Harga, Segmen Target', 'Wajib diisi'],
                    ['Harga Aktual, Stok, Aktif, Perlu Ditinjau, Catatan Tinjauan', 'Opsional; sel kosong = tidak diubah (atau bawaan untuk data baru)'],
                    ['Stok', 'Bilangan bulat >= 0 (bawaan: 0)'],
                    ['RAM, Storage', 'Angka GB atau teks seperti "16 GB" / "1 TB"'],
                    ['Aktif, Perlu Ditinjau', 'Ya atau Tidak'],
                    ['Maksimal', '1000 baris dan 2 MB per berkas'],
                    ['', ''],
                    ['Segmen Target yang valid', ''],
                ],
                array_map(fn ($s) => ['', $s], TargetSegment::values()),
                [['', ''], ['Kategori Harga yang valid', '']],
                array_map(fn ($c) => ['', $c], PriceCategoryMap::orderBy('sort_order')->pluck('category')->all()),
            ),
        ];

        return $exporter->download($format, 'template-import-alternatif.'.$format, AlternativeColumns::labels(), [], $notes);
    }

    private function discardPending(): void
    {
        if ($state = session('import')) {
            Storage::disk('local')->delete($state['file']);
        }
        session()->forget('import');
    }
}