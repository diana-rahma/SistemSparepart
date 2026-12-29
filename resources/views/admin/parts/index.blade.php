@extends('layouts.app')

@section('content')
<!--begin::App Content Header-->
<div class="app-content-header">
  <!--begin::Container-->
  <div class="container-fluid">
    <!--begin::Row-->
    <div class="row">
      <div class="col-sm-6">
        <h3 class="mb-0"><i class="bi bi-tags-fill text-primary me-2"></i>Kelola Parts</h3>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
          <li class="breadcrumb-item active" aria-current="page">Parts</li>
        </ol>
      </div>
    </div>
    <!--end::Row-->
  </div>
  <!--end::Container-->
</div>
<!--end::App Content Header-->

<!--begin::App Content-->
<div class="app-content">
  <!--begin::Container-->
  <div class="container-fluid">

    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    @if(session('import_summary'))
      @php
        $importSummary = session('import_summary');
        $dupItems = $importSummary['duplicates'] ?? [];
        $invalidJenisItems = $importSummary['invalid_jenis'] ?? [];
      @endphp
      <div class="card border-info shadow-sm mb-4">
        <div class="card-header bg-info-subtle d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
          <strong class="small text-dark"><i class="bi bi-clipboard-data me-1"></i>Ringkasan Import Excel</strong>
          <div class="d-flex flex-wrap gap-2 small">
            <span class="badge bg-success">{{ $importSummary['imported'] ?? 0 }} berhasil</span>
            <span class="badge bg-warning text-dark">{{ count($dupItems) }} duplikat dilewati</span>
            <span class="badge bg-danger">{{ count($invalidJenisItems) }} jenis tidak valid dilewati</span>
          </div>
        </div>
        @if(!empty($dupItems) || !empty($invalidJenisItems))
          <div class="card-body py-2 px-3 small">
            @if(!empty($dupItems))
              <div class="mb-2">
                <strong class="text-warning-emphasis d-block mb-1">Dilewati karena duplikat:</strong>
                <ul class="mb-0 ps-3">
                  @foreach($dupItems as $item)
                    <li>Baris {{ $item['row'] }} — <code>{{ $item['kode'] }}</code>: {{ $item['reason'] }}</li>
                  @endforeach
                </ul>
              </div>
            @endif
            @if(!empty($invalidJenisItems))
              <div>
                <strong class="text-danger d-block mb-1">Dilewati karena jenis tidak valid:</strong>
                <ul class="mb-0 ps-3">
                  @foreach($invalidJenisItems as $item)
                    <li>Baris {{ $item['row'] }} — <code>{{ $item['kode'] }}</code>: {{ $item['reason'] }}</li>
                  @endforeach
                </ul>
              </div>
            @endif
          </div>
        @endif
      </div>
    @endif

    @if($errors->any())
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    <!--begin::Card-->
    <div class="card mb-4 shadow-sm">
      <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
        <div class="d-flex align-items-center gap-2">
          <h3 class="card-title fw-bold m-0">Daftar Parts</h3>
          @if($belumDitentukanCount > 0)
            <a href="{{ route('admin.parts.index', ['jenis' => 'belum']) }}" class="badge bg-secondary-subtle text-secondary border text-decoration-none">
              {{ $belumDitentukanCount }} belum ditentukan
            </a>
          @endif
        </div>
        
        <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
          <form action="{{ route('admin.parts.index') }}" method="GET" class="d-flex flex-wrap align-items-center gap-2">
            @include('admin.partials.per_page')
            <select name="jenis" class="form-select form-select-sm" style="width: 210px;" onchange="this.form.submit()" aria-label="Filter Jenis">
              <option value="">Semua Jenis</option>
              <option value="belum" @selected($jenis === 'belum')>Belum ditentukan ({{ $belumDitentukanCount }})</option>
              <option value="komponen" @selected($jenis === 'komponen')>Komponen</option>
              <option value="sub_komponen" @selected($jenis === 'sub_komponen')>Sub komponen</option>
              <option value="part" @selected($jenis === 'part')>Part</option>
            </select>
            <div class="input-group input-group-sm" style="width: 220px;">
              <input type="text" name="search" class="form-control" placeholder="Cari parts..." value="{{ request('search') }}">
              <button class="btn btn-outline-secondary" type="submit">
                <i class="bi bi-search"></i>
              </button>
              @if(request('search') || request('jenis'))
                <a href="{{ route('admin.parts.index') }}" class="btn btn-outline-danger" title="Reset Filter">
                  <i class="bi bi-x-circle"></i>
                </a>
              @endif
            </div>
          </form>

          <button type="button" class="btn btn-outline-success btn-sm d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#importPartsModal">
            <i class="bi bi-file-earmark-spreadsheet"></i>
            <span>Import Excel</span>
          </button>

          <a href="{{ route('admin.parts.create') }}" class="btn btn-primary btn-sm d-flex align-items-center gap-1">
            <i class="bi bi-plus-lg"></i>
            <span>Tambah Parts</span>
          </a>
        </div>
      </div>
      <!-- /.card-header -->

      <div class="modal fade" id="importPartsModal" tabindex="-1" aria-labelledby="importPartsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('admin.parts.import') }}" method="POST" enctype="multipart/form-data">
              @csrf
              <div class="modal-header">
                <h5 class="modal-title fw-bold" id="importPartsModalLabel">Import Data Parts</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
              </div>
              <div class="modal-body">
                <div class="text-muted small mb-3">
                  <p class="mb-2">Pilih file Excel (<code>.xlsx</code> atau <code>.xls</code>). Baris pertama berisi heading (urutan kolom bebas, tidak peka huruf besar/kecil):</p>
                  <ul class="mb-2 ps-3">
                    <li><strong>Part Number</strong> <em>(wajib)</em> — kode part (dibaca sebagai teks agar nol di depan & angka panjang tetap utuh).</li>
                    <li><strong>Nama Part</strong> <em>(wajib)</em> — nama part.</li>
                    <li><strong>Jenis</strong> <em>(opsional)</em> — nilai valid:
                      <ul class="ps-3 mt-1">
                        <li><code>komponen</code>: muncul di sparepart unit (tingkat 1)</li>
                        <li><code>sub_komponen</code>: isi rincian komponen (tingkat 2; penulisan <code>sub komponen</code> / <code>sub-komponen</code> diterima)</li>
                        <li><code>part</code>: isi rincian sub komponen, tidak punya rincian (tingkat 3)</li>
                      </ul>
                    </li>
                  </ul>
                  <p class="mb-0">Bila kolom/sel <strong>Jenis</strong> kosong, otomatis disimpan sebagai <code>komponen</code>. Kode yang sama dengan <strong>jenis berbeda diizinkan</strong>, sedangkan kombinasi <strong>kode + jenis yang sama dilewati</strong> tanpa mengubah data lama. Baris dengan jenis tidak valid dilewati dan dilaporkan; baris valid lainnya tetap diimpor.</p>
                </div>
                <label for="partsExcelFile" class="form-label">File Excel</label>
                <input type="file" name="file" id="partsExcelFile" class="form-control" accept=".xlsx,.xls" required>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">
                  <i class="bi bi-upload me-1"></i>Import
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-striped align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 60px" class="text-center">#</th>
                <th style="width: 140px">Part Number</th>
                <th>Nama Part</th>
                <th style="width: 150px" class="text-center">Jenis</th>
                <!-- <th>Deskripsi</th> -->
                <th style="width: 160px" class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse($parts as $index => $item)
                <tr>
                  <td class="text-center fw-semibold text-secondary">
                    {{ $parts->firstItem() + $index }}
                  </td>
                  <td>
                    @if($item-> kode_parts)
                      <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                        {{ $item->kode_parts }}
                      </span>
                    @else
                      <span class="text-muted fst-italic">-</span>
                    @endif
                  </td>
                  <td>
                    <span class="fw-bold text-dark">{{ $item->nama_parts }}</span>
                  </td>
                  <td class="text-center">
                    @php
                      $rawJenis = $item->getRawOriginal('jenis');
                      $jenisBadge = match ($rawJenis) {
                        null => ['class' => 'bg-secondary-subtle text-secondary border', 'label' => 'Belum ditentukan'],
                        'sub_komponen' => ['class' => 'bg-primary', 'label' => 'Sub komponen'],
                        'part' => ['class' => 'bg-success', 'label' => 'Part'],
                        default => ['class' => 'bg-secondary', 'label' => 'Komponen'],
                      };
                    @endphp
                    <span class="badge {{ $jenisBadge['class'] }}">{{ $jenisBadge['label'] }}</span>
                  </td>
                  <!-- <td class="text-muted">
                    {{ $item->deskripsi ?? '-' }}
                  </td> -->
                  <td class="text-center">
                    @php
                      $isJenisPart = $item->jenis === 'part';
                      $hasRincianBergambar = $item->rincian && filled($item->rincian->gambar);
                      $rincianUrl = \Illuminate\Support\Facades\Route::has('admin.parts.rincian.edit')
                        ? route('admin.parts.rincian.edit', $item->id)
                        : '#';
                    @endphp
                    <div class="btn-group btn-group-sm" role="group">
                      @if($isJenisPart)
                        <button type="button"
                                class="btn btn-outline-secondary"
                                disabled
                                title="Jenis Part tidak memiliki rincian">
                          <i class="bi bi-diagram-3"></i>
                        </button>
                      @else
                        <a href="{{ $rincianUrl }}"
                           class="btn {{ $hasRincianBergambar ? 'btn-primary' : 'btn-outline-primary' }}"
                           title="{{ $hasRincianBergambar ? 'Edit Rincian (sudah ada gambar)' : 'Atur Rincian' }}">
                          <i class="bi bi-diagram-3"></i>
                        </a>
                      @endif
                      <a href="{{ route('admin.parts.edit', $item->id) }}" class="btn btn-outline-warning" title="Edit Parts">
                        <i class="bi bi-pencil-square"></i>
                      </a>
                      <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal{{ $item->id }}" title="Hapus Parts">
                        <i class="bi bi-trash"></i>
                      </button>
                    </div>

                    <!-- Modal Konfirmasi Hapus -->
                    <div class="modal fade text-start" id="deleteModal{{ $item->id }}" tabindex="-1" aria-labelledby="deleteModalLabel{{ $item->id }}" aria-hidden="true">
                      <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                          <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title" id="deleteModalLabel{{ $item->id }}">
                              <i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Hapus
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                          </div>
                          <div class="modal-body">
                            Apakah Anda yakin ingin menghapus parts <strong>{{ $item->nama_parts }}</strong>?
                            @if($item->stok_count || $item->sparepart_parts_count)
                              <div class="alert alert-warning mt-3 mb-0">
                                Part ini masih digunakan pada {{ $item->stok_count }} data di tabel <strong>stocks</strong>
                                dan {{ $item->sparepart_parts_count }} data di tabel <strong>sparepart_part</strong>.
                                Jika dihapus, data stok dan mapping part tersebut juga akan ikut terhapus.
                              </div>
                            @endif
                          </div>
                          <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <form action="{{ route('admin.parts.destroy', $item->id) }}" method="POST" class="d-inline">
                              @csrf
                              @method('DELETE')
                              <button type="submit" class="btn btn-danger">Hapus</button>
                            </form>
                          </div>
                        </div>
                      </div>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center py-4 text-muted">
                    <i class="bi bi-inbox fs-2 d-block text-secondary mb-2"></i>
                    Belum ada data parts. Klik tombol <strong>Tambah Parts</strong> untuk menambahkan.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
      <!-- /.card-body -->

      
    @if($parts->hasPages())
        <div class="card-footer bg-white">
            <div class="d-flex justify-content-center justify-content-sm-end">
                {{ $parts->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif
    </div>
    <!--end::Card-->

  </div>
  <!--end::Container-->
</div>
<!--end::App Content-->
@endsection
