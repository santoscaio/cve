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

const copyText = async (value) => {
    if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(value);

        return;
    }

    const area = document.createElement('textarea');
    area.value = value;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.left = '-9999px';
    document.body.append(area);
    area.select();
    document.execCommand('copy');
    area.remove();
};

const emphasis = (value) => {
    const strong = document.createElement('strong');
    strong.className = 'font-semibold text-white';
    strong.textContent = value;

    return strong;
};

const copyButton = (value) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'cursor-pointer font-semibold text-white';
    button.textContent = value;
    button.title = 'Copy';
    button.setAttribute('aria-label', `Copy ${value}`);
    button.addEventListener('click', () => {
        copyText(value).then(() => {
            button.title = 'Copied';
        }).catch(() => {
            button.title = 'Copy';
        });
    });

    return button;
};

const bindConfirmRemoval = (dialog, trigger, expectedAttribute, message) => {
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    const form = dialog.querySelector('form');
    const input = dialog.querySelector('[data-remove-input]');
    const prompt = dialog.querySelector('[data-remove-prompt]');
    const confirm = dialog.querySelector('button[type="submit"]');
    let expected = '';

    const matches = () => input instanceof HTMLInputElement
        && input.value.trim().toLowerCase() === expected;

    const sync = () => {
        if (confirm instanceof HTMLButtonElement) {
            confirm.disabled = !matches();
        }
    };

    document.querySelectorAll(trigger).forEach((button) => {
        button.addEventListener('click', () => {
            const value = button.getAttribute(expectedAttribute) ?? '';
            expected = value.trim().toLowerCase();

            if (form instanceof HTMLFormElement) {
                form.action = button.getAttribute('data-remove-action') ?? form.action;
            }

            if (prompt) {
                prompt.replaceChildren(...message(button, value).map((part) => {
                    if (typeof part === 'string') {
                        return document.createTextNode(part);
                    }

                    return part.copy ? copyButton(part.text) : emphasis(part.text);
                }));
            }

            if (input instanceof HTMLInputElement) {
                input.value = '';
            }

            sync();
            dialog.showModal();
            if (input instanceof HTMLInputElement) {
                input.focus();
            }
        });
    });

    input?.addEventListener('input', sync);

    form?.addEventListener('submit', (event) => {
        if (!matches()) {
            event.preventDefault();
        }
    });

    dialog.querySelector('[data-remove-cancel]')?.addEventListener('click', () => {
        dialog.close();
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
};

bindConfirmRemoval(
    document.querySelector('#remove-user-dialog'),
    '[data-remove-user]',
    'data-remove-email',
    (button, value) => [
        'Are you sure you want to remove ',
        { text: button.getAttribute('data-remove-name') ?? '', copy: false },
        '? Type ',
        { text: value, copy: true },
        ' to confirm.',
    ],
);

bindConfirmRemoval(
    document.querySelector('#remove-product-dialog'),
    '[data-remove-product]',
    'data-remove-name',
    (button, value) => [
        'Are you sure you want to delete ',
        { text: value, copy: true },
        ' and its alerts? Type ',
        { text: value, copy: true },
        ' to confirm.',
    ],
);

const dialog = document.querySelector('#alert-dialog');

if (dialog instanceof HTMLDialogElement) {
    const title = document.querySelector('#alert-dialog-title');
    const meta = document.querySelector('#alert-dialog-meta');
    const status = document.querySelector('#alert-dialog-status');
    const pending = document.querySelector('#alert-dialog-pending');
    const link = document.querySelector('#alert-dialog-link');
    const sections = document.querySelector('#alert-dialog-sections');

    const show = (element, visible) => {
        if (element instanceof HTMLElement) {
            element.classList.toggle('hidden', !visible);
        }
    };

    const reset = () => {
        if (title) {
            title.replaceChildren();
        }

        if (meta) {
            meta.replaceChildren();
        }

        show(pending, false);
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
            title.replaceChildren();

            const level = document.createElement('span');
            level.className = `inline-flex shrink-0 rounded px-2 py-1 text-xs font-semibold ${payload.level?.badge ?? ''}`;
            level.textContent = payload.level?.label ?? '';

            const cve = document.createElement('span');
            cve.className = 'truncate';
            cve.textContent = payload.cve_id ?? '';
            title.append(level, cve);
        }

        if (meta) {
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
