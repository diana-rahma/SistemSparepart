<div class="d-flex align-items-center gap-2 text-nowrap small text-secondary">
  <span>Tampilkan</span>
  <select name="per_page" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()" aria-label="Jumlah data per halaman">
    @foreach([10, 25, 50, 100] as $option)
      <option value="{{ $option }}" @selected((int) request('per_page', 10) === $option)>{{ $option }}</option>
    @endforeach
  </select>
  <span>data</span>
</div>
