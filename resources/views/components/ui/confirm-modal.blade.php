<div
    x-data="{
        open: false,
        submitting: false,
        title: 'Konfirmasi Tindakan',
        message: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
        confirmLabel: 'Lanjutkan',
        cancelLabel: 'Batal',
        variant: 'primary',
        targetForm: null,
        previousFocus: null,
        openDialog(detail = {}) {
            this.title = detail.title || 'Konfirmasi Tindakan';
            this.message = detail.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            this.confirmLabel = detail.confirmLabel || 'Lanjutkan';
            this.cancelLabel = detail.cancelLabel || 'Batal';
            this.variant = detail.variant === 'danger' ? 'danger' : 'primary';
            this.targetForm = detail.form || (detail.formId ? document.getElementById(detail.formId) : null);
            this.submitting = false;
            this.previousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
            this.open = true;
            this.$nextTick(() => this.$refs.cancelBtn?.focus());
        },
        closeDialog() {
            if (!this.open || this.submitting) {
                return;
            }
            this.open = false;
            const prev = this.previousFocus;
            this.previousFocus = null;
            this.targetForm = null;
            if (prev && typeof prev.focus === 'function') {
                this.$nextTick(() => prev.focus());
            }
        },
        confirmAction() {
            if (this.submitting) {
                return;
            }
            this.submitting = true;
            if (this.targetForm && typeof this.targetForm.submit === 'function') {
                this.targetForm.submit();
            } else {
                this.submitting = false;
                this.closeDialog();
            }
        }
    }"
    x-on:puskesmap-confirm.window="openDialog($event.detail)"
    x-on:keydown.escape.window="closeDialog()"
    x-on:click.self="closeDialog()"
    x-show="open"
    x-cloak
    role="dialog"
    aria-modal="true"
    aria-labelledby="puskesmap-confirm-title"
    aria-describedby="puskesmap-confirm-message"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
>
    <div
        x-show="open"
        x-transition.duration.150ms
        class="w-full max-w-[400px] rounded-[20px] border border-[var(--border)] bg-[var(--base)] p-6 shadow-[var(--shadow)]"
    >
        <div class="flex items-start justify-between gap-4">
            <h2 id="puskesmap-confirm-title" class="text-xl font-semibold text-[var(--text)] [text-wrap:balance]">
                <span x-text="title"></span>
            </h2>
            <button
                type="button"
                @click="closeDialog()"
                :disabled="submitting"
                aria-label="Tutup dialog konfirmasi"
                class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-full border border-[var(--border)] bg-[var(--base)] text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 disabled:bg-[var(--border)] disabled:text-[var(--text-muted)] disabled:cursor-not-allowed"
            >
                <x-lucide-x class="size-5" aria-hidden="true" />
            </button>
        </div>

        <p id="puskesmap-confirm-message" class="mt-3 text-sm leading-relaxed text-[var(--text-muted)] [text-wrap:pretty]" x-text="message"></p>

        <div class="mt-6 flex flex-wrap items-center justify-end gap-3">
            <button
                type="button"
                x-ref="cancelBtn"
                @click="closeDialog()"
                :disabled="submitting"
                class="inline-flex min-h-11 items-center justify-center rounded-full border border-[var(--border-control)] bg-[var(--base)] px-5 py-2.5 text-sm font-semibold text-[var(--text)] transition-colors duration-150 motion-reduce:transition-none hover:border-[var(--border-control-hover)] hover:bg-[var(--surface)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 disabled:bg-[var(--border)] disabled:text-[var(--text-muted)] disabled:cursor-not-allowed"
                x-text="cancelLabel"
            ></button>

            <button
                type="button"
                @click="confirmAction()"
                :disabled="submitting"
                :aria-busy="submitting.toString()"
                :class="variant === 'danger'
                    ? 'bg-[var(--error)] hover:bg-[var(--error-hover)]'
                    : 'bg-[var(--accent)] hover:bg-[var(--accent-hover)]'"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold text-[var(--base)] shadow-[var(--shadow-soft)] transition-colors duration-150 motion-reduce:transition-none cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--accent)] focus-visible:outline-offset-2 disabled:bg-[var(--border)] disabled:text-[var(--text-muted)] disabled:cursor-not-allowed"
            >
                <x-lucide-loader-2 x-show="submitting" x-cloak class="size-4 shrink-0 animate-spin motion-reduce:animate-none" aria-hidden="true" />
                <span x-text="submitting ? 'Memproses...' : confirmLabel"></span>
            </button>
        </div>
    </div>
</div>
