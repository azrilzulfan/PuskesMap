<div
    id="modal-faskes-detail"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-name"
    class="fixed inset-0 z-50 hidden flex items-end justify-center bg-[#111C24]/45 p-2.5 pb-[max(0.625rem,env(safe-area-inset-bottom))] backdrop-blur-[3px] sm:items-center sm:p-5"
>
    <div class="flex max-h-[90dvh] w-full max-w-[680px] flex-col overflow-hidden rounded-[28px] bg-[#eef3f2] p-3.5 shadow-[0_24px_60px_rgba(11,92,92,0.24)] sm:max-h-[92dvh] sm:p-5">
        {{-- Header Bento: Foto, Nama Puskesmas & Status Utama --}}
        <div class="shrink-0 rounded-[22px] bg-white p-4 shadow-[0_8px_24px_rgba(0,121,121,0.06)] sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 flex-1 flex-col gap-3.5 sm:flex-row sm:items-center">
                    <div id="modal-image-wrap" class="hidden h-36 w-full shrink-0 overflow-hidden rounded-2xl bg-surface-mint sm:h-24 sm:w-32">
                        <img id="modal-image" src="" alt="" class="h-full w-full object-cover">
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="modal-district" class="inline-flex items-center rounded-full bg-surface-mint px-2.5 py-0.5 text-[11px] font-bold text-primary-dark">
                                Kota Bogor
                            </span>
                            <span id="modal-code" class="font-mono text-[11px] font-semibold text-muted tabular-nums"></span>
                        </div>
                        <h2 id="modal-name" class="mt-1.5 text-lg font-extrabold leading-snug tracking-tight text-ink sm:text-xl"></h2>
                        <div id="modal-tags" class="mt-2 flex flex-wrap items-center gap-1.5 text-xs"></div>
                    </div>
                </div>

                <button
                    type="button"
                    id="btn-close-modal"
                    aria-label="Tutup dialog detail Puskesmas"
                    class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-full bg-[#f4f7f6] text-ink transition-colors duration-150 motion-reduce:transition-none hover:bg-surface-mint hover:text-primary-dark cursor-pointer focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2"
                >
                    <x-lucide-x class="size-5" aria-hidden="true" />
                </button>
            </div>
        </div>

        {{-- Isi Bento yang Bisa Digulir --}}
        <div class="mt-3.5 flex-1 space-y-3.5 overflow-y-auto overscroll-y-contain pr-0.5">
            {{-- Baris 1: 3 Kartu Bento Ringkas untuk Pengunjung Umum --}}
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                {{-- Kartu Jam Layanan --}}
                <article class="flex items-center gap-3 rounded-[22px] bg-white p-4 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-surface-mint text-primary-dark" aria-hidden="true">
                        <x-lucide-clock class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-muted">Jam Layanan</p>
                        <p id="modal-hours" class="mt-0.5 text-sm font-extrabold leading-snug text-ink"></p>
                    </div>
                </article>

                {{-- Kartu Suasana / Keramaian --}}
                <article class="flex items-center gap-3 rounded-[22px] bg-white p-4 shadow-[0_8px_24px_rgba(0,121,121,0.05)]">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-card-peach/65 text-accent-strong" aria-hidden="true">
                        <x-lucide-users class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-muted">Suasana Antrean</p>
                        <p id="modal-crowd" class="mt-0.5 text-sm font-extrabold text-ink">-</p>
                    </div>
                </article>

                {{-- Kartu Jarak (Gradien Teal Khas Bento PuskesMap) --}}
                <article class="flex items-center justify-between gap-2 rounded-[22px] bg-gradient-to-br from-[#138282] via-primary to-primary-dark p-4 text-white shadow-[0_14px_30px_rgba(0,121,121,0.22)]">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-white/80">Jarak dari Titik Anda</p>
                        <p id="modal-distance" class="mt-0.5 text-xl font-extrabold tracking-tight text-white tabular-nums">-</p>
                    </div>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white/15 text-white" aria-hidden="true">
                        <x-lucide-map-pin class="size-5" />
                    </span>
                </article>
            </div>

            {{-- Baris 2: Bento Asimetris (Lokasi & Kontak + Layanan Dokter/Kesehatan Tersedia) --}}
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-12">
                {{-- Kartu Kiri (5 kolom): Lokasi & Kontak --}}
                <section class="sm:col-span-5 flex flex-col justify-between gap-3 rounded-[22px] bg-white p-4 shadow-[0_8px_24px_rgba(0,121,121,0.05)] sm:p-5">
                    <div class="space-y-3">
                        <h3 class="border-b border-primary/10 pb-2 text-sm font-extrabold text-ink">Lokasi &amp; Kontak</h3>

                        <div>
                            <p class="text-[11px] font-bold text-muted">Alamat</p>
                            <p id="modal-address" class="mt-0.5 text-xs font-medium leading-relaxed text-ink"></p>
                        </div>

                        <div>
                            <p class="text-[11px] font-bold text-muted">Telepon / Kontak</p>
                            <a id="modal-phone" href="#" class="mt-0.5 inline-flex min-h-11 items-center gap-1.5 py-2 -my-1.5 text-xs font-extrabold text-primary-dark hover:underline tabular-nums focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2 rounded-lg"></a>
                        </div>
                    </div>

                    <div id="modal-igd-note" class="rounded-2xl bg-[#f7fbfa] px-3.5 py-2.5 text-[11px] font-semibold text-primary-dark"></div>
                </section>

                {{-- Kartu Kanan (7 kolom): Layanan Kesehatan yang Tersedia --}}
                <section class="sm:col-span-7 space-y-3 rounded-[22px] bg-white p-4 shadow-[0_8px_24px_rgba(0,121,121,0.05)] sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-primary/10 pb-2">
                        <h3 class="text-sm font-extrabold text-ink">Layanan Kesehatan Tersedia</h3>
                        <span id="modal-nakes-badge" class="rounded-full bg-surface-mint px-2.5 py-0.5 text-[11px] font-bold text-primary-dark"></span>
                    </div>

                    <p class="text-[11px] leading-relaxed text-muted">
                        Daftar layanan tenaga medis dan kesehatan yang aktif melayani di Puskesmas ini:
                    </p>

                    <div id="modal-nakes-grid" class="flex flex-wrap gap-2"></div>
                </section>
            </div>
        </div>

        {{-- Footer Bento Aksi Utama --}}
        <div class="mt-3.5 flex shrink-0 flex-col gap-2 rounded-[22px] bg-white p-3.5 shadow-[0_8px_24px_rgba(0,121,121,0.06)] sm:flex-row sm:items-center sm:justify-between">
            <a
                id="modal-full-profile-link"
                href="#"
                class="inline-flex min-h-11 items-center justify-center rounded-full bg-surface-mint px-5 py-2 text-xs font-extrabold text-primary-dark transition-colors duration-150 motion-reduce:transition-none hover:bg-card-mint focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2"
            >
                Lihat Profil Lengkap
            </a>

            <div class="grid grid-cols-2 gap-2 sm:flex">
                <a
                    id="modal-official-link"
                    href="https://dinkes.kotabogor.go.id"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full border border-[#7B8A97]/50 bg-white px-4 py-2 text-xs font-bold text-ink transition-colors duration-150 motion-reduce:transition-none hover:bg-[#f4f7f6] focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2"
                >
                    <span>Portal Dinkes</span>
                    <x-lucide-external-link class="size-3.5 shrink-0" aria-hidden="true" />
                </a>
                <a
                    id="modal-route-link"
                    href="#"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full bg-gradient-to-r from-primary to-primary-dark px-5 py-2 text-xs font-extrabold text-white shadow-[0_8px_20px_rgba(0,121,121,0.22)] transition-opacity duration-150 motion-reduce:transition-none hover:opacity-95 focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2"
                >
                    <span>Petunjuk Rute</span>
                    <x-lucide-navigation class="size-3.5 shrink-0" aria-hidden="true" />
                </a>
            </div>
        </div>
    </div>
</div>
