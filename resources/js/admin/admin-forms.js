/**
 * Pratinjau interaktif untuk form Tenaga Medis & Kunjungan Pasien Admin.
 */
export function initAdminForms() {
    const nakesSummary = document.getElementById('live-nakes-summary');
    const nakesInputs = Array.from(document.querySelectorAll('[data-nakes-field]'));

    if (nakesSummary && nakesInputs.length > 0) {
        const updateNakesPreview = () => {
            let filled = 0;
            let total = 0;

            nakesInputs.forEach((input) => {
                const val = Number.parseInt(input.value || '0', 10) || 0;
                if (val > 0) {
                    filled += 1;
                }
                total += val;
            });

            const pct = ((filled / 9) * 100).toFixed(2);
            const category = filled >= 9 ? 'Lengkap' : 'Kurang Lengkap';
            nakesSummary.textContent = `${filled}/9 profesi terisi (${pct}% · Total ${total} Nakes · ${category})`;
            nakesSummary.className = `text-xs font-semibold tabular-nums ${
                filled >= 9 ? 'text-[var(--success)]' : 'text-[var(--warm)]'
            }`;
        };

        nakesInputs.forEach((input) => input.addEventListener('input', updateNakesPreview));
        updateNakesPreview();
    }

    const densityPreview = document.getElementById('live-density-preview');
    const patientsInput = document.getElementById('total_pasien_bulanan');
    const capacityInput = document.getElementById('kapasitas_maksimal_bulanan');

    if (densityPreview && patientsInput && capacityInput) {
        const updateDensityPreview = () => {
            const patients = Math.max(0, Number.parseInt(patientsInput.value || '0', 10) || 0);
            const capacity = Math.max(1, Number.parseInt(capacityInput.value || '850', 10) || 850);
            const pct = (patients / capacity) * 100;

            let label = 'Rendah';
            let colorClass = 'text-[var(--success)]';
            if (pct > 85) {
                label = 'Padat';
                colorClass = 'text-[var(--error)]';
            } else if (pct >= 60) {
                label = 'Sedang';
                colorClass = 'text-[var(--warm)]';
            }

            densityPreview.textContent = `Estimasi kepadatan: ${pct.toFixed(1)}% (${label})`;
            densityPreview.className = `text-xs font-semibold tabular-nums ${colorClass}`;
        };

        patientsInput.addEventListener('input', updateDensityPreview);
        capacityInput.addEventListener('input', updateDensityPreview);
        updateDensityPreview();
    }
}
