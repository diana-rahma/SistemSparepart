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
          <form action="{{ route('admin.parts.index') }}" method="GET" class="d-flex flex-wrap gap-2">
            <select name="jenis" class="form-select form-select-sm" style="width: 210px;" onchange="this.form.submit()" aria-label="Filter Jenis">
              <option value="">Semua Jenis</option>
              <option value="belum" @selected($jenis === 'belum')>Belum ditentukan ({{ $belumDitentukanCount }})</option>
              <option value="part" @selected($jenis === 'part')>Part</option>
              <option value="sub_part" @selected($jenis === 'sub_part')>Sub part</option>
              <option value="komponen" @selected($jenis === 'komponen')>Komponen</option>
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
                <p class="text-muted small">Pilih file Excel (.xlsx atau .xls). Baris pertama wajib berisi header <strong>Part Number</strong> dan <strong>Nama Part</strong>. Kolom <strong>Jenis</strong> bersifat opsional (<code>part</code>, <code>sub_part</code>, atau <code>komponen</code>; jika kosong atau tidak ada, disimpan sebagai <em>belum ditentukan</em> dan tetap diperlakukan sebagai <code>part</code> pada mapping). Part Number duplikat akan dilewati.</p>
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
                        'sub_part' => ['class' => 'bg-primary', 'label' => 'Sub part'],
                        'komponen' => ['class' => 'bg-success', 'label' => 'Komponen'],
                        default => ['class' => 'bg-secondary', 'label' => 'Part'],
                      };
                    @endphp
                    <span class="badge {{ $jenisBadge['class'] }}">{{ $jenisBadge['label'] }}</span>
                  </td>
                  <!-- <td class="text-muted">
                    {{ $item->deskripsi ?? '-' }}
                  </td> -->
                  <td class="text-center">
                    @php
                      $hasRincianBergambar = $item->rincian && filled($item->rincian->gambar);
                      $rincianUrl = \Illuminate\Support\Facades\Route::has('admin.parts.rincian.edit')
                        ? route('admin.parts.rincian.edit', $item->id)
                        : '#';
                    @endphp
                    <div class="btn-group btn-group-sm" role="group">
                      <a href="{{ $rincianUrl }}"
                         class="btn {{ $hasRincianBergambar ? 'btn-primary' : 'btn-outline-primary' }}"
                         title="{{ $hasRincianBergambar ? 'Edit Rincian (sudah ada gambar)' : 'Atur Rincian' }}">
                        <i class="bi bi-diagram-3"></i>
                      </a>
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
