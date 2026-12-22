@extends('layouts.app')

@section('content')
@php
  $selectedJenis = old('jenis', $part->jenis);
  $rincian = $part->rincian;
  $hasGambar = $rincian && filled($rincian->gambar);
  $isKomponen = $part->jenis === 'komponen';
  $isSelectedKomponen = $selectedJenis === 'komponen';
  $canProceedToMapping = ! $isKomponen && $hasGambar;
@endphp

<!--begin::App Content Header-->
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6">
        <h3 class="mb-0"><i class="bi bi-diagram-3 text-primary me-2"></i>Rincian Part: {{ $part->nama_parts }}</h3>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
          <li class="breadcrumb-item"><a href="{{ route('admin.parts.index') }}">Parts</a></li>
          <li class="breadcrumb-item active" aria-current="page">Rincian</li>
        </ol>
      </div>
    </div>
  </div>
</div>
<!--end::App Content Header-->

<!--begin::App Content-->
<div class="app-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-md-8 mx-auto">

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

        <div class="card card-primary card-outline mb-4 shadow-sm">
          <div class="card-header">
            <h3 class="card-title fw-bold m-0">Rincian Part: {{ $part->nama_parts }}</h3>
          </div>

          <form action="{{ route('admin.parts.rincian.update', $part->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card-body">
              <div class="mb-3">
                <label for="kode_parts" class="form-label fw-bold">Part Number / Kode Part</label>
                <input
                  type="text"
                  id="kode_parts"
                  class="form-control"
                  value="{{ $part->kode_parts }}"
                  readonly
                >
              </div>

              <div class="mb-3">
                <label for="jenis" class="form-label fw-bold">Jenis <span class="text-danger">*</span></label>
                <select
                  name="jenis"
                  id="jenis"
                  class="form-select @error('jenis') is-invalid @enderror"
                  required
                >
                  <option value="part" @selected($selectedJenis === 'part')>Part</option>
                  <option value="sub_part" @selected($selectedJenis === 'sub_part')>Sub part</option>
                  <option value="komponen" @selected($selectedJenis === 'komponen')>Komponen</option>
                </select>
                @if($dipakaiDiSparepartPart)
                  <small class="form-text text-warning-emphasis d-block mt-1">
                    <i class="bi bi-info-circle me-1"></i>Jenis tidak dapat diubah karena part ini sudah digunakan sebagai isi di mapping sparepart lain.
                  </small>
                @elseif($rincianPunyaMapping)
                  <small class="form-text text-warning-emphasis d-block mt-1">
                    <i class="bi bi-info-circle me-1"></i>Jenis tidak dapat diubah karena rincian part ini sudah memiliki mapping part di dalamnya.
                  </small>
                @endif
                @error('jenis')
                  <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
              </div>

              <div class="mb-3">
                <label for="gambar" class="form-label fw-bold">File Gambar / PDF Rincian</label>

                @if($hasGambar)
                  <div class="mb-2">
                    @if(strtolower(pathinfo($rincian->gambar, PATHINFO_EXTENSION)) === 'pdf')
                      <a href="{{ $rincian->gambar_url }}"
                         target="_blank"
                         class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-file-earmark-pdf me-1"></i>
                        Lihat Dokumen PDF Tersimpan
                      </a>
                    @else
                      <img src="{{ $rincian->gambar_url }}"
                           alt="Rincian {{ $part->nama_parts }}"
                           class="img-thumbnail rounded shadow-sm"
                           style="max-height: 220px;">
                    @endif
                  </div>
                @endif

                <input
                  type="file"
                  name="gambar"
                  id="gambar"
                  class="form-control @error('gambar') is-invalid @enderror"
                  accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                  @disabled($isSelectedKomponen)
                >

                <small id="gambarHelpText" class="form-text text-muted d-block mt-1">
                  Format yang didukung: jpg, jpeg, png, webp, atau pdf (maks. 10MB).
                </small>
                <small id="komponenGambarNotice" class="form-text text-secondary {{ $isSelectedKomponen ? 'd-block' : 'd-none' }}">
                  <i class="bi bi-lock me-1"></i>Jenis <strong>Komponen</strong> tidak memiliki rincian, sehingga unggah gambar dinonaktifkan.
                </small>

                @error('gambar')
                  <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
              </div>
            </div>

            <div class="card-footer d-flex justify-content-between">
              <a href="{{ route('admin.parts.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
              </a>
              <button type="submit" class="btn btn-primary fw-bold">
                <i class="bi bi-check-circle me-1"></i> Simpan
              </button>
            </div>
          </form>
        </div>

        <div class="card shadow-sm mb-4">
          <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
              @if($isKomponen)
                <p class="mb-0 text-muted small">
                  <i class="bi bi-info-circle me-1"></i>Part berjenis <strong>Komponen</strong> tidak memiliki rincian sehingga tidak dapat dilanjutkan ke mapping.
                </p>
              @elseif(! $hasGambar)
                <p class="mb-0 text-muted small">
                  <i class="bi bi-info-circle me-1"></i>Unggah dan simpan gambar rincian terlebih dahulu untuk melanjutkan ke halaman mapping.
                </p>
              @else
                <p class="mb-0 text-muted small">
                  <i class="bi bi-check-circle text-success me-1"></i>Gambar rincian siap dipetakan ke {{ $part->jenisIsiRincian() === 'komponen' ? 'komponen' : 'sub part' }}.
                </p>
              @endif
            </div>

            @if($canProceedToMapping)
              <a href="{{ route('admin.spareparts.mapping', $rincian->id) }}" class="btn btn-success">
                <i class="bi bi-crosshair me-1"></i> Lanjut ke Mapping
              </a>
            @else
              <button type="button" class="btn btn-success" disabled>
                <i class="bi bi-crosshair me-1"></i> Lanjut ke Mapping
              </button>
            @endif
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const jenisSelect = document.getElementById('jenis');
    const gambarInput = document.getElementById('gambar');
    const komponenNotice = document.getElementById('komponenGambarNotice');

    if (!jenisSelect || !gambarInput || !komponenNotice) {
      return;
    }

    function syncGambarInputState() {
      const isKomponen = jenisSelect.value === 'komponen';
      gambarInput.disabled = isKomponen;
      komponenNotice.classList.toggle('d-block', isKomponen);
      komponenNotice.classList.toggle('d-none', !isKomponen);
    }

    jenisSelect.addEventListener('change', syncGambarInputState);
    syncGambarInputState();
  });
</script>
@endsection
