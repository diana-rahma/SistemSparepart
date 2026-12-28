@extends('layouts.app')

@section('content')
<!--begin::App Content Header-->
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6">
        <h3 class="mb-0"><i class="bi bi-plus-circle text-primary me-2"></i>Tambah Parts Baru</h3>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
          <li class="breadcrumb-item"><a href="{{ route('admin.parts.index') }}">Parts</a></li>
          <li class="breadcrumb-item active" aria-current="page">Tambah</li>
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
        <div class="card card-primary card-outline mb-4 shadow-sm">
          <div class="card-header">
            <h3 class="card-title fw-bold m-0">Form Tambah Parts</h3>
          </div>
          
          <form action="{{ route('admin.parts.store') }}" method="POST">
            @csrf
            <div class="card-body">
              <div class="mb-3">
                <label for="nama_parts" class="form-label font-weight-bold">Nama Parts <span class="text-danger">*</span></label>
                <input 
                  type="text" 
                  name="nama_parts" 
                  id="nama_parts" 
                  class="form-control @error('nama_parts') is-invalid @enderror" 
                  placeholder="Contoh: Mesin, Kelistrikan, MPV" 
                  required
                >
                @error('nama')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="mb-3">
                <label for="jenis" class="form-label">Jenis <span class="text-danger">*</span></label>
                <select
                  name="jenis"
                  id="jenis"
                  class="form-select @error('jenis') is-invalid @enderror"
                  required
                >
                  <option value="" @selected(old('jenis') === null || old('jenis') === '')>-- Pilih jenis --</option>
                  <option value="komponen" @selected(old('jenis') === 'komponen')>Komponen</option>
                  <option value="sub_komponen" @selected(old('jenis') === 'sub_komponen')>Sub komponen</option>
                  <option value="part" @selected(old('jenis') === 'part')>Part</option>
                </select>
                <small class="form-text text-muted">
                  Komponen: muncul di sparepart unit. Sub komponen: isi rincian komponen. Part: isi rincian sub komponen, tidak punya rincian.
                </small>
                @error('jenis')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="mb-3">
                <label for="kode_parts" class="form-label">Kode Parts</label>
                <input 
                  type="text" 
                  name="kode_parts" 
                  id="kode_parts" 
                  class="form-control @error('kode_parts') is-invalid @enderror" 
                >
                @error('kode')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <!-- <div class="mb-3">
                <label for="deskripsi" class="form-label">Deskripsi </label>
                <textarea 
                  name="deskripsi" 
                  id="deskripsi" 
                  rows="4" 
                  class="form-control @error('deskripsi') is-invalid @enderror" 
                  placeholder="Penjelasan singkat mengenai parts ini..."
                ></textarea>
                @error('deskripsi')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div> -->
            </div>

            <div class="card-footer d-flex justify-content-between">
              <a href="{{ route('admin.parts.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
              </a>
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Parts
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
