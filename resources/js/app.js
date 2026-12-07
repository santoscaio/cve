const concealPassword = (button) => {
    if (!(button instanceof HTMLButtonElement)) {
        return;
    }

    const id = button.getAttribute('data-password-toggle');
    const input = id ? document.getElementById(id) : null;

    if (input instanceof HTMLInputElement) {
        input.type = 'password';
    }

    button.setAttribute('aria-label', 'Show password');
    button.setAttribute('title', 'Show password');
    button.setAttribute('aria-pressed', 'false');
    button.querySelector('[data-password-icon="show"]')?.classList.remove('hidden');
    button.querySelector('[data-password-icon="hide"]')?.classList.add('hidden');
};

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const id = button.getAttribute('data-password-toggle');
        const input = id ? document.getElementById(id) : null;

        if (!(input instanceof HTMLInputElement) || !(button instanceof HTMLButtonElement)) {
            return;
        }

        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';

        const label = visible ? 'Hide password' : 'Show password';
        button.setAttribute('aria-label', label);
        button.setAttribute('title', label);
        button.setAttribute('aria-pressed', visible ? 'true' : 'false');
        button.querySelector('[data-password-icon="show"]')?.classList.toggle('hidden', visible);
        button.querySelector('[data-password-icon="hide"]')?.classList.toggle('hidden', !visible);
    });
});

document.querySelector('[data-password-clear]')?.addEventListener('click', () => {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const id = button.getAttribute('data-password-toggle');
        const input = id ? document.getElementById(id) : null;

        if (input instanceof HTMLInputElement) {
            input.value = '';
        }

        concealPassword(button);
    });
});

const alertFilters = document.querySelectorAll('[data-alert-filter]');
const alertRows = document.querySelectorAll('[data-alert-row]');

if (alertFilters.length > 0) {
    let level = null;
    let kevOnly = false;

    const applyAlertFilters = () => {
        let visible = 0;

        alertRows.forEach((row) => {
            const matchesLevel = level === null || row.getAttribute('data-level') === level;
            const matchesKev = !kevOnly || row.getAttribute('data-kev') === '1';
            const show = matchesLevel && matchesKev;
            row.classList.toggle('hidden', !show);

            if (show) {
                visible += 1;
            }
        });

        document.querySelector('[data-alert-empty]')?.classList.toggle('hidden', visible > 0 || alertRows.length === 0);

        const summary = document.querySelector('#alert-list-summary');
        const total = summary?.getAttribute('data-alert-total') ?? String(alertRows.length);

        if (summary) {
            const shown = level === null && !kevOnly ? total : String(visible);
            summary.textContent = `${shown} alert(s), newest first. Click a box to filter and a CVE to open the detail.`;
        }
    };

    alertFilters.forEach((button) => {
        button.addEventListener('click', () => {
            const key = button.getAttribute('data-alert-filter');

            if (key === 'kev') {
                kevOnly = !kevOnly;
            } else if (level === key) {
                level = null;
            } else {
                level = key;
            }

            alertFilters.forEach((item) => {
                const itemKey = item.getAttribute('data-alert-filter');
                const pressed = itemKey === 'kev' ? kevOnly : itemKey === level;
                item.setAttribute('aria-pressed', pressed ? 'true' : 'false');
            });

            applyAlertFilters();
        });
    });
}

const dialog = document.querySelector('#alert-dialog');

if (dialog instanceof HTMLDialogElement) {
    const title = document.querySelector('#alert-dialog-title');
    const meta = document.querySelector('#alert-dialog-meta');
    const status = document.querySelector('#alert-dialog-status');
    const pending = document.querySelector('#alert-dialog-pending');
    const note = document.querySelector('#alert-dialog-note');
    const link = document.querySelector('#alert-dialog-link');
    const sections = document.querySelector('#alert-dialog-sections');

    const show = (element, visible) => {
        if (element instanceof HTMLElement) {
            element.classList.toggle('hidden', !visible);
        }
    };

    const reset = () => {
        if (title) {
            title.textContent = '';
        }

        if (meta) {
            meta.replaceChildren();
        }

        show(pending, false);
        show(note, false);
        show(link, false);
        show(sections, false);

        sections?.querySelectorAll('[data-section]').forEach((section) => {
            section.classList.add('hidden');
        });
    };

    const open = async (url) => {
        reset();

        if (status) {
            status.textContent = 'Loading the detail.';
            show(status, true);
        }

        if (!dialog.open) {
            dialog.showModal();
        }

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            fill(await response.json());
        } catch {
            if (status) {
                status.textContent = 'The detail could not be loaded.';
            }
        }
    };

    const fill = (payload) => {
        show(status, false);

        if (title) {
            title.textContent = payload.cve_id ?? '';
        }

        if (meta) {
            const level = document.createElement('span');
            level.className = `inline-flex rounded px-2 py-1 text-xs font-semibold ${payload.level?.badge ?? ''}`;
            level.textContent = payload.level?.label ?? '';
            meta.append(level);

            if (payload.kev) {
                const kev = document.createElement('span');
                kev.className = 'inline-flex rounded bg-rose-600 px-2 py-1 text-xs font-semibold text-white';
                kev.textContent = 'KEV';
                meta.append(kev);
            }

            const details = [
                payload.cvss ? `CVSS ${payload.cvss}` : null,
                payload.alert_on,
                payload.product_label,
                payload.matched_term ? `term ${payload.matched_term}` : null,
            ].filter(Boolean);

            if (details.length > 0) {
                const text = document.createElement('span');
                text.textContent = details.join(' · ');
                meta.append(text);
            }
        }

        show(pending, payload.pending === true);
        show(note, true);

        if (link instanceof HTMLAnchorElement && typeof payload.url === 'string' && payload.url !== '') {
            link.href = payload.url;
            show(link, true);
        }

        let visible = false;

        sections?.querySelectorAll('[data-section]').forEach((section) => {
            const key = section.getAttribute('data-section');
            const english = payload.en?.[key] ?? '';
            const portuguese = payload.pt?.[key];
            const hasEnglish = typeof english === 'string' && english !== '';

            section.classList.toggle('hidden', !hasEnglish);

            if (!hasEnglish) {
                return;
            }

            visible = true;
            const portugueseNode = section.querySelector('[data-lang="pt"]');
            const englishNode = section.querySelector('[data-lang="en"]');

            if (portugueseNode) {
                portugueseNode.textContent = typeof portuguese === 'string' && portuguese !== ''
                    ? portuguese
                    : 'Translation unavailable.';
            }

            if (englishNode) {
                englishNode.textContent = english;
            }
        });

        show(sections, visible);
    };

    document.querySelectorAll('[data-alert-detail]').forEach((button) => {
        button.addEventListener('click', () => {
            const url = button.getAttribute('data-alert-detail');

            if (url) {
                open(url);
            }
        });
    });

    dialog.querySelector('[data-alert-close]')?.addEventListener('click', () => {
        dialog.close();
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
}
