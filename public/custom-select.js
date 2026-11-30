(() => {
    const valueDescriptor = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
    const instances = [];
    let counter = 0;

    function closeAll(except = null) {
        instances.forEach((inst) => {
            if (inst !== except) inst.close(false);
        });
    }

    function enhance(select) {
        if (select.dataset.tlSelectReady || select.multiple || select.size > 1) return;
        select.dataset.tlSelectReady = '1';

        const id = `tl-select-menu-${++counter}`;
        const wrapper = document.createElement('div');
        wrapper.className = 'tl-select';

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'tl-select-trigger';
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', id);
        trigger.disabled = select.disabled;

        const valueSpan = document.createElement('span');
        valueSpan.className = 'tl-select-value';

        const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('class', 'tl-select-chevron');
        chevron.setAttribute('viewBox', '0 0 16 16');
        chevron.setAttribute('fill', 'none');
        chevron.setAttribute('aria-hidden', 'true');
        chevron.innerHTML = '<path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>';

        trigger.append(valueSpan, chevron);

        const menu = document.createElement('div');
        menu.id = id;
        menu.className = 'tl-select-menu';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;

        select.parentNode.insertBefore(wrapper, select);
        wrapper.append(select, trigger, menu);
        select.classList.add('tl-select-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        let optionButtons = [];
        let activeIndex = -1;

        function buildOptions() {
            menu.innerHTML = '';
            optionButtons = [];
            [...select.options].forEach((opt) => {
                if (opt.hidden) return;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'tl-select-option';
                btn.setAttribute('role', 'option');
                btn.dataset.value = opt.value;
                btn.disabled = opt.disabled;

                const label = document.createElement('span');
                label.textContent = opt.textContent.trim();

                const check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                check.setAttribute('class', 'tl-select-check');
                check.setAttribute('viewBox', '0 0 16 16');
                check.setAttribute('fill', 'none');
                check.setAttribute('aria-hidden', 'true');
                check.innerHTML = '<path d="M3.5 8.5 6.5 11.5 12.5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>';

                btn.append(label, check);
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    choose(opt.value);
                });
                menu.append(btn);
                optionButtons.push(btn);
            });
        }

        function sync() {
            const selected = select.options[select.selectedIndex];
            valueSpan.textContent = selected ? selected.textContent.trim() : '';
            valueSpan.classList.toggle('is-placeholder', !selected || selected.value === '');
            optionButtons.forEach((btn) => {
                const isSelected = btn.dataset.value === select.value;
                btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            });
        }

        function setActive(index) {
            if (!optionButtons.length) return;
            activeIndex = (index + optionButtons.length) % optionButtons.length;
            optionButtons.forEach((btn, i) => {
                btn.classList.toggle('is-active', i === activeIndex);
            });
            optionButtons[activeIndex]?.scrollIntoView({ block: 'nearest' });
        }

        function open() {
            if (select.disabled) return;
            closeAll(instance);
            buildOptions();
            sync();
            const rect = trigger.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            wrapper.classList.toggle('is-up', spaceBelow < 220 && rect.top > spaceBelow);
            wrapper.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            menu.hidden = false;
            const currentIdx = optionButtons.findIndex((btn) => btn.dataset.value === select.value);
            setActive(currentIdx >= 0 ? currentIdx : 0);
        }

        function close(refocus = false) {
            if (menu.hidden) return;
            wrapper.classList.remove('is-open', 'is-up');
            trigger.setAttribute('aria-expanded', 'false');
            menu.hidden = true;
            activeIndex = -1;
            if (refocus) trigger.focus();
        }

        function choose(val) {
            const changed = select.value !== val;
            if (valueDescriptor?.set) {
                valueDescriptor.set.call(select, val);
            } else {
                select.value = val;
            }
            sync();
            close(true);
            if (changed) {
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (menu.hidden) open();
            else close(false);
        });

        trigger.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (menu.hidden) open();
                else setActive(activeIndex + 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (menu.hidden) open();
                else setActive(activeIndex - 1);
            } else if (e.key === 'Home' && !menu.hidden) {
                e.preventDefault();
                setActive(0);
            } else if (e.key === 'End' && !menu.hidden) {
                e.preventDefault();
                setActive(optionButtons.length - 1);
            } else if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                if (menu.hidden) open();
                else if (activeIndex >= 0 && optionButtons[activeIndex]) {
                    choose(optionButtons[activeIndex].dataset.value);
                }
            } else if (e.key === 'Escape' && !menu.hidden) {
                e.preventDefault();
                close(true);
            } else if (e.key === 'Tab' && !menu.hidden) {
                close(false);
            }
        });

        // Clicking wrapping <label> toggles the custom trigger cleanly
        const wrappingLabel = select.closest('label');
        if (wrappingLabel) {
            wrappingLabel.addEventListener('click', (e) => {
                if (e.target.closest('.tl-select')) return;
                e.preventDefault();
                trigger.focus();
                if (menu.hidden) open();
                else close(false);
            });
        }

        // Intercept programmatic select.value = '...' (e.g. lapak-filter.js)
        if (valueDescriptor?.get && valueDescriptor?.set) {
            Object.defineProperty(select, 'value', {
                configurable: true,
                get() {
                    return valueDescriptor.get.call(this);
                },
                set(v) {
                    valueDescriptor.set.call(this, v);
                    sync();
                },
            });
        }

        select.addEventListener('change', sync);
        select.form?.addEventListener('reset', () => setTimeout(sync, 0));

        buildOptions();
        sync();

        const instance = { close, sync };
        instances.push(instance);
    }

    document.querySelectorAll('select').forEach(enhance);

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.tl-select')) closeAll();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAll();
    });
})();
