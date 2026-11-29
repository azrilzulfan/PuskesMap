<div
    id="modal-faskes-detail"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-name"
    class="fixed inset-0 z-50 hidden flex items-center justify-center p-4"
>
    <div class="flex max-h-[90dvh] w-full max-w-[560px] flex-col overflow-hidden rounded-[20px] border border-[var(--border)] bg-[var(--base)] shadow-[var(--shadow)]">
        <div class="flex items-start justify-between gap-4 border-b border-[var(--border)] bg-[var(--surface)] p-5">
            <div class="min-w-0">
                <p id="modal-code" class="text-xs font-medium uppercase tracking-wide text-[var(--accent)] tabular-nums"></p>
                <h2 id="modal-name" class="mt-0.5 text-xl font-semibold leading-tight text-[var(--text)]"></h2>
            </div>
            <button
                type="button"
                id="btn-close-modal"
                aria-label="Tutup dialog detail Puskesmas"
                class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--base)] text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-tint)] hover:text-[var(--accent)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                <x-lucide-x class="size-5" aria-hidden="true" />
            </button>
        </div>

        <div class="flex-1 space-y-5 overflow-y-auto p-5 text-sm">
            <dl class="space-y-2 rounded-xl bg-[var(--surface)] p-4">
                <div class="flex flex-col gap-0.5 sm:flex-row sm:gap-2">
                    <dt class="shrink-0 font-medium text-[var(--text-muted)] sm:w-24">Alamat</dt>
                    <dd id="modal-address" class="font-medium text-[var(--text)]"></dd>
                </div>
                <div class="flex flex-col gap-0.5 sm:flex-row sm:gap-2">
                    <dt class="shrink-0 font-medium text-[var(--text-muted)] sm:w-24">Kontak</dt>
                    <dd id="modal-phone" class="font-medium text-[var(--text)] tabular-nums"></dd>
                </div>
                <div class="flex flex-col gap-0.5 sm:flex-row sm:gap-2">
                    <dt class="shrink-0 font-medium text-[var(--text-muted)] sm:w-24">Jadwal Poli</dt>
                    <dd id="modal-hours" class="font-medium text-[var(--text)]"></dd>
                </div>
            </dl>

            <div>
                <h3 class="mb-2 text-sm font-semibold text-[var(--text)]">Status &amp; Layanan</h3>
                <div id="modal-tags" class="flex flex-wrap items-center gap-x-2.5 gap-y-2 text-sm"></div>
            </div>

            <div class="space-y-3 rounded-xl border border-[var(--border)] bg-[var(--base)] p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-[var(--text)]">Kelengkapan 9 Profesi Nakes</h3>
                    <span id="modal-nakes-badge" class="rounded-full bg-[var(--accent-tint)] px-3 py-1 text-xs font-medium text-[var(--accent)] tabular-nums"></span>
                </div>
                <div id="modal-nakes-grid" class="grid grid-cols-2 gap-2 text-sm sm:grid-cols-3"></div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-[var(--surface)] p-3.5">
                    <span class="block text-xs text-[var(--text-muted)]">Posyandu Binaan</span>
                    <span id="modal-posyandu" class="mt-1 block text-lg font-semibold text-[var(--text)] tabular-nums"></span>
                </div>
                <div class="rounded-xl bg-[var(--surface)] p-3.5">
                    <span class="block text-xs text-[var(--text-muted)]">Sekolah UKS</span>
                    <span id="modal-school" class="mt-1 block text-lg font-semibold text-[var(--text)] tabular-nums"></span>
                </div>
            </div>
        </div>

        <div class="grid shrink-0 grid-cols-1 gap-2 border-t border-[var(--border)] bg-[var(--surface)] p-4 sm:flex sm:items-center sm:justify-between">
            <a
                id="modal-full-profile-link"
                href="#"
                class="inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-5 py-2 text-sm font-semibold text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--accent-tint)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
            >
                Profil &amp; Grafik
            </a>
            <div class="grid grid-cols-2 gap-2 sm:flex">
                <a
                    id="modal-official-link"
                    href="https://dinkes.kotabogor.go.id"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full border border-[var(--border-control)] bg-[var(--base)] px-5 py-2 text-sm font-semibold text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--accent-tint)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                >
                    <span>Portal Dinkes</span>
                    <x-lucide-external-link class="size-4 shrink-0" aria-hidden="true" />
                </a>
                <a
                    id="modal-route-link"
                    href="#"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full bg-[var(--accent)] px-5 py-2 text-sm font-semibold text-[var(--base)] shadow-[var(--shadow-soft)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--accent-hover)] focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2"
                >
                    <span>Rute</span>
                    <x-lucide-navigation class="size-4 shrink-0" aria-hidden="true" />
                </a>
            </div>
        </div>
    </div>
</div>
