<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Parts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PartsController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $parts = Parts::withCount(['stok', 'sparepartParts'])
            ->when($search, function ($query, $search) {
                return $query->where('nama_parts', 'like', "%{$search}%");
            })
            ->oldest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.parts.index', compact('parts', 'search'));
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
            'deskripsi'  => 'nullable|string|max:255',
        ], [
            'nama_parts.required' => 'Nama part wajib diisi.',
            'kode_parts.required' => 'Kode part wajib diisi.',
            'kode_parts.unique'   => 'Kode part tersebut sudah ada dalam data.',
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
            $rows = IOFactory::load($validated['file']->getRealPath())
                ->getActiveSheet()
                ->toArray(null, true, true, false);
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

        if ($partNumberColumn === false || $partNameColumn === false) {
            return redirect()->route('admin.parts.index')
                ->withErrors(['file' => 'Header Excel wajib memuat kolom "Part Number" dan "Nama Part" pada baris pertama.']);
        }

        $importRows = [];
        $seenPartNumbers = [];
        $skippedDuplicates = 0;

        foreach ($rows as $index => $row) {
            if (collect($row)->every(fn ($value) => trim((string) $value) === '')) {
                continue;
            }

            $data = [
                'kode_parts' => trim((string) ($row[$partNumberColumn] ?? '')),
                'nama_parts' => trim((string) ($row[$partNameColumn] ?? '')),
            ];

            $rowValidator = Validator::make($data, [
                'kode_parts' => ['required', 'string', 'max:25'],
                'nama_parts' => ['required', 'string', 'max:255'],
            ], [
                'kode_parts.required' => 'Part Number wajib diisi.',
                'kode_parts.max' => 'Part Number maksimal 25 karakter.',
                'nama_parts.required' => 'Nama Part wajib diisi.',
                'nama_parts.max' => 'Nama Part maksimal 255 karakter.',
            ]);

            if ($rowValidator->fails()) {
                return redirect()->route('admin.parts.index')
                    ->withErrors(['file' => 'Baris '.($index + 2).': '.implode(' ', $rowValidator->errors()->all())]);
            }

            $partNumberKey = mb_strtolower($data['kode_parts']);
            if (isset($seenPartNumbers[$partNumberKey])) {
                $skippedDuplicates++;

                continue;
            }

            $seenPartNumbers[$partNumberKey] = true;
            $importRows[] = $data;
        }

        if ($importRows === [] && $skippedDuplicates === 0) {
            return redirect()->route('admin.parts.index')
                ->withErrors(['file' => 'Tidak ada data Part yang dapat diimpor.']);
        }

        [$importedCount, $skippedDuplicates] = DB::transaction(function () use ($importRows, $skippedDuplicates) {
            $existingPartNumbers = [];

            foreach (array_chunk(array_column($importRows, 'kode_parts'), 500) as $partNumbers) {
                $existingPartNumbers = array_merge(
                    $existingPartNumbers,
                    Parts::whereIn('kode_parts', $partNumbers)
                        ->pluck('kode_parts')
                        ->map(fn ($partNumber) => mb_strtolower(trim($partNumber)))
                        ->all()
                );
            }

            $existingPartNumbers = array_fill_keys($existingPartNumbers, true);
            $importedCount = 0;

            foreach ($importRows as $data) {
                $partNumberKey = mb_strtolower($data['kode_parts']);
                if (isset($existingPartNumbers[$partNumberKey])) {
                    $skippedDuplicates++;

                    continue;
                }

                Parts::create($data);
                $existingPartNumbers[$partNumberKey] = true;
                $importedCount++;
            }

            return [$importedCount, $skippedDuplicates];
        });

        return redirect()->route('admin.parts.index')
            ->with('success', "Impor selesai: {$importedCount} Part ditambahkan, {$skippedDuplicates} baris duplikat dilewati.");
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
            'deskripsi'  => 'nullable|string|max:255',
        ], [
            'nama_parts.required' => 'Nama part wajib diisi.',
            'kode_parts.required' => 'Kode part wajib diisi.',
            'kode_parts.unique'   => 'Kode part tersebut sudah ada dalam data.',
        ]);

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
}
