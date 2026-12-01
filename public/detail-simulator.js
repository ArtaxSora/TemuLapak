(() => {
    const box = document.querySelector('[data-detail-simulator]');
    if (!box) return;

    const url = box.dataset.simulateUrl;
    const start = box.querySelector('[name="sim_mulai"]');
    const end = box.querySelector('[name="sim_selesai"]');
    const statusBox = box.querySelector('[data-sim-status]');
    const statusText = box.querySelector('[data-sim-text]');
    const snapsBox = box.querySelector('[data-sim-snaps]');
    const breakdown = box.querySelector('[data-sim-breakdown]');
    const linesEl = box.querySelector('[data-sim-lines]');
    const totalEl = box.querySelector('[data-sim-total]');
    const noteEl = box.querySelector('[data-sim-note]');
    const bookLink = document.querySelector('[data-book-link]');
    const baseBookHref = bookLink?.getAttribute('href') || '';

    const currency = (value) => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value);
    const formatDate = (iso) => {
        const [y, m, d] = String(iso || '').split('-');
        return d && m && y ? `${d}/${m}/${y}` : iso;
    };

    let pending = null;
    let revision = 0;

    function updateBookHref(eligible) {
        if (!bookLink || !baseBookHref) return;
        if (eligible && start.value && end.value) {
            const params = new URLSearchParams({
                tanggal_mulai: start.value,
                tanggal_selesai: end.value,
            });
            bookLink.setAttribute('href', `${baseBookHref}?${params.toString()}`);
        } else {
            bookLink.setAttribute('href', baseBookHref);
        }
    }

    function setSnaps(items) {
        snapsBox.replaceChildren();
        if (!items.length) {
            snapsBox.hidden = true;
            return;
        }
        items.forEach((item) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = item.primary ? 'detail-sim-snap is-primary' : 'detail-sim-snap';
            btn.textContent = item.label;
            btn.addEventListener('click', () => {
                end.value = item.iso;
                end.dispatchEvent(new Event('change', { bubbles: true }));
            });
            snapsBox.append(btn);
        });
        snapsBox.hidden = false;
    }

    async function refresh() {
        const current = ++revision;
        pending?.abort();
        statusBox.classList.remove('is-invalid', 'is-rounded');
        setSnaps([]);
        end.min = start.value || start.min;

        if (!start.value || !end.value) {
            breakdown.hidden = true;
            statusText.textContent = 'Pilih tanggal mulai dan selesai untuk melihat simulasi total biaya.';
            updateBookHref(false);
            return;
        }

        if (start.value < start.min || end.value < start.value) {
            breakdown.hidden = true;
            statusBox.classList.add('is-invalid');
            statusText.textContent = start.value < start.min
                ? 'Tanggal mulai tidak boleh sebelum hari ini.'
                : 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
            updateBookHref(false);
            return;
        }

        pending = new AbortController();
        statusText.textContent = 'Menghitung simulasi biaya sewa…';

        try {
            const params = new URLSearchParams({
                tanggal_mulai: start.value,
                tanggal_selesai: end.value,
            });
            const response = await fetch(`${url}?${params.toString()}`, {
                signal: pending.signal,
                headers: { Accept: 'application/json' },
            });
            const estimate = await response.json();
            if (current !== revision) return;
            if (!response.ok) {
                throw new Error(Object.values(estimate.errors || {}).flat()[0] || estimate.message || 'Simulasi belum berhasil.');
            }

            linesEl.replaceChildren();
            estimate.lines.forEach((line) => {
                const row = document.createElement('div');
                const label = document.createElement('dt');
                const calc = document.createElement('small');
                const amount = document.createElement('dd');
                label.textContent = line.label;
                calc.textContent = line.calculation || `${estimate.units} ${estimate.unit} × ${currency(line.rate)}`;
                amount.textContent = line.total === null ? 'Sesuai pemakaian' : currency(line.total);
                label.append(calc);
                row.append(label, amount);
                linesEl.append(row);
            });
            totalEl.textContent = currency(estimate.total);
            noteEl.textContent = estimate.unknown_usage
                ? 'Total belum termasuk biaya pemakaian yang belum diperkirakan. Sisa periode dibulatkan ke atas.'
                : 'Simulasi sudah mencakup harga sewa pokok dan biaya tambahan sesuai periode.';
            breakdown.hidden = false;

            const charged = `${estimate.units} ${estimate.unit}`;
            if (!estimate.eligible) {
                statusBox.classList.add('is-invalid');
                statusText.textContent = `Durasi belum memenuhi minimal ${estimate.minimum}. Paling cepat sampai ${formatDate(estimate.minimum_end)}.`;
                if (estimate.minimum_end) {
                    setSnaps([{ label: `Pas-kan ke minimal (${formatDate(estimate.minimum_end)})`, iso: estimate.minimum_end, primary: true }]);
                }
            } else if (estimate.rounded) {
                statusBox.classList.add('is-rounded');
                statusText.textContent = estimate.extra_days > 0 && estimate.snap_prev
                    ? `Durasi ${estimate.days} hari (lebih ${estimate.extra_days} hari dari ${estimate.snap_prev.units} ${estimate.unit}) · dihitung ${charged}.`
                    : `Durasi ${estimate.days} hari · dihitung ${charged} (pembulatan ke atas).`;
                const snaps = [];
                if (estimate.snap_prev) {
                    snaps.push({
                        label: `Pas-kan ${estimate.snap_prev.units} ${estimate.unit} (${formatDate(estimate.snap_prev.end)})`,
                        iso: estimate.snap_prev.end,
                        primary: true,
                    });
                }
                if (estimate.snap_full) {
                    snaps.push({
                        label: `Maksimalkan ${estimate.snap_full.units} ${estimate.unit} (${formatDate(estimate.snap_full.end)})`,
                        iso: estimate.snap_full.end,
                        primary: !estimate.snap_prev,
                    });
                }
                setSnaps(snaps);
            } else {
                statusText.textContent = `Durasi sewa: ${charged}${estimate.minimum_end ? ` (sesuai minimal ${estimate.minimum})` : ''}.`;
            }

            updateBookHref(Boolean(estimate.eligible));
        } catch (err) {
            if (err.name === 'AbortError' || current !== revision) return;
            breakdown.hidden = true;
            statusBox.classList.add('is-invalid');
            statusText.textContent = err instanceof TypeError || err instanceof SyntaxError
                ? 'Gagal menghitung simulasi. Periksa koneksi lalu coba lagi.'
                : err.message;
            updateBookHref(false);
        }
    }

    start.addEventListener('input', refresh);
    end.addEventListener('input', refresh);
    start.addEventListener('change', refresh);
    end.addEventListener('change', refresh);
})();
