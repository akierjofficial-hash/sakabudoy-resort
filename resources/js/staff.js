const main = document.querySelector('[data-staff-content]');
const announcement = document.querySelector('[data-staff-announcement]');
const drawer = document.querySelector('#staff-drawer');
const drawerButton = document.querySelector('[data-staff-drawer-open]');
let visit;
let saving = false;
let restoreAfterSave = false;

function updateListingPricing() {
    const form = main.querySelector('[data-listing-form]');
    if (!form) return;

    const isCottage = form.elements.category.value === 'cottage';
    const pricing = form.elements.price_on_request;
    const onRequest = isCottage && pricing.value === '1';
    form.querySelector('[data-cottage-pricing]').hidden = !isCottage;
    pricing.disabled = !isCottage;
    form.querySelector('[data-regular-pricing]').hidden = onRequest;
    form.elements.regular_rate.disabled = onRequest;
    form.elements.regular_rate.required = !onRequest;
}

updateListingPricing();
window.addEventListener('pageshow', updateListingPricing);
main.addEventListener('change', event => {
    if (event.target.matches('[data-listing-form] :is([name="category"], [name="price_on_request"])')) {
        updateListingPricing();
    }
});

function staffUrl(url) {
    return url.origin === location.origin && (url.pathname === '/staff' || url.pathname.startsWith('/staff/'));
}

function showError(container, messages) {
    let alert = container.querySelector('[data-staff-error]');
    if (!alert) {
        alert = document.createElement('ul');
        alert.dataset.staffError = '';
        alert.className = 'staff-feedback staff-error';
        alert.setAttribute('role', 'alert');
        alert.tabIndex = -1;
        container.prepend(alert);
    }
    alert.replaceChildren(...messages.map(message => {
        const item = document.createElement('li');
        item.textContent = message;
        return item;
    }));
    alert.focus();
}

async function render(response, historyMode, signal) {
    const url = new URL(response.url);
    if (!staffUrl(url)) {
        location.assign(url.href);
        return;
    }
    if (!response.ok) throw new Error('Staff page unavailable');

    const next = new DOMParser().parseFromString(await response.text(), 'text/html');
    if (signal?.aborted) return;
    const content = next.querySelector('[data-staff-content]');
    if (!content) throw new Error('Staff content unavailable');

    main.replaceChildren(...content.childNodes);
    updateListingPricing();
    document.title = next.title;
    document.querySelector('[data-staff-breadcrumb]').textContent = next.querySelector('[data-staff-breadcrumb]').textContent;
    const current = next.querySelector('.staff-navigation [aria-current="page"]')?.href;
    document.querySelectorAll('.staff-navigation a').forEach(link => {
        if (link.href === current) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
    });

    if (historyMode === 'push' && url.href !== location.href) history.pushState(null, '', url);
    if (historyMode === 'restore' && url.href !== location.href) history.replaceState(null, '', url);
    drawer.close();
    main.focus({ preventScroll: true });
    window.scrollTo({ top: 0, behavior: 'instant' });
}

async function navigate(url, historyMode = 'push', region = main, submitter = null) {
    visit?.controller.abort();
    visit?.region.removeAttribute('aria-busy');
    const controller = new AbortController();
    visit = { controller, region };
    region.setAttribute('aria-busy', 'true');
    announcement.textContent = 'Loading staff page…';
    if (submitter) submitter.disabled = true;

    try {
        const response = await fetch(url, { signal: controller.signal });
        if (!controller.signal.aborted) await render(response, historyMode, controller.signal);
    } catch (error) {
        if (error.name !== 'AbortError') {
            if (historyMode === 'restore') location.reload();
            else showError(region, ['The page could not be loaded. Please try again.']);
        }
    } finally {
        if (visit?.controller === controller) {
            visit = null;
            region.removeAttribute('aria-busy');
            announcement.textContent = '';
        }
        if (submitter) submitter.disabled = false;
    }
}

