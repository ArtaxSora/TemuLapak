(() => {
    const form = document.querySelector('[data-booking-form]');
    if (!form) return;
    const start = form.elements.tanggal_mulai;
    const end = form.elements.tanggal_selesai;
    const duration = form.querySelector('[data-duration]');
    const durationBox = duration.closest('.booking-duration') || duration.parentElement;
    const snapActions = form.querySelector('[data-snap-actions]');
    const lines = form.querySelector('[data-cost-lines]');
    const initialLines = lines.innerHTML;
    const total = form.querySelector('[data-estimate-total]');
    const button = form.querySelector('[data-booking-submit]');
    const retry = form.querySelector('[data-estimate-retry]');
    const note = form.querySelector('[data-estimate-note]');
    const originalNote = note.textContent;
    const currency = value => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value);
    const formatDate = iso => {
        const [y, m, d] = String(iso || '').split('-');
        return d && m && y ? `${d}/${m}/${y}` : iso;
    };
    let pending;
    let revision = 0;

    function setSnaps(items) {
        if (!snapActions) return;
        snapActions.replaceChildren();
        if (!items.length) {
            snapActions.hidden = true;
            return;
        }
        items.forEach(item => {
            const snapBtn = document.createElement('button');
            snapBtn.type = 'button';
            snapBtn.className = item.primary ? 'booking-snap-btn is-primary' : 'booking-snap-btn';
            snapBtn.textContent = item.label;
            snapBtn.addEventListener('click', () => {
                end.value = item.iso;
                end.dispatchEvent(new Event('change', { bubbles: true }));
            });
            snapActions.append(snapBtn);
        });
        snapActions.hidden = false;
    }

    async function refresh() {
        const current = ++revision;
        pending?.abort();
        button.disabled = true;
        retry.hidden = true;
        lines.innerHTML = initialLines;
        total.textContent = '—';
        note.textContent = originalNote;
        durationBox.classList.remove('is-invalid', 'is-rounded');
        durationBox.removeAttribute('aria-busy');
        setSnaps([]);
        end.setCustomValidity('');
        end.min = start.value || start.min;
        if (!start.value || !end.value) {
            duration.textContent = 'Pilih tanggal mulai dan selesai untuk menghitung durasi sewa.';
            return;
        }
        if (start.value < start.min || end.value < start.value) {
            duration.textContent = start.value < start.min ? 'Tanggal mulai tidak boleh sebelum hari ini.' : 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
            durationBox.classList.add('is-invalid');
            return;
        }
        pending = new AbortController();
        duration.textContent = 'Menghitung durasi dan biaya sewa…';
        durationBox.setAttribute('aria-busy', 'true');
        try {
            const params = new URLSearchParams({ tanggal_mulai: start.value, tanggal_selesai: end.value });
            const response = await fetch(form.dataset.estimateUrl + '?' + params, { signal: pending.signal, headers: { Accept: 'application/json' } });
            const estimate = await response.json();
            if (current !== revision) return;
            if (!response.ok) throw new Error(Object.values(estimate.errors || {}).flat()[0] || estimate.message || 'Perhitungan belum berhasil. Coba lagi.');
            lines.replaceChildren();
            estimate.lines.forEach(line => {
                const row = document.createElement('div');
                const label = document.createElement('dt');
                const calculation = document.createElement('small');
                const amount = document.createElement('dd');
                label.textContent = line.label;
                calculation.textContent = line.calculation || estimate.units + ' ' + estimate.unit + ' × ' + currency(line.rate);
                amount.textContent = line.total === null ? 'Sesuai pemakaian' : currency(line.total);
                label.append(calculation);
                row.append(label, amount);
                lines.append(row);
            });
            total.textContent = currency(estimate.total);
            note.textContent = 'Setiap biaya mengikuti periode masing-masing. Sisa periode dibulatkan ke atas. ' + (estimate.unknown_usage ? 'Total belum termasuk pemakaian yang belum diperkirakan. ' : '') + 'Tagihan pemakaian mengikuti penggunaan sebenarnya. Tidak ada pembayaran di langkah ini.';
            const charged = estimate.units + ' ' + estimate.unit;
            if (!estimate.eligible) {
                const message = 'Durasi belum memenuhi minimal ' + estimate.minimum + '. Pilih tanggal selesai paling cepat ' + formatDate(estimate.minimum_end) + '.';
                duration.textContent = message;
                durationBox.classList.add('is-invalid');
                end.setCustomValidity(message);
                if (estimate.minimum_end) {
                    setSnaps([{ label: 'Pas-kan ke minimal (' + formatDate(estimate.minimum_end) + ')', iso: estimate.minimum_end, primary: true }]);
                }
            } else if (estimate.rounded) {
                duration.textContent = estimate.extra_days > 0 && estimate.snap_prev
                    ? 'Durasi sewa: ' + estimate.days + ' hari (lebih ' + estimate.extra_days + ' hari dari ' + estimate.snap_prev.units + ' ' + estimate.unit + ') · dihitung ' + charged + ' (pembulatan ke atas).'
                    : 'Durasi sewa: ' + estimate.days + ' hari · dihitung ' + charged + ' (pembulatan ke atas).';
                durationBox.classList.add('is-rounded');
                const snaps = [];
                if (estimate.snap_prev) {
                    snaps.push({
                        label: 'Pas-kan ke ' + estimate.snap_prev.units + ' ' + estimate.unit + ' (' + formatDate(estimate.snap_prev.end) + ')',
                        iso: estimate.snap_prev.end,
                        primary: true,
                    });
                }
                if (estimate.snap_full) {
                    snaps.push({
                        label: 'Maksimalkan ' + estimate.snap_full.units + ' ' + estimate.unit + ' (' + formatDate(estimate.snap_full.end) + ')',
                        iso: estimate.snap_full.end,
                        primary: !estimate.snap_prev,
                    });
                }
                setSnaps(snaps);
            } else {
                duration.textContent = 'Durasi sewa: ' + charged + (estimate.minimum_end ? ' (sesuai durasi minimal ' + estimate.minimum + ').' : '.');
            }
            button.disabled = !estimate.eligible;
        } catch (error) {
            if (error.name === 'AbortError' || current !== revision) return;
            duration.textContent = error instanceof TypeError || error instanceof SyntaxError ? 'Perhitungan belum berhasil. Periksa koneksi lalu coba lagi.' : error.message;
            durationBox.classList.add('is-invalid');
            retry.hidden = false;
        } finally {
            if (current === revision) durationBox.removeAttribute('aria-busy');
        }
    }
    start.addEventListener('input', refresh);
    end.addEventListener('input', refresh);
    start.addEventListener('change', refresh);
    end.addEventListener('change', refresh);
    retry.addEventListener('click', refresh);
    form.addEventListener('submit', event => {
        if (button.disabled) event.preventDefault();
        else { button.disabled = true; button.textContent = 'Mengirim pengajuan…'; }
    });
    window.addEventListener('pageshow', refresh);
})();
