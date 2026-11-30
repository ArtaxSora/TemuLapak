(() => {
    const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const WEEKDAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    const instances = [];

    const pad = (n) => String(n).padStart(2, '0');

    function isoToDisplay(iso) {
        const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || '').trim());
        return m ? `${m[3]}/${m[2]}/${m[1]}` : '';
    }

    function displayToIso(text) {
        const m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(String(text || '').trim());
        if (!m) return null;
        const day = Number(m[1]);
        const month = Number(m[2]);
        const year = Number(m[3]);
        if (month < 1 || month > 12 || day < 1 || day > 31 || year < 1900 || year > 2100) return null;
        const dt = new Date(year, month - 1, day);
        if (dt.getFullYear() !== year || dt.getMonth() !== month - 1 || dt.getDate() !== day) return null;
        return `${year}-${pad(month)}-${pad(day)}`;
    }

    function todayIso() {
        const now = new Date();
        return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
    }

    function closeAll(except = null) {
        instances.forEach((inst) => {
            if (inst !== except) inst.close();
        });
    }

    function enhance(native) {
        if (native.dataset.tlDateReady) return;
        native.dataset.tlDateReady = '1';

        const wrapper = document.createElement('div');
        wrapper.className = 'tl-date';

        const control = document.createElement('div');
        control.className = 'tl-date-control';

        const textInput = document.createElement('input');
        textInput.type = 'text';
        textInput.inputMode = 'numeric';
        textInput.autocomplete = 'off';
        textInput.maxLength = 10;
        textInput.placeholder = 'dd/mm/yyyy';
        textInput.className = 'tl-date-input';
        textInput.disabled = native.disabled;
        textInput.required = native.required;
        if (native.getAttribute('aria-describedby')) {
            textInput.setAttribute('aria-describedby', native.getAttribute('aria-describedby'));
        }
        native.required = false;

        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'tl-date-toggle';
        toggleBtn.setAttribute('aria-label', 'Buka kalender');
        toggleBtn.setAttribute('aria-expanded', 'false');
        toggleBtn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2.5" stroke="currentColor" stroke-width="1.8"/><path d="M8 2v4M16 2v4M3 9.5h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>';

        const popover = document.createElement('div');
        popover.className = 'tl-date-popover';
        popover.setAttribute('role', 'dialog');
        popover.setAttribute('aria-label', 'Pilih tanggal');
        popover.hidden = true;

        native.parentNode.insertBefore(wrapper, native);
        control.append(textInput, toggleBtn);
        wrapper.append(native, control, popover);
        native.classList.add('tl-date-native');
        native.tabIndex = -1;
        native.setAttribute('aria-hidden', 'true');

        // Mirror setCustomValidity from booking-estimate.js onto visible input
        const origValidity = native.setCustomValidity.bind(native);
        native.setCustomValidity = (msg) => {
            origValidity(msg);
            textInput.setCustomValidity(msg);
        };

        let viewYear;
        let viewMonth;

        function resetViewDate() {
            const base = native.value || native.min || todayIso();
            const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(base);
            if (m) {
                viewYear = Number(m[1]);
                viewMonth = Number(m[2]) - 1;
            } else {
                const now = new Date();
                viewYear = now.getFullYear();
                viewMonth = now.getMonth();
            }
        }

        function setIso(iso, emit = true) {
            const changed = native.value !== iso;
            native.value = iso;
            textInput.value = isoToDisplay(iso);
            textInput.setCustomValidity('');
            if (emit && changed) {
                native.dispatchEvent(new Event('input', { bubbles: true }));
                native.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function renderCalendar() {
            const minIso = native.min || '';
            const maxIso = native.max || '';
            const selectedIso = native.value || '';
            const today = todayIso();

            popover.innerHTML = '';

            const head = document.createElement('div');
            head.className = 'tl-date-head';

            const prev = document.createElement('button');
            prev.type = 'button';
            prev.className = 'tl-date-nav';
            prev.setAttribute('aria-label', 'Bulan sebelumnya');
            prev.innerHTML = '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M10 3.5 5.5 8 10 12.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            prev.addEventListener('click', (e) => {
                e.stopPropagation();
                viewMonth -= 1;
                if (viewMonth < 0) {
                    viewMonth = 11;
                    viewYear -= 1;
                }
                renderCalendar();
            });

            const title = document.createElement('span');
            title.className = 'tl-date-title';
            title.textContent = `${MONTHS[viewMonth]} ${viewYear}`;

            const next = document.createElement('button');
            next.type = 'button';
            next.className = 'tl-date-nav';
            next.setAttribute('aria-label', 'Bulan berikutnya');
            next.innerHTML = '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3.5 10.5 8 6 12.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            next.addEventListener('click', (e) => {
                e.stopPropagation();
                viewMonth += 1;
                if (viewMonth > 11) {
                    viewMonth = 0;
                    viewYear += 1;
                }
                renderCalendar();
            });

            head.append(prev, title, next);

            const weekdays = document.createElement('div');
            weekdays.className = 'tl-date-weekdays';
            WEEKDAYS.forEach((d) => {
                const s = document.createElement('span');
                s.textContent = d;
                weekdays.append(s);
            });

            const grid = document.createElement('div');
            grid.className = 'tl-date-grid';

            const firstWeekday = new Date(viewYear, viewMonth, 1).getDay();
            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

            for (let i = 0; i < firstWeekday; i++) {
                const empty = document.createElement('span');
                empty.className = 'tl-date-empty';
                grid.append(empty);
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const iso = `${viewYear}-${pad(viewMonth + 1)}-${pad(day)}`;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'tl-date-day';
                btn.textContent = String(day);
                if (iso === today) btn.classList.add('is-today');
                if (iso === selectedIso) btn.classList.add('is-selected');
                if ((minIso && iso < minIso) || (maxIso && iso > maxIso)) {
                    btn.disabled = true;
                }
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    setIso(iso, true);
                    close();
                    textInput.focus();
                });
                grid.append(btn);
            }

            const foot = document.createElement('div');
            foot.className = 'tl-date-foot';

            const clearBtn = document.createElement('button');
            clearBtn.type = 'button';
            clearBtn.textContent = 'Hapus';
            clearBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                setIso('', true);
                close();
                textInput.focus();
            });

            const todayBtn = document.createElement('button');
            todayBtn.type = 'button';
            todayBtn.textContent = 'Hari ini';
            if ((minIso && today < minIso) || (maxIso && today > maxIso)) {
                todayBtn.disabled = true;
            }
            todayBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                setIso(today, true);
                close();
                textInput.focus();
            });

            foot.append(clearBtn, todayBtn);
            popover.append(head, weekdays, grid, foot);
        }

        function open() {
            if (native.disabled) return;
            closeAll(instance);
            resetViewDate();
            renderCalendar();
            const rect = control.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            const spaceRight = window.innerWidth - rect.left;
            wrapper.classList.toggle('is-up', spaceBelow < 340 && rect.top > spaceBelow);
            wrapper.classList.toggle('is-right', spaceRight < 320 && rect.right > 320);
            wrapper.classList.add('is-open');
            toggleBtn.setAttribute('aria-expanded', 'true');
            popover.hidden = false;
        }

        function close() {
            if (popover.hidden) return;
            wrapper.classList.remove('is-open', 'is-up', 'is-right');
            toggleBtn.setAttribute('aria-expanded', 'false');
            popover.hidden = true;
        }

        toggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (popover.hidden) open();
            else close();
        });

        textInput.addEventListener('click', (e) => {
            e.stopPropagation();
            if (popover.hidden) open();
        });

        textInput.addEventListener('input', () => {
            const digits = textInput.value.replace(/\D/g, '').slice(0, 8);
            let formatted = digits;
            if (digits.length > 4) {
                formatted = `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
            } else if (digits.length > 2) {
                formatted = `${digits.slice(0, 2)}/${digits.slice(2)}`;
            }
            textInput.value = formatted;

            if (formatted === '') {
                setIso('', true);
                return;
            }
            if (formatted.length === 10) {
                const iso = displayToIso(formatted);
                if (iso) {
                    setIso(iso, true);
                    if (!popover.hidden) {
                        resetViewDate();
                        renderCalendar();
                    }
                } else {
                    textInput.setCustomValidity('Gunakan format tanggal/bulan/tahun yang valid, contoh 30/11/2026.');
                }
            } else if (native.value !== '') {
                native.value = '';
                native.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });

        textInput.addEventListener('blur', () => {
            if (textInput.value.trim() !== '' && !displayToIso(textInput.value)) {
                textInput.setCustomValidity('Gunakan format tanggal/bulan/tahun yang valid, contoh 30/11/2026.');
            }
        });

        textInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !popover.hidden) {
                e.preventDefault();
                close();
            } else if (e.key === 'ArrowDown' && popover.hidden) {
                e.preventDefault();
                open();
            }
        });

        const wrappingLabel = native.closest('label');
        if (wrappingLabel) {
            wrappingLabel.addEventListener('click', (e) => {
                if (e.target.closest('.tl-date')) return;
                e.preventDefault();
                textInput.focus();
                if (popover.hidden) open();
            });
        }

        // Sync display when native value is changed programmatically (e.g. quick-snap buttons)
        native.addEventListener('change', () => {
            const nextDisplay = isoToDisplay(native.value);
            if (textInput.value !== nextDisplay) {
                textInput.value = nextDisplay;
            }
            textInput.setCustomValidity('');
            close();
        });

        // Initial sync from server-rendered value (e.g. old() or query params)
        if (native.value) {
            textInput.value = isoToDisplay(native.value);
        }

        const instance = { close };
        instances.push(instance);
    }

    document.querySelectorAll('input[type="date"]').forEach(enhance);

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.tl-date')) closeAll();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAll();
    });
})();
