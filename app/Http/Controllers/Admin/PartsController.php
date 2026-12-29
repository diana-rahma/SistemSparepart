<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Parts;
use App\Models\Sparepart;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PartsController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $jenis = $request->input('jenis');
        $perPage = $this->resolvePerPage($request);

        $parts = Parts::with('rincian')
            ->withCount(['stok', 'sparepartParts'])
            ->when($search, function ($query, $search) {
                return $query->where('nama_parts', 'like', "%{$search}%");
            })
            ->when($jenis === 'belum', fn ($query) => $query->whereNull('jenis'))
            ->when($jenis === 'komponen', fn ($query) => $query->jenisKomponen())
            ->when($jenis === 'sub_komponen', fn ($query) => $query->jenisSubKomponen())
            ->when($jenis === 'part', fn ($query) => $query->jenisPart())
            ->oldest()
            ->paginate($perPage)
            ->withQueryString();

        $belumDitentukanCount = Parts::whereNull('jenis')->count();

        return view('admin.parts.index', compact('parts', 'search', 'jenis', 'belumDitentukanCount'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.parts.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_parts' => 'required|string|max:255',
            'kode_parts' => 'required|string|max:25|unique:parts,kode_parts',
            'jenis'      => 'required|in:komponen,sub_komponen,part',
            'deskripsi'  => 'nullable|string|max:255',
        ], [
            'nama_parts.required' => 'Nama part wajib diisi.',
            'kode_parts.required' => 'Kode part wajib diisi.',
            'kode_parts.unique'   => 'Kode part tersebut sudah ada dalam data.',
            'jenis.required'      => 'Jenis part wajib dipilih.',
            'jenis.in'            => 'Jenis part tidak valid.',
        ]);

        Parts::create($validated);

        return redirect()->route('admin.parts.index')
            ->with('success', 'Data Part berhasil ditambahkan!');
    }

    public function import(Request $request)
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ], [
            'file.required' => 'File Excel wajib dipilih.',
            'file.mimes' => 'File harus berformat .xlsx atau .xls.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        try {
            $spreadsheet = IOFactory::load($validated['file']->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
        } catch (SpreadsheetException $exception) {
            report($exception);

            return redirect()->route('admin.parts.index')
                ->withErrors(['file' => 'File Excel tidak dapat dibaca. Pastikan file tidak rusak.']);
        }

        $headers = array_map(
            fn ($header) => mb_strtolower(trim((string) $header)),
            array_shift($rows) ?? []
        );
        $partNumberColumn = array_search('part number', $headers, true);
        $partNameColumn = array_search('nama part', $headers, true);
        $jenisColumn = array_search('jenis', $headers, true);

        if ($partNumberColumn === false || $partNameColumn === false) {
            $spreadsheet->disconnectWorksheets();

            return redirect()->route('admin.parts.index')
                ->withErrors(['file' => 'Header Excel wajib memuat kolom "Part Number" dan "Nama Part" pada baris pertama.']);
        }

        $validJenisList = ['komponen', 'sub_komponen', 'part'];
        $importRows = [];
        $seenKeys = []; // key => nomor baris pertama di file
        $skippedDuplicates = [];
        $skippedInvalidJenis = [];
        $rowErrors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            if (collect($row)->every(fn ($value) => trim((string) $value) === '')) {
                continue;
            }

            $kode = $this->readCellAsCodeString($sheet, $partNumberColumn, $rowNumber);
            $nama = trim((string) ($row[$partNameColumn] ?? ''));
            $rawJenis = $jenisColumn === false ? '' : trim((string) ($row[$jenisColumn] ?? ''));
            $normalizedJenis = $rawJenis === ''
                ? 'komponen'
                : preg_replace('/[\s\-]+/', '_', mb_strtolower($rawJenis));

            $basicValidator = Validator::make([
                'kode_parts' => $kode,
                'nama_parts' => $nama,
            ], [
                'kode_parts' => ['required', 'string', 'max:25'],
                'nama_parts' => ['required', 'string', 'max:255'],
            ], [
                'kode_parts.required' => 'Part Number wajib diisi.',
                'kode_parts.max' => 'Part Number maksimal 25 karakter.',
                'nama_parts.required' => 'Nama Part wajib diisi.',
                'nama_parts.max' => 'Nama Part maksimal 255 karakter.',
            ]);

            if ($basicValidator->fails()) {
                $rowErrors[] = 'Baris '.$rowNumber.': '.implode(' ', $basicValidator->errors()->all());

                continue;
            }

            if (! in_array($normalizedJenis, $validJenisList, true)) {
                $skippedInvalidJenis[] = [
                    'row' => $rowNumber,
                    'kode' => $kode,
                    'value' => $rawJenis,
                    'reason' => 'Nilai jenis "'.$rawJenis.'" tidak valid. Gunakan: komponen, sub_komponen, atau part.',
                ];

                continue;
            }

            $key = $this->makePartImportKey($kode, $normalizedJenis);
            if (isset($seenKeys[$key])) {
                $skippedDuplicates[] = [
                    'row' => $rowNumber,
                    'kode' => $kode,
                    'jenis' => $normalizedJenis,
                    'reason' => "Duplikat dengan baris {$seenKeys[$key]} dalam file (jenis: {$normalizedJenis}).",
                ];

                continue;
            }

            $seenKeys[$key] = $rowNumber;
            $importRows[] = [
                'row' => $rowNumber,
                'key' => $key,
                'data' => [
                    'kode_parts' => $kode,
                    'nama_parts' => $nama,
                    'jenis' => $normalizedJenis,
                ],
            ];
        }

        $spreadsheet->disconnectWorksheets();

        if ($rowErrors !== []) {
            return redirect()->route('admin.parts.index')
                ->withErrors(['file' => implode(' ', $rowErrors)]);
        }

        if ($importRows === [] && $skippedDuplicates === [] && $skippedInvalidJenis === []) {
            return redirect()->route('admin.parts.index')
                ->withErrors(['file' => 'Tidak ada data Part yang dapat diimpor.']);
        }

        // Muat seluruh pasangan (kode_parts, jenis) yang sudah ada SEKALI sebelum memproses baris
        $existingKeys = [];
        foreach (DB::table('parts')->select(['kode_parts', 'jenis'])->get() as $existingPart) {
            $existingKode = trim((string) ($existingPart->kode_parts ?? ''));
            $existingJenis = ($existingPart->jenis === null || $existingPart->jenis === '')
                ? 'komponen'
                : (string) $existingPart->jenis;

            if ($existingKode !== '') {
                $existingKeys[$this->makePartImportKey($existingKode, $existingJenis)] = true;
            }
        }

        $importedCount = 0;

        foreach ($importRows as $entry) {
            $data = $entry['data'];
            $key = $entry['key'];

            if (isset($existingKeys[$key])) {
                $skippedDuplicates[] = [
                    'row' => $entry['row'],
                    'kode' => $data['kode_parts'],
                    'jenis' => $data['jenis'],
                    'reason' => "Sudah ada di database (jenis: {$data['jenis']}).",
                ];

                continue;
            }

            try {
                Parts::create($data);
                $existingKeys[$key] = true;
                $importedCount++;
            } catch (UniqueConstraintViolationException $exception) {
                $existingKeys[$key] = true;
                $skippedDuplicates[] = [
                    'row' => $entry['row'],
                    'kode' => $data['kode_parts'],
                    'jenis' => $data['jenis'],
                    'reason' => "Sudah ada di database (jenis: {$data['jenis']}).",
                ];
            } catch (QueryException $exception) {
                if (! $this->isUniqueConstraintViolation($exception)) {
                    throw $exception;
                }

                $existingKeys[$key] = true;
                $skippedDuplicates[] = [
                    'row' => $entry['row'],
                    'kode' => $data['kode_parts'],
                    'jenis' => $data['jenis'],
                    'reason' => "Sudah ada di database (jenis: {$data['jenis']}).",
                ];
            }
        }

        usort($skippedDuplicates, fn ($a, $b) => $a['row'] <=> $b['row']);

        $duplicateCount = count($skippedDuplicates);
        $invalidJenisCount = count($skippedInvalidJenis);

        $summaryParts = ["{$importedCount} berhasil ditambahkan"];
        if ($duplicateCount > 0) {
            $summaryParts[] = "{$duplicateCount} duplikat dilewati";
        }
        if ($invalidJenisCount > 0) {
            $summaryParts[] = "{$invalidJenisCount} jenis tidak valid dilewati";
        }

        return redirect()->route('admin.parts.index')
            ->with('success', 'Impor selesai: '.implode(', ', $summaryParts).'.')
            ->with('import_summary', [
                'imported' => $importedCount,
                'duplicates' => $skippedDuplicates,
                'invalid_jenis' => $skippedInvalidJenis,
            ]);
    }

    private function makePartImportKey(string $kode, string $jenis): string
    {
        return mb_strtolower(trim($kode))."\0".mb_strtolower(trim($jenis));
    }

    private function readCellAsCodeString(Worksheet $sheet, int $columnIndex, int $rowNumber): string
    {
        $coordinate = Coordinate::stringFromColumnIndex($columnIndex + 1).$rowNumber;
        if (! $sheet->cellExists($coordinate)) {
            return '';
        }

        $cell = $sheet->getCell($coordinate);
        $dataType = $cell->getDataType();
        $rawValue = $cell->getValue();

        if ($rawValue === null) {
            return '';
        }

        if ($dataType === DataType::TYPE_FORMULA) {
            $calculated = $cell->getCalculatedValue();
            if (is_int($calculated)) {
                return (string) $calculated;
            }
            if (is_float($calculated)) {
                return $this->formatNumericCode($calculated);
            }

            return trim((string) $calculated);
        }

        if ($dataType === DataType::TYPE_NUMERIC && ! SpreadsheetDate::isDateTime($cell)) {
            $formatted = trim((string) $cell->getFormattedValue());
            $formatCode = trim((string) $cell->getStyle()->getNumberFormat()->getFormatCode());

            // Format General atau hasil notasi ilmiah (mis. 1.014060001E+9) diubah ke string angka biasa.
            // Format angka khusus (mis. 00000) dipertahankan agar nol di depan tidak hilang.
            if (
                $formatCode === ''
                || strcasecmp($formatCode, NumberFormat::FORMAT_GENERAL) === 0
                || preg_match('/^-?\d+(?:\.\d+)?[eE][+-]?\d+$/', $formatted)
            ) {
                return $this->formatNumericCode($rawValue);
            }

            return $formatted;
        }

        return trim((string) $cell->getFormattedValue());
    }

    private function formatNumericCode(int|float|string $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        $floatValue = (float) $value;
        if (fmod($floatValue, 1.0) == 0.0) {
            return sprintf('%.0f', $floatValue);
        }

        return rtrim(rtrim(sprintf('%.10F', $floatValue), '0'), '.');
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        return in_array($sqlState, ['23000', '23505'], true)
            || in_array($driverCode, [1062, 19], true);
    }

    /**
     * Display the specified resource.
     */
    public function show(int $id)
    {
        return redirect()->route('admin.parts.edit', $id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id)
    {
        $parts = Parts::findOrFail($id);

        return view('admin.parts.edit', compact('parts'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id)
    {
        $parts = Parts::findOrFail($id);

        $validated = $request->validate([
            'nama_parts' => 'required|string|max:255',
            'kode_parts' => [
                'required',
                'string',
                'max:25',
                Rule::unique('parts', 'kode_parts')->ignore($id),
            ],
            'jenis'      => 'nullable|in:komponen,sub_komponen,part',
            'deskripsi'  => 'nullable|string|max:255',
        ], [
            'nama_parts.required' => 'Nama part wajib diisi.',
            'kode_parts.required' => 'Kode part wajib diisi.',
            'kode_parts.unique'   => 'Kode part tersebut sudah ada dalam data.',
            'jenis.in'            => 'Jenis part tidak valid.',
        ]);

        if ($request->exists('jenis')) {
            $jenisBaru = $validated['jenis'] ?? null;
            $alasan = $parts->alasanJenisTidakBolehDiubah($jenisBaru);

            if ($alasan !== null) {
                return redirect()->route('admin.parts.edit', $parts->id)
                    ->withInput()
                    ->withErrors(['jenis' => $alasan]);
            }

            $validated['jenis'] = $jenisBaru;
        }

        $parts->update($validated);

        return redirect()->route('admin.parts.index')
            ->with('success', 'Data Part berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id)
    {
        $parts = Parts::findOrFail($id);
        $parts->delete();

        return redirect()->route('admin.parts.index')
            ->with('success', 'Data part berhasil dihapus!');
    }

    public function editRincian(Parts $part)
    {
        $part->load('rincian');
        $dipakaiDiSparepartPart = $part->sparepartParts()->exists();
        $rincianPunyaMapping = $part->rincian
            ? $part->rincian->sparepartParts()->exists()
            : false;

        return view('admin.parts.rincian', compact('part', 'dipakaiDiSparepartPart', 'rincianPunyaMapping'));
    }

    public function updateRincian(Request $request, Parts $part)
    {
        $validated = $request->validate([
            'jenis' => ['required', Rule::in(['komponen', 'sub_komponen', 'part'])],
            'gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ], [
            'jenis.required' => 'Jenis part wajib dipilih.',
            'jenis.in' => 'Jenis part tidak valid.',
            'gambar.file' => 'File tidak valid.',
            'gambar.mimes' => 'Format file harus jpg, jpeg, png, webp, atau pdf.',
            'gambar.max' => 'Ukuran file maksimal 10MB.',
        ]);

        $oldPath = null;
        $newPath = null;

        try {
            $errorMessage = DB::transaction(function () use ($request, $part, $validated, &$oldPath, &$newPath) {
                $newJenis = $validated['jenis'];

                $alasan = $part->alasanJenisTidakBolehDiubah($newJenis);
                if ($alasan !== null) {
                    return $alasan;
                }

                if ($newJenis === 'part' && $request->hasFile('gambar')) {
                    return 'Jenis Part adalah tingkat terbawah dan tidak dapat memiliki rincian atau gambar.';
                }

                $part->update(['jenis' => $newJenis]);

                if ($newJenis !== 'part' && $request->hasFile('gambar')) {
                    $rincian = Sparepart::firstOrCreate(
                        ['part_id' => $part->id],
                        ['nama_sparepart' => 'Rincian '.$part->nama_parts]
                    );

                    $oldPath = $rincian->gambar;
                    $newPath = $request->file('gambar')->store('spareparts', 'supabase');

                    $rincian->update(['gambar' => $newPath]);
                }

                return null;
            });
        } catch (\Throwable $exception) {
            if ($newPath) {
                Storage::disk('supabase')->delete($newPath);
            }

            throw $exception;
        }

        if ($errorMessage !== null) {
            return redirect()->route('admin.parts.rincian.edit', $part->id)
                ->withInput()
                ->withErrors(['jenis' => $errorMessage]);
        }

        if (
            $newPath && $oldPath && $oldPath !== $newPath &&
            ! str_starts_with($oldPath, 'storage/') &&
            ! str_starts_with($oldPath, 'http://') &&
            ! str_starts_with($oldPath, 'https://')
        ) {
            Storage::disk('supabase')->delete($oldPath);
        }

        return redirect()->route('admin.parts.rincian.edit', $part->id)
            ->with('success', 'Rincian part berhasil diperbarui!');
    }
}
