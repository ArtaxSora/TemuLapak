(() => {
    let dialog = null;
    let pendingAction = null;

    function ensureDialog() {
        if (dialog) return dialog;
        dialog = document.createElement('dialog');
        dialog.className = 'tl-confirm-dialog';
        dialog.setAttribute('aria-labelledby', 'tl-confirm-title');
        dialog.setAttribute('aria-describedby', 'tl-confirm-message');
        dialog.innerHTML = `
            <div class="tl-confirm-body">
                <span class="tl-confirm-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M12 8v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        <circle cx="12" cy="16.2" r="1" fill="currentColor"/>
                    </svg>
                </span>
                <h2 id="tl-confirm-title" class="tl-confirm-title" data-confirm-heading></h2>
                <p id="tl-confirm-message" class="tl-confirm-message" data-confirm-text></p>
                <p class="tl-confirm-note" data-confirm-detail hidden></p>
            </div>
            <div class="tl-confirm-foot">
                <button type="button" class="secondary" data-confirm-cancel>Kembali</button>
                <button type="button" class="tl-confirm-ok" data-confirm-proceed>Lanjutkan</button>
            </div>
        `;
        document.body.append(dialog);

        const cancelBtn = dialog.querySelector('[data-confirm-cancel]');
        const proceedBtn = dialog.querySelector('[data-confirm-proceed]');

        cancelBtn.addEventListener('click', () => {
            pendingAction = null;
            dialog.close();
        });

        proceedBtn.addEventListener('click', () => {
            const action = pendingAction;
            pendingAction = null;
            dialog.close();
            if (action) action();
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                pendingAction = null;
                dialog.close();
            }
        });

        dialog.addEventListener('cancel', () => {
            pendingAction = null;
        });

        return dialog;
    }

    function openConfirm(options, onConfirm) {
        const el = ensureDialog();
        const tone = options.tone || 'primary';
        el.dataset.tone = tone;
        el.querySelector('[data-confirm-heading]').textContent = options.title || 'Konfirmasi tindakan';
        el.querySelector('[data-confirm-text]').textContent = options.message || 'Apakah Anda yakin ingin melanjutkan?';

        const detail = el.querySelector('[data-confirm-detail]');
        if (options.note) {
            detail.textContent = options.note;
            detail.hidden = false;
        } else {
            detail.textContent = '';
            detail.hidden = true;
        }

        const okBtn = el.querySelector('[data-confirm-proceed]');
        okBtn.textContent = options.ok || 'Ya, lanjutkan';
        okBtn.classList.toggle('is-danger', tone === 'danger');

        pendingAction = onConfirm;
        el.showModal();
        el.querySelector('[data-confirm-cancel]').focus();
    }

    // Intercept submit buttons carrying data-confirm-title
    document.addEventListener('click', (event) => {
        const btn = event.target.closest('button[data-confirm-title]');
        if (!btn || !btn.form) return;
        if (btn.dataset.confirmBypass === '1') {
            delete btn.dataset.confirmBypass;
            return;
        }
        event.preventDefault();
        const form = btn.form;
        openConfirm({
            title: btn.dataset.confirmTitle,
            message: btn.dataset.confirmMessage,
            note: btn.dataset.confirmNote,
            ok: btn.dataset.confirmOk,
            tone: btn.dataset.confirmTone,
        }, () => {
            btn.dataset.confirmBypass = '1';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit(btn);
            } else {
                btn.click();
            }
        });
    });

    // Intercept forms carrying data-confirm-title
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirmTitle) return;
        if (form.dataset.confirmBypass === '1') {
            delete form.dataset.confirmBypass;
            return;
        }
        event.preventDefault();
        openConfirm({
            title: form.dataset.confirmTitle,
            message: form.dataset.confirmMessage,
            note: form.dataset.confirmNote,
            ok: form.dataset.confirmOk,
            tone: form.dataset.confirmTone,
        }, () => {
            form.dataset.confirmBypass = '1';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    });
})();
