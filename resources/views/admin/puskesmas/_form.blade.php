@php
    $editing = isset($puskesmas);
    $submitLabel = $submitLabel ?? 'Simpan Perubahan';
    $submitAccent = $submitAccent ?? false;
@endphp

@if ($errors->any())
    <div role="alert" class="mb-5 rounded-[20px] border-l-4 border-[#B42318] bg-white px-5 py-4 text-xs text-[#B42318] shadow-[0_6px_20px_rgba(0,121,121,0.06)]">
        <p class="font-extrabold">Periksa kembali isian berikut sebelum menyimpan:</p>
        <ul class="mt-1 list-disc space-y-0.5 pl-4 font-medium">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
    {{-- Kolom Kiri (7 kolom): Identitas & Lokasi Peta --}}
    <section class="lg:col-span-7 space-y-5 rounded-[24px] bg-white p-6 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
        <h2 class="border-b border-primary/10 pb-3 text-base font-extrabold text-ink">Identitas &amp; Lokasi Peta</h2>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="kode_puskesmas" class="block text-xs font-bold text-ink">Kode Puskesmas</label>
                <input id="kode_puskesmas" name="kode_puskesmas" type="text" required
                       value="{{ old('kode_puskesmas', $puskesmas->kode_puskesmas ?? '') }}"
                       @error('kode_puskesmas') aria-invalid="true" aria-describedby="error-kode_puskesmas" @enderror
                       class="mt-1.5 min-h-11 w-full rounded-xl border {{ $errors->has('kode_puskesmas') ? 'border-[#B42318]' : 'border-[#7B8A97]' }} bg-input px-3.5 py-2.5 text-sm text-ink transition focus:bg-white focus:border-primary">
                @error('kode_puskesmas')
                    <p id="error-kode_puskesmas" class="mt-1.5 text-xs font-semibold text-[#B42318]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="kecamatan_id" class="block text-xs font-bold text-ink">Kecamatan</label>
                <div class="relative mt-1.5">
                    <select id="kecamatan_id" name="kecamatan_id" required
                            @error('kecamatan_id') aria-invalid="true" aria-describedby="error-kecamatan_id" @enderror
                            class="min-h-11 w-full appearance-none rounded-xl border {{ $errors->has('kecamatan_id') ? 'border-[#B42318]' : 'border-[#7B8A97]' }} bg-input py-2.5 pl-3.5 pr-10 text-sm text-ink transition focus:bg-white focus:border-primary cursor-pointer">
                        <option value="">Pilih Kecamatan...</option>
                        @foreach ($districts as $district)
                            <option value="{{ $district->id }}" @selected((int) old('kecamatan_id', $puskesmas->kecamatan_id ?? 0) === $district->id)>
                                {{ $district->nama_kecamatan }}
                            </option>
                        @endforeach
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-muted" aria-hidden="true">
                        <x-lucide-chevron-down class="size-4" />
                    </span>
                </div>
                @error('kecamatan_id')
                    <p id="error-kecamatan_id" class="mt-1.5 text-xs font-semibold text-[#B42318]">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="nama_puskesmas" class="block text-xs font-bold text-ink">Nama Puskesmas</label>
                <input id="nama_puskesmas" name="nama_puskesmas" type="text" required
                       value="{{ old('nama_puskesmas', $puskesmas->nama_puskesmas ?? '') }}"
                       @error('nama_puskesmas') aria-invalid="true" aria-describedby="error-nama_puskesmas" @enderror
                       class="mt-1.5 min-h-11 w-full rounded-xl border {{ $errors->has('nama_puskesmas') ? 'border-[#B42318]' : 'border-[#7B8A97]' }} bg-input px-3.5 py-2.5 text-sm text-ink transition focus:bg-white focus:border-primary">
                @error('nama_puskesmas')
                    <p id="error-nama_puskesmas" class="mt-1.5 text-xs font-semibold text-[#B42318]">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="alamat" class="block text-xs font-bold text-ink">Alamat Lengkap</label>
                <textarea id="alamat" name="alamat" rows="2" required
                          @error('alamat') aria-invalid="true" aria-describedby="error-alamat" @enderror
                          class="mt-1.5 w-full rounded-xl border {{ $errors->has('alamat') ? 'border-[#B42318]' : 'border-[#7B8A97]' }} bg-input px-3.5 py-2.5 text-sm text-ink transition focus:bg-white focus:border-primary">{{ old('alamat', $puskesmas->alamat ?? '') }}</textarea>
                @error('alamat')
                    <p id="error-alamat" class="mt-1.5 text-xs font-semibold text-[#B42318]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="y_lat" class="block text-xs font-bold text-ink">Garis Lintang (Latitude)</label>
                <input id="y_lat" name="y_lat" type="number" step="0.000001" required
                       value="{{ old('y_lat', $puskesmas->y_lat ?? '-6.595000') }}"
                       @error('y_lat') aria-invalid="true" aria-describedby="error-y_lat" @enderror
                       class="mt-1.5 min-h-11 w-full rounded-xl border {{ $errors->has('y_lat') ? 'border-[#B42318]' : 'border-[#7B8A97]' }} bg-input px-3.5 py-2.5 text-sm text-ink tabular-nums transition focus:bg-white focus:border-primary">
                @error('y_lat')
                    <p id="error-y_lat" class="mt-1.5 text-xs font-semibold text-[#B42318]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="x_long" class="block text-xs font-bold text-ink">Garis Bujur (Longitude)</label>
                <input id="x_long" name="x_long" type="number" step="0.000001" required
                       value="{{ old('x_long', $puskesmas->x_long ?? '106.795000') }}"
                       @error('x_long') aria-invalid="true" aria-describedby="error-x_long" @enderror
                       class="mt-1.5 min-h-11 w-full rounded-xl border {{ $errors->has('x_long') ? 'border-[#B42318]' : 'border-[#7B8A97]' }} bg-input px-3.5 py-2.5 text-sm text-ink tabular-nums transition focus:bg-white focus:border-primary">
                @error('x_long')
                    <p id="error-x_long" class="mt-1.5 text-xs font-semibold text-[#B42318]">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs font-bold text-ink">Pemilih Koordinat Peta Kota Bogor (klik atau geser pin pada peta)</p>
                <button type="button" id="btn-center-coord-map"
                        class="min-h-11 rounded-xl bg-surface-mint px-3.5 py-1.5 text-xs font-bold text-primary-dark transition hover:bg-card-mint cursor-pointer">
                    Pusatkan Bogor
                </button>
            </div>
            <div id="admin-coord-map-wrap" class="relative h-80 w-full overflow-hidden rounded-2xl border border-primary/15 bg-[#f4f7f6]">
                <div id="admin-coord-map" class="isolate z-0 h-full w-full"></div>
            </div>
            <p id="coord-boundary-status" aria-live="polite" class="mt-2 text-xs text-muted"></p>
        </div>
    </section>

    {{-- Kolom Kanan (5 kolom): Layanan, Wilayah Binaan & Simpan --}}
    <aside class="lg:col-span-5 flex flex-col justify-between gap-5 rounded-[24px] bg-white p-6 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
        <div class="space-y-4">
            <h2 class="border-b border-primary/10 pb-3 text-base font-extrabold text-ink">Layanan &amp; Wilayah Binaan</h2>

            @php
                $selectedCategory = (string) old('kategori_layanan', isset($puskesmas) ? $puskesmas->kategori_layanan->value : \App\Enums\ServiceCategory::NonRawatInap->value);
            @endphp

            <div>
                <label for="kategori_layanan" class="block text-xs font-bold text-ink">Kategori Layanan</label>
                <div class="relative mt-1.5">
                    <select id="kategori_layanan" name="kategori_layanan" required
                            @error('kategori_layanan') aria-invalid="true" aria-describedby="error-kategori_layanan" @enderror
                            class="min-h-11 w-full appearance-none rounded-xl border {{ $errors->has('kategori_layanan') ? 'border-[#B42318]' : 'border-[#7B8A97]' }} bg-input py-2.5 pl-3.5 pr-10 text-sm text-ink transition focus:bg-white focus:border-primary cursor-pointer">
                        @foreach ($categories as $category)
                            @continue($category === \App\Enums\ServiceCategory::RawatInap && $selectedCategory !== \App\Enums\ServiceCategory::RawatInap->value)
                            <option value="{{ $category->value }}" @selected($selectedCategory === $category->value)>{{ $category->value }}</option>
                        @endforeach
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-muted" aria-hidden="true">
                        <x-lucide-chevron-down class="size-4" />
                    </span>
                </div>
                @error('kategori_layanan')
                    <p id="error-kategori_layanan" class="mt-1.5 text-xs font-semibold text-[#B42318]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="website_url" class="block text-xs font-bold text-ink">Website Resmi</label>
                <input id="website_url" name="website_url" type="url"
                       value="{{ old('website_url', $puskesmas->website_url ?? '') }}"
                       @error('website_url') aria-invalid="true" aria-describedby="error-website_url" @enderror
                       class="mt-1.5 min-h-11 w-full rounded-xl border {{ $errors->has('website_url') ? 'border-[#B42318]' : 'border-[#7B8A97]' }} bg-input px-3.5 py-2.5 text-sm text-ink transition focus:bg-white focus:border-primary">
                @error('website_url')
                    <p id="error-website_url" class="mt-1.5 text-xs font-semibold text-[#B42318]">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="jumlah_posyandu" class="block text-xs font-bold text-ink">Posyandu Binaan</label>
                    <input id="jumlah_posyandu" name="jumlah_posyandu" type="number" min="0" required
                           value="{{ old('jumlah_posyandu', $puskesmas->jumlah_posyandu ?? 0) }}"
                           @error('jumlah_posyandu') aria-invalid="true" aria-describedby="error-jumlah_posyandu" @enderror
                           class="mt-1.5 min-h-11 w-full rounded-xl border {{ $errors->has('jumlah_posyandu') ? 'border-[#B42318]' : 'border-[#7B8A97]' }} bg-input px-3.5 py-2.5 text-sm text-ink tabular-nums transition focus:bg-white focus:border-primary">
                    @error('jumlah_posyandu')
                        <p id="error-jumlah_posyandu" class="mt-1.5 text-xs font-semibold text-[#B42318]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="jumlah_sekolah" class="block text-xs font-bold text-ink">Sekolah Binaan</label>
                    <input id="jumlah_sekolah" name="jumlah_sekolah" type="number" min="0" required
                           value="{{ old('jumlah_sekolah', $puskesmas->jumlah_sekolah ?? 0) }}"
                           @error('jumlah_sekolah') aria-invalid="true" aria-describedby="error-jumlah_sekolah" @enderror
                           class="mt-1.5 min-h-11 w-full rounded-xl border {{ $errors->has('jumlah_sekolah') ? 'border-[#B42318]' : 'border-[#7B8A97]' }} bg-input px-3.5 py-2.5 text-sm text-ink tabular-nums transition focus:bg-white focus:border-primary">
                    @error('jumlah_sekolah')
                        <p id="error-jumlah_sekolah" class="mt-1.5 text-xs font-semibold text-[#B42318]">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if (! $editing)
                <div class="space-y-2 rounded-2xl bg-[#f7fbfa] p-4">
                    <label class="flex min-h-11 items-center gap-2.5 text-xs font-bold text-ink cursor-pointer">
                        <input type="checkbox" name="status_igd_24jam" value="1" class="size-4 accent-primary" @checked(old('status_igd_24jam'))>
                        <span>Memiliki IGD 24 Jam</span>
                    </label>
                    @error('status_igd_24jam')
                        <p id="error-status_igd_24jam" class="text-xs font-semibold text-[#B42318]">{{ $message }}</p>
                    @enderror
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-primary/10 pt-5">
            <a href="{{ route('admin.puskesmas.index') }}"
               class="inline-flex min-h-11 items-center rounded-xl bg-surface-mint px-5 py-2.5 text-xs font-bold text-primary-dark transition hover:bg-card-mint">
                Batal
            </a>
            <button type="submit"
                    class="inline-flex min-h-11 flex-1 sm:flex-initial items-center justify-center rounded-xl {{ $submitAccent ? 'bg-accent hover:bg-accent-strong' : 'bg-gradient-to-r from-primary to-primary-dark hover:opacity-95' }} px-6 py-2.5 text-xs font-extrabold text-white shadow-xs transition cursor-pointer">
                {{ $submitLabel }}
            </button>
        </div>
    </aside>
</div>

@php
    $boundariesPayload = $districtBoundaries ?? ['type' => 'FeatureCollection', 'features' => []];
@endphp
<script id="admin-coord-boundaries" type="application/json">@json($boundariesPayload)</script>