async function submitAction(form, button) {
    if (saving) return;
    saving = true;
    visit?.controller.abort();
    visit?.region.removeAttribute('aria-busy');
    visit = null;
    const previousLabel = button?.textContent;
    const data = new FormData(form);
    form.querySelector('[data-staff-error]')?.remove();
    form.querySelectorAll('[aria-invalid]').forEach(field => field.removeAttribute('aria-invalid'));
    form.setAttribute('aria-busy', 'true');
    if (button) {
        button.disabled = true;
        button.textContent = 'Saving…';
    }
    announcement.textContent = 'Saving changes…';

    try {
        const response = await fetch(form.action, {
            method: 'POST', body: data, headers: { Accept: 'application/json' },
        });
        if (response.status === 422) {
            const { errors, message } = await response.json();
            for (const field of Object.keys(errors ?? {})) {
                form.querySelectorAll('[name]').forEach(input => {
                    if (input.name === field) input.setAttribute('aria-invalid', 'true');
                });
            }
            showError(form, errors ? Object.values(errors).flat() : [message]);
        } else if (response.status === 419 || response.status === 401) {
            showError(form, ['Your session expired. Keep a copy of your entries and sign in again.']);
        } else if (response.status === 403) {
            showError(form, ['Your account does not have permission for this action.']);
        } else if (!restoreAfterSave) {
            if (form.hasAttribute('data-staff-refresh-list') && response.ok && staffUrl(new URL(response.url))) {
                const detail = new DOMParser().parseFromString(await response.text(), 'text/html');
                const notice = detail.querySelector('.staff-feedback[role="status"]');
                await render(await fetch(location.href), 'restore');
                if (notice) main.querySelector('.staff-heading')?.after(notice);
            } else {
                await render(response, 'push');
            }
        }
    } catch {
        showError(form, ['The result could not be loaded. Check the latest booking status before trying again.']);
    } finally {
        form.removeAttribute('aria-busy');
        if (button) {
            button.disabled = false;
            button.textContent = previousLabel;
        }
        saving = false;
        announcement.textContent = '';
        if (restoreAfterSave) {
            restoreAfterSave = false;
            await navigate(location.href, 'restore');
        }
    }
}

document.documentElement.classList.add('staff-enhanced');
document.addEventListener('click', event => {
    const trigger = event.target.closest('.listing-editor > summary');
    if (!trigger) return;
    const dialog = trigger.closest('.listing-card').querySelector('.pricing-dialog');
    if (!dialog?.showModal) return;
    event.preventDefault();
    const editor = trigger.parentElement;
    const body = dialog.querySelector('[data-editor-body]');
    dialog.querySelector('[data-editor-title]').textContent = trigger.textContent.trim();
    body.append(...editor.querySelectorAll('form'));
    dialog.showModal();
    body.querySelector('input:not([type="hidden"])')?.focus();
    dialog.addEventListener('close', () => {
        editor.append(...body.children);
        trigger.focus();
    }, { once: true });
});
drawerButton.addEventListener('click', () => {
    drawer.showModal();
    drawerButton.setAttribute('aria-expanded', 'true');
});
drawer.addEventListener('close', () => drawerButton.setAttribute('aria-expanded', 'false'));
matchMedia('(min-width: 64rem)').addEventListener('change', event => {
    if (event.matches) drawer.close();
});

document.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[href]');
    if (!link || link.target || link.hasAttribute('download')) return;
    const url = new URL(link.href);
    if (url.hash || !staffUrl(url)) return;

    event.preventDefault();
    if (drawer.open) drawer.close();
    if (!saving) navigate(url, 'push', link.closest('[data-staff-region]') ?? main);
});

document.addEventListener('submit', event => {
    const form = event.target;
    if (form.matches('[data-staff-filter]')) {
        event.preventDefault();
        const url = new URL(form.action);
        for (const [name, value] of new FormData(form)) {
            if (value !== '') url.searchParams.set(name, value);
        }
        if (!saving) navigate(url, 'push', form.closest('[data-staff-region]') ?? main, event.submitter);
    } else if (form.matches('[data-staff-action]')) {
        event.preventDefault();
        submitAction(form, event.submitter ?? form.querySelector('button[type="submit"]'));
    }
});

window.addEventListener('popstate', () => {
    if (!staffUrl(new URL(location.href))) return;
    if (saving) restoreAfterSave = true;
    else navigate(location.href, 'restore');
});
