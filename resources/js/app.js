const formatPhoneInput = (input) => {
    const cursorPosition = input.selectionStart ?? input.value.length;
    const digitsBeforeCursor = input.value.slice(0, cursorPosition).replace(/\D/g, '').length;
    const digits = input.value.replace(/\D/g, '').slice(0, 11);
    let formatted = digits;

    if (digits.length > 4) {
        formatted = `${digits.slice(0, 4)}-${digits.slice(4, 7)}`;
    }

    if (digits.length > 7) {
        formatted += `-${digits.slice(7)}`;
    }

    input.value = formatted;

    let nextCursorPosition = 0;
    let digitsSeen = 0;

    while (nextCursorPosition < formatted.length && digitsSeen < digitsBeforeCursor) {
        if (/\d/.test(formatted[nextCursorPosition])) {
            digitsSeen++;
        }

        nextCursorPosition++;
    }

    input.setSelectionRange(nextCursorPosition, nextCursorPosition);
};

document.querySelectorAll('[data-phone-format]').forEach(formatPhoneInput);

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-print-receipt-button]');

    if (!button) {
        return;
    }

    const receipt = button.closest('[data-print-receipt]');

    if (!receipt) {
        return;
    }

    const printWindow = window.open('', '_blank', 'width=800,height=900');

    if (!printWindow) {
        window.print();
        return;
    }

    printWindow.document.write(`<!doctype html><html><head><title>Order Receipt</title><meta charset="utf-8"><style>body{font:14px Arial,sans-serif;color:#0f172a;padding:32px}article{max-width:640px;margin:auto}header{text-align:center;border-bottom:1px dashed #bae6fd;padding-bottom:16px}header img{width:48px;height:48px;object-fit:contain}section{margin-top:20px;padding:16px;border:1px solid #e0f2fe;border-radius:12px}section div{margin:8px 0}.flex{display:flex;justify-content:space-between;gap:12px}.text-center{text-align:center}.text-xs{font-size:12px}.font-bold,.font-extrabold{font-weight:700}.hidden,button{display:none!important}</style></head><body>${receipt.outerHTML}</body></html>`);
    printWindow.document.close();
    printWindow.opener = null;
    printWindow.focus();
    printWindow.print();
    printWindow.close();
});

async function loadDashboardResults(container) {
    container.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(container.dataset.dashboardEndpoint, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'text/html',
            },
            credentials: 'same-origin',
        });

        if (!response.ok || response.redirected) {
            throw new Error('Dashboard request failed.');
        }

        const documentContent = new DOMParser().parseFromString(await response.text(), 'text/html');
        const fragment = documentContent.querySelector('[data-dashboard-fragment]');

        if (!fragment) {
            throw new Error('Dashboard response was incomplete.');
        }

        if (container.dataset.dashboardCardsAnimated === 'true') {
            fragment.querySelectorAll('.card-entry-animation').forEach((card) => card.classList.remove('card-entry-animation'));
        } else {
            container.dataset.dashboardCardsAnimated = 'true';
        }

        container.innerHTML = fragment.innerHTML;
        container.removeAttribute('aria-busy');
    } catch {
        container.removeAttribute('aria-busy');
        container.innerHTML = `
            <div class="rounded-xl border border-red-200 bg-red-50 p-5 text-center" role="alert">
                <p class="text-sm font-semibold text-red-700">Dashboard data could not be loaded.</p>
                <button type="button" data-dashboard-retry class="mt-3 rounded-lg bg-[#168cff] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0878df]">
                    Try again
                </button>
            </div>
        `;
    }
}

async function loadCustomerOrderHistory(container) {
    if (container.dataset.historyLoaded === 'loading') {
        return;
    }

    container.dataset.historyLoaded = 'loading';
    container.setAttribute('aria-busy', 'true');
    container.textContent = 'Loading order history...';

    try {
        const response = await fetch(container.dataset.historyUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'text/html',
            },
            credentials: 'same-origin',
        });

        if (!response.ok || response.redirected) {
            throw new Error('Customer order history request failed.');
        }

        const historyDocument = new DOMParser().parseFromString(await response.text(), 'text/html');

        historyDocument.querySelectorAll('[data-history-detail-modal]').forEach((historyModal) => {
            document.getElementById(historyModal.id)?.remove();
            document.body.append(historyModal);
        });

        container.innerHTML = historyDocument.body.innerHTML;
        container.dataset.historyLoaded = 'true';
    } catch {
        container.dataset.historyLoaded = 'false';
        container.innerHTML = `
            <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert">
                <p>Order history could not be loaded.</p>
                <button type="button" data-customer-history-retry class="mt-2 font-semibold underline">Try again</button>
            </div>
        `;
    } finally {
        container.removeAttribute('aria-busy');
    }
}

let customerSearchTimer;
let customerSearchController;
let orderResultsController;

async function refreshCustomerResults(form, url = null, addHistoryEntry = false) {
    customerSearchController?.abort();

    const controller = new AbortController();
    customerSearchController = controller;
    const requestUrl = new URL(url ?? form.action, window.location.origin);

    if (!url) {
        requestUrl.search = new URLSearchParams(new FormData(form)).toString();
    }

    const results = document.querySelector('[data-customer-results]');
    const status = document.querySelector('[data-customer-search-status]');

    form.setAttribute('aria-busy', 'true');
    results?.setAttribute('aria-busy', 'true');
    results?.classList.add('opacity-60', 'pointer-events-none');

    try {
        const response = await fetch(requestUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'text/html',
            },
            credentials: 'same-origin',
            signal: controller.signal,
        });

        if (!response.ok || response.redirected) {
            throw new Error('Customer search request failed.');
        }

        const documentContent = new DOMParser().parseFromString(await response.text(), 'text/html');
        const updatedResults = documentContent.querySelector('[data-customer-results]');
        const updatedCount = documentContent.querySelector('[data-customer-count]');
        const currentCount = document.querySelector('[data-customer-count]');

        if (!results || !updatedResults || !updatedCount || !currentCount || !status) {
            throw new Error('Customer results were incomplete.');
        }

        results.innerHTML = updatedResults.innerHTML;
        currentCount.textContent = updatedCount.textContent;
        status.textContent = `${updatedCount.textContent.replace('total', '').trim()} customers loaded.`;
        window.history[addHistoryEntry ? 'pushState' : 'replaceState']({}, '', requestUrl);
    } catch (error) {
        if (error.name !== 'AbortError' && status) {
            status.textContent = 'Customer results could not be updated. Please try again.';
        }
    } finally {
        if (customerSearchController === controller) {
            customerSearchController = null;
            form.removeAttribute('aria-busy');
            results?.removeAttribute('aria-busy');
            results?.classList.remove('opacity-60', 'pointer-events-none');
        }
    }
}

async function refreshOrderResults(form, url = null) {
    orderResultsController?.abort();

    const controller = new AbortController();
    orderResultsController = controller;
    const requestUrl = new URL(url ?? form.action, window.location.origin);

    if (!url) {
        requestUrl.search = new URLSearchParams(new FormData(form)).toString();
    }

    const results = document.querySelector('[data-order-results]');
    results?.setAttribute('aria-busy', 'true');
    results?.classList.add('opacity-60', 'pointer-events-none');

    try {
        const response = await fetch(requestUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
            credentials: 'same-origin',
            signal: controller.signal,
        });

        if (!response.ok || response.redirected) {
            throw new Error('Order results request failed.');
        }

        const documentContent = new DOMParser().parseFromString(await response.text(), 'text/html');
        const updatedResults = documentContent.querySelector('[data-order-results]');

        if (!results || !updatedResults) {
            throw new Error('Order results were incomplete.');
        }

        results.innerHTML = updatedResults.innerHTML;
        window.history.pushState({}, '', requestUrl);
    } catch (error) {
        if (error.name !== 'AbortError') {
            window.location.assign(requestUrl);
        }
    } finally {
        if (orderResultsController === controller) {
            orderResultsController = null;
            results?.removeAttribute('aria-busy');
            results?.classList.remove('opacity-60', 'pointer-events-none');
        }
    }
}

document.addEventListener('input', (event) => {
    const nameConfirmationInput = event.target.closest('[data-name-confirmation-input]');

    if (nameConfirmationInput) {
        const form = nameConfirmationInput.closest('[data-name-confirmation-form]');
        const submitButton = form.querySelector('[data-name-confirmation-submit]');
        const matchesName = nameConfirmationInput.value.trim() === form.dataset.confirmationName.trim();
        const hasInput = nameConfirmationInput.value.length > 0;

        submitButton.disabled = !matchesName;
        submitButton.classList.toggle('cursor-not-allowed', !matchesName);
        submitButton.classList.toggle('opacity-50', !matchesName);
        nameConfirmationInput.classList.toggle('border-rose-500', hasInput && !matchesName);
        nameConfirmationInput.classList.toggle('border-emerald-500', matchesName);
        nameConfirmationInput.classList.toggle('border-slate-300', !hasInput);
    }

    if (!event.target.matches('[data-customer-search-input]')) {
        return;
    }

    window.clearTimeout(customerSearchTimer);
    customerSearchTimer = window.setTimeout(() => refreshCustomerResults(event.target.form), 250);
});

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-customer-sort]')) {
        window.clearTimeout(customerSearchTimer);
        refreshCustomerResults(event.target.form);
    }

    if (event.target.matches('[data-customer-activity], [data-customer-search-form] input[type="date"]')) {
        window.clearTimeout(customerSearchTimer);
        refreshCustomerResults(event.target.form);
    }

    if (event.target.matches('[data-order-date-preset], [data-order-filter-form] input[type="date"]')) {
        refreshOrderResults(event.target.form);
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.matches('[data-order-filter-form]')) {
        event.preventDefault();
        refreshOrderResults(form);
        return;
    }

    const button = event.submitter?.matches('[data-loading-button]')
        ? event.submitter
        : form.querySelector('[data-loading-button]');

    if (!button) {
        return;
    }

    const spinner = button.querySelector('[data-loading-spinner]');
    const text = button.querySelector('[data-loading-text]');

    button.disabled = true;
    button.dataset.loadingActive = 'true';
    button.setAttribute('aria-busy', 'true');
    spinner?.classList.remove('hidden');

    if (text) {
        button.dataset.loadingOriginalText ??= text.textContent;
        text.textContent = button.dataset.loadingMessage ?? text.textContent;
    }
});

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');

    if (!toggle) {
        return;
    }

    const input = toggle.closest('.relative')?.querySelector('[data-password-input]');

    if (!input) {
        return;
    }

    const shouldShowPassword = input.type === 'password';
    const icon = toggle.querySelector('i');

    input.type = shouldShowPassword ? 'text' : 'password';
    toggle.setAttribute('aria-label', shouldShowPassword ? 'Hide password' : 'Show password');
    icon?.classList.toggle('fa-eye', !shouldShowPassword);
    icon?.classList.toggle('fa-eye-slash', shouldShowPassword);
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-loading-button]').forEach((button) => {
        if (button.dataset.loadingActive !== 'true') {
            return;
        }
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.querySelector('[data-loading-spinner]')?.classList.add('hidden');

        const text = button.querySelector('[data-loading-text]');

        if (text && button.dataset.loadingOriginalText !== undefined) {
            text.textContent = button.dataset.loadingOriginalText;
        }
    });
});
document.addEventListener('submit', (event) => {
    if (!event.target.matches('[data-customer-search-form]')) {
        return;
    }

    event.preventDefault();
    window.clearTimeout(customerSearchTimer);
    refreshCustomerResults(event.target);
});

document.addEventListener('click', (event) => {
    const paginationLink = event.target.closest('[data-customer-results] a[href]');

    if (!paginationLink || paginationLink.origin !== window.location.origin) {
        return;
    }

    const form = document.querySelector('[data-customer-search-form]');

    if (!form) {
        return;
    }

    event.preventDefault();
    window.clearTimeout(customerSearchTimer);
    refreshCustomerResults(form, paginationLink.href, true);
});

document.addEventListener('click', (event) => {
    const paginationLink = event.target.closest('[data-order-results] a[href]');

    if (!paginationLink || paginationLink.origin !== window.location.origin) {
        return;
    }

    const form = document.querySelector('[data-order-filter-form]');

    if (!form) {
        return;
    }

    event.preventDefault();
    refreshOrderResults(form, paginationLink.href);
});

window.addEventListener('popstate', () => {
    const form = document.querySelector('[data-customer-search-form]');

    if (!form) {
        return;
    }

    const url = new URL(window.location.href);
    form.querySelector('[name="search"]').value = url.searchParams.get('search') ?? '';
    form.querySelector('[name="sort"]').value = url.searchParams.get('sort') ?? 'newest';
    form.querySelector('[name="activity"]').value = url.searchParams.get('activity') ?? 'all';
    form.querySelectorAll('[name="date_from"], [name="date_to"]').forEach((input) => {
        input.value = url.searchParams.get(input.name) ?? '';
    });
    refreshCustomerResults(form, url.href);
});

window.addEventListener('popstate', () => {
    const form = document.querySelector('[data-order-filter-form]');

    if (!form) {
        return;
    }

    const url = new URL(window.location.href);
    form.querySelectorAll('[name]').forEach((input) => {
        if (url.searchParams.has(input.name)) {
            input.value = url.searchParams.get(input.name);
        }
    });
    refreshOrderResults(form, url.href);
});
document.addEventListener('click', (event) => {
    const historyPaginationLink = event.target.closest('[data-customer-order-history] a[href]');

    if (historyPaginationLink) {
        event.preventDefault();
        const historyContainer = historyPaginationLink.closest('[data-customer-order-history]');

        if (historyContainer) {
            historyContainer.dataset.historyUrl = historyPaginationLink.href;
            loadCustomerOrderHistory(historyContainer);
        }

        return;
    }

    const historyRetryButton = event.target.closest('[data-customer-history-retry]');

    if (historyRetryButton) {
        const historyContainer = historyRetryButton.closest('[data-customer-order-history]');

        if (historyContainer) {
            loadCustomerOrderHistory(historyContainer);
        }

        return;
    }

    const mobileSidebarClose = event.target.closest('[data-mobile-sidebar-close]');

    if (mobileSidebarClose) {
        const mobileSidebar = mobileSidebarClose.closest('[data-mobile-sidebar]');
        mobileSidebar.open = false;
        mobileSidebar.querySelector('summary')?.focus();

        return;
    }

    const retryButton = event.target.closest('[data-dashboard-retry]');

    if (retryButton) {
        const container = retryButton.closest('[data-dashboard-results]');

        if (container) {
            loadDashboardResults(container);
        }

        return;
    }

    const clearExistingCustomerButton = event.target.closest('[data-clear-existing-customer]');

    if (clearExistingCustomerButton) {
        document.getElementById('customer-id').value = '';
        document.querySelectorAll('[data-customer-detail-field]').forEach((field) => {
            field.readOnly = false;
            field.value = '';
        });
        document.querySelector('[data-existing-customer-state]')?.setAttribute('hidden', '');
        document.getElementById('customer-name')?.focus();

        return;
    }

    const suggestionList = document.querySelector('[data-customer-suggestions]');
    const customerOption = event.target.closest('[data-customer-option]');

    if (customerOption) {
        document.getElementById('customer-name').value = customerOption.dataset.name;
        document.getElementById('customer-phone').value = customerOption.dataset.phone;
        formatPhoneInput(document.getElementById('customer-phone'));
        document.getElementById('customer-email').value = customerOption.dataset.email || '';
        document.getElementById('customer-id').value = customerOption.dataset.customerId;
        document.querySelectorAll('[data-customer-detail-field]').forEach((field) => {
            field.readOnly = true;
        });
        document.querySelector('[data-existing-customer-state]')?.removeAttribute('hidden');
        customerOption.closest('dialog')?.close();
        suggestionList?.classList.add('hidden');
        document.getElementById('customer-name').setAttribute('aria-expanded', 'false');

        return;
    }

    if (!event.target.closest('#customer-name, [data-customer-suggestions]')) {
        suggestionList?.classList.add('hidden');
        document.getElementById('customer-name')?.setAttribute('aria-expanded', 'false');
    }

    const closeButton = event.target.closest('[data-close-record-modal], [data-modal-close]');

    const backButton = event.target.closest('[data-modal-back-target]');

    if (backButton) {
        const previousModal = document.getElementById(backButton.dataset.modalBackTarget);

        backButton.closest('dialog')?.close();

        if (previousModal instanceof HTMLDialogElement) {
            previousModal.showModal();
            previousModal.querySelector('[data-modal-close], [data-modal-back-target]')?.focus();
        }

        return;
    }

    if (closeButton) {
        closeButton.closest('dialog')?.close();

        return;
    }

    if (event.target instanceof HTMLDialogElement && event.target.matches('[data-record-details-modal], [data-modal-dialog]')) {
        event.target.close();

        return;
    }

    const button = event.target.closest('[data-record-details-button], [data-modal-trigger]');

    if (!button || button.disabled) {
        return;
    }

    const modal = document.getElementById(button.dataset.modalTarget);

    if (!modal || !(modal instanceof HTMLDialogElement)) {
        return;
    }

    document.querySelectorAll('dialog[open]').forEach((openModal) => {
        if (openModal !== modal) {
            openModal.close();
        }
    });

    if (button.matches('[data-modal-loading-trigger]')) {
        const spinner = button.querySelector('[data-loading-spinner]');

        button.disabled = true;
    button.dataset.loadingActive = 'true';
        button.setAttribute('aria-busy', 'true');
        spinner?.classList.remove('hidden');

        window.setTimeout(() => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            spinner?.classList.add('hidden');
        }, 400);
    }

    modal.showModal();

    if (button.matches('[data-customer-history-trigger]')) {
        const historyContainer = modal.querySelector('[data-customer-order-history]');

        if (historyContainer) {
            loadCustomerOrderHistory(historyContainer);
        }
    }

    (modal.querySelector('[data-pin-code-digit]') ?? modal.querySelector('[data-close-record-modal], [data-modal-close]'))?.focus();
});

document.addEventListener('input', (event) => {
    if (event.target.matches('[data-phone-format]')) {
        formatPhoneInput(event.target);
    }

    if (event.target.matches('#customer-name, #customer-phone')) {
        document.getElementById('customer-id').value = '';
    }

    if (event.target.matches('#customer-name')) {
        const search = event.target.value.trim().toLocaleLowerCase();
        const suggestionList = document.querySelector('[data-customer-suggestions]');
        const customers = document.querySelectorAll('#customer-picker [data-customer-option]');

        suggestionList.replaceChildren();

        if (search.length === 0) {
            suggestionList.classList.add('hidden');
            event.target.setAttribute('aria-expanded', 'false');

            return;
        }

        let matchCount = 0;

        customers.forEach((customer) => {
            if (!customer.dataset.name.toLocaleLowerCase().includes(search) || matchCount >= 8) {
                return;
            }

            const option = document.createElement('button');
            option.type = 'button';
            option.setAttribute('role', 'option');
            option.dataset.customerOption = '';
            option.dataset.customerId = customer.dataset.customerId;
            option.dataset.name = customer.dataset.name;
            option.dataset.phone = customer.dataset.phone;
            option.dataset.email = customer.dataset.email;
            option.className = 'block w-full rounded-md px-3 py-2 text-left transition-colors hover:bg-sky-50 focus-visible:bg-sky-50 focus-visible:outline-none';

            const name = document.createElement('span');
            name.className = 'block truncate text-sm font-semibold text-slate-800';
            name.textContent = customer.dataset.name;

            const phone = document.createElement('span');
            phone.className = 'mt-0.5 block text-xs text-slate-500';
            phone.textContent = customer.dataset.phone;

            option.append(name, phone);
            suggestionList.append(option);
            matchCount += 1;
        });

        suggestionList.classList.toggle('hidden', matchCount === 0);
        event.target.setAttribute('aria-expanded', matchCount > 0 ? 'true' : 'false');

        return;
    }

    if (!event.target.matches('[data-customer-search]')) {
        return;
    }

    const search = event.target.value.trim().toLocaleLowerCase();
    const options = event.target.closest('dialog').querySelectorAll('[data-customer-option]');
    let visibleOptions = 0;

    options.forEach((option) => {
        const matches = `${option.dataset.name} ${option.dataset.phone}`.toLocaleLowerCase().includes(search);
        option.classList.toggle('hidden', !matches);

        if (matches) {
            visibleOptions += 1;
        }
    });

    event.target.closest('dialog').querySelector('[data-customer-empty]')?.classList.toggle('hidden', visibleOptions > 0);
});

function getPinCodeInputs(container) {
    return Array.from(container.querySelectorAll('[data-pin-code-digit]'));
}

function syncPinCodeValue(container) {
    const value = getPinCodeInputs(container)
        .map((input) => input.value.replace(/\D/g, '').slice(-1))
        .join('');

    container.querySelector('[data-pin-code-value]').value = value;
}

document.addEventListener('input', (event) => {
    const input = event.target.closest('[data-pin-code-digit]');

    if (!input) {
        return;
    }

    const container = input.closest('[data-pin-code-input]');
    const inputs = getPinCodeInputs(container);
    const inputIndex = inputs.indexOf(input);
    const characters = input.value.replace(/\D/g, '');

    if (characters.length > 1) {
        characters.slice(0, inputs.length - inputIndex).split('').forEach((character, characterIndex) => {
            inputs[inputIndex + characterIndex].value = character;
        });

        syncPinCodeValue(container);
        inputs[Math.min(inputIndex + characters.length, inputs.length) - 1]?.focus();

        return;
    }

    input.value = characters.slice(-1);
    syncPinCodeValue(container);

    if (input.value !== '') {
        inputs[inputIndex + 1]?.focus();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        const mobileSidebar = document.querySelector('[data-mobile-sidebar][open]');

        if (mobileSidebar) {
            mobileSidebar.open = false;
            mobileSidebar.querySelector('summary')?.focus();

            return;
        }
    }

    const input = event.target.closest('[data-pin-code-digit]');

    if (!input) {
        return;
    }

    const inputs = getPinCodeInputs(input.closest('[data-pin-code-input]'));
    const inputIndex = inputs.indexOf(input);

    if (event.key === 'Backspace' && input.value === '') {
        const previousInput = inputs[inputIndex - 1];

        if (previousInput) {
            event.preventDefault();
            previousInput.value = '';
            syncPinCodeValue(input.closest('[data-pin-code-input]'));
            previousInput.focus();
        }
    } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        inputs[inputIndex - 1]?.focus();
    } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        inputs[inputIndex + 1]?.focus();
    }
});

document.addEventListener('focusin', (event) => {
    const input = event.target.closest('[data-pin-code-digit]');

    if (input) {
        input.select();
    }
});
document.addEventListener('paste', (event) => {
    const input = event.target.closest('[data-pin-code-digit]');

    if (!input) {
        return;
    }

    const container = input.closest('[data-pin-code-input]');
    const inputs = getPinCodeInputs(container);
    const inputIndex = inputs.indexOf(input);
    const characters = (event.clipboardData?.getData('text') ?? '').replace(/\D/g, '').slice(0, inputs.length - inputIndex);

    if (characters === '') {
        return;
    }

    event.preventDefault();
    characters.split('').forEach((character, characterIndex) => {
        inputs[inputIndex + characterIndex].value = character;
    });

    syncPinCodeValue(container);
    inputs[Math.min(inputIndex + characters.length, inputs.length) - 1]?.focus();
});

let profilePictureResizeHandler = null;

function normalizePriceUnit(input) {
    const originalValue = input.value;

    if (originalValue === '') {
        return;
    }

    const cursorPosition = input.selectionStart ?? originalValue.length;
    const normalizedValue = `/${originalValue.replaceAll('/', '')}`;

    if (normalizedValue === originalValue) {
        return;
    }

    input.value = normalizedValue;
    const nextCursorPosition = Math.max(
        1,
        Math.min(normalizedValue.length, cursorPosition + (originalValue.startsWith('/') ? 0 : 1)),
    );
    input.setSelectionRange(nextCursorPosition, nextCursorPosition);
}

document.addEventListener('input', (event) => {
    if (event.target instanceof HTMLInputElement && event.target.matches('[data-price-unit-input]')) {
        normalizePriceUnit(event.target);
    }
});

function initializePage() {
    if (profilePictureResizeHandler) {
        window.removeEventListener('resize', profilePictureResizeHandler);
        profilePictureResizeHandler = null;
    }

    document.querySelectorAll('[data-price-unit-input]').forEach(normalizePriceUnit);

    document.querySelectorAll('[data-dashboard-results]').forEach((container) => {
        loadDashboardResults(container);
    });

    document.querySelectorAll('[data-modal-open-on-load]').forEach((dialog) => {
    if (dialog instanceof HTMLDialogElement && !dialog.open) {
        dialog.showModal();
        dialog.querySelector('[data-pin-code-digit]')?.focus();
    }
});

    const profilePictureInput = document.querySelector('[data-profile-picture-input]');

const modalOrderForm = document.querySelector('[data-order-form]');

if (modalOrderForm) {
    const firstPhase = modalOrderForm.querySelector('[data-order-phase="1"]');
    const secondPhase = modalOrderForm.querySelector('[data-order-phase="2"]');
    const stepIndicators = modalOrderForm.querySelectorAll('[data-order-step-indicator]');
    const modal = document.querySelector('[data-order-service-dialog]');
    const typeInput = modalOrderForm.querySelector('[data-order-selected-type]');
    const serviceList = modalOrderForm.querySelector('[data-selected-services-list]');
    const emptyMessage = modalOrderForm.querySelector('[data-selected-services-empty]');
    const totalDisplay = modalOrderForm.querySelector('[data-order-total]');
    const amountPaidInput = modalOrderForm.querySelector('[name="amount_paid"]');
    const modalTypes = modal.querySelectorAll('[data-dialog-order-type]');
    const modalAddons = modal.querySelector('[data-order-modal-addons]');
    const modalAddonOptions = modal.querySelectorAll('[data-order-modal-addon]');
    const modalError = modal.querySelector('[data-order-modal-error]');
    const oldAddonInputs = firstPhase.querySelectorAll('[data-order-addon]:checked');
    const chosenServices = new Map();
    const oldSelectedType = typeInput.value || firstPhase.querySelector('[data-order-type-choice]:checked')?.value || '';
    const oldWeight = firstPhase.querySelector('[data-order-weight]')?.value || '';
    const oldLoads = firstPhase.querySelector('[data-order-loads]')?.value || '';
    let baseQuantity = oldSelectedType === 'Drop Off' ? oldWeight : oldSelectedType === 'Self Service' ? oldLoads : '';
    const baseQuantities = new Map();

    if (oldSelectedType) {
        baseQuantities.set(oldSelectedType, baseQuantity);
    }

    oldAddonInputs.forEach((checkbox) => {
        const option = modal.querySelector(`[data-order-modal-addon-input][value="${CSS.escape(checkbox.value)}"]`);

        if (option) {
            const oldQuantity = firstPhase.querySelector(`[data-order-addon-quantity][name="service_quantities[${CSS.escape(checkbox.value)}]"]`)?.value || '1';
            chosenServices.set(checkbox.value, oldQuantity);
        }
    });

    if (firstPhase) {
        firstPhase.remove();
    }

    secondPhase.hidden = false;
    modalOrderForm.querySelector('[data-order-back]')?.remove();
    modalOrderForm.querySelector('fieldset[disabled][hidden]')?.remove();
    modalOrderForm.querySelector('[name="laundry_amount"]')?.closest('label')?.remove();

    const formatMoney = (amount) => new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
    }).format(amount);
    const specialRequestPriceInput = modalOrderForm.querySelector('[data-special-request-price-display]');
    const specialRequestPriceValue = modalOrderForm.querySelector('[name="special_request_price"]');

    const updateSpecialRequestPrice = () => {
        if (!specialRequestPriceInput || !specialRequestPriceValue) {
            return;
        }

        const selectionStart = specialRequestPriceInput.selectionStart ?? specialRequestPriceInput.value.length;
        const charactersBeforeCursor = specialRequestPriceInput.value.slice(0, selectionStart).replace(/,/g, '').length;
        let rawValue = specialRequestPriceInput.value.replace(/,/g, '').replace(/[^\d.]/g, '');
        const decimalIndex = rawValue.indexOf('.');

        if (decimalIndex !== -1) {
            rawValue = `${rawValue.slice(0, decimalIndex + 1)}${rawValue.slice(decimalIndex + 1).replace(/\./g, '')}`;
        }

        let [integerPart, fractionalPart = ''] = rawValue.split('.');
        integerPart = integerPart.replace(/^0+(?=\d)/, '');
        fractionalPart = fractionalPart.slice(0, 2);

        if (Number(`${integerPart || 0}.${fractionalPart || 0}`) > 9999) {
            integerPart = '9999';
            fractionalPart = '00';
        }

        const hasDecimal = decimalIndex !== -1;
        const normalizedValue = `${integerPart}${hasDecimal ? `.${fractionalPart}` : ''}`;
        const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

        specialRequestPriceInput.value = `${formattedInteger}${hasDecimal ? `.${fractionalPart}` : ''}`;
        specialRequestPriceValue.value = normalizedValue;

        let cursorPosition = 0;
        let countedCharacters = 0;

        while (cursorPosition < specialRequestPriceInput.value.length && countedCharacters < charactersBeforeCursor) {
            if (specialRequestPriceInput.value[cursorPosition] !== ',') {
                countedCharacters += 1;
            }

            cursorPosition += 1;
        }

        specialRequestPriceInput.setSelectionRange(cursorPosition, cursorPosition);
        updateOrderTotal();
    };

    const updateProgress = (currentStep) => {
        stepIndicators.forEach((indicator) => {
            const isCurrent = indicator.dataset.orderStepIndicator === String(currentStep);

            if (isCurrent) {
                indicator.setAttribute('aria-current', 'step');
            } else {
                indicator.removeAttribute('aria-current');
            }

            indicator.classList.toggle('border-sky-300', isCurrent);
            indicator.classList.toggle('bg-sky-50', isCurrent);
            indicator.classList.toggle('font-semibold', isCurrent);
            indicator.classList.toggle('text-sky-800', isCurrent);
            indicator.classList.toggle('border-slate-200', !isCurrent);
            indicator.classList.toggle('bg-white', !isCurrent);
            indicator.classList.toggle('text-slate-500', !isCurrent);
        });
    };

    const updateOrderTotal = () => {
        const serviceTotal = Array.from(serviceList.querySelectorAll('[data-service-line-total]'))
            .reduce((total, line) => total + Number(line.dataset.serviceLineTotal), 0);
        const specialRequestPrice = Number(specialRequestPriceValue?.value || 0);

        const orderTotal = serviceTotal + specialRequestPrice;

        totalDisplay.textContent = formatMoney(orderTotal);
        amountPaidInput.max = orderTotal.toFixed(2);
        updateOrderEstimate();
    };

    const estimateBox = modalOrderForm.querySelector('[data-order-estimate]');

    const formatDuration = (minutes) => {
        const hours = Math.floor(minutes / 60);
        const rest = minutes % 60;

        return [hours ? `${hours} hr` : '', rest || !hours ? `${rest} min` : ''].filter(Boolean).join(' ');
    };

    function updateOrderEstimate() {
        if (!estimateBox) {
            return;
        }

        const weight = Number(serviceList.querySelector('input[name="weight"]')?.value || 0);

        if (typeInput.value !== 'Drop Off' || !(weight > 0)) {
            estimateBox.classList.add('hidden');

            return;
        }

        const minutes = Math.ceil(weight / Number(estimateBox.dataset.kilosPerBatch)) * Number(estimateBox.dataset.minutesPerBatch);
        const now = new Date();
        const queueEnd = estimateBox.dataset.queueEnd ? new Date(estimateBox.dataset.queueEnd) : null;
        const waiting = queueEnd && queueEnd > now;
        const start = waiting ? queueEnd : now;
        const ready = new Date(start.getTime() + minutes * 60000);
        const time = (date) => date.toLocaleTimeString('en-PH', { hour: 'numeric', minute: '2-digit' });

        estimateBox.querySelector('[data-order-estimate-duration]').textContent = formatDuration(minutes);
        estimateBox.querySelector('[data-order-estimate-ready]').textContent = time(ready);
        estimateBox.querySelector('[data-order-estimate-note]').textContent = waiting
            ? `Starts after the current queue finishes at ${time(start)}.`
            : 'No orders ahead. Starts as soon as the order is saved.';
        estimateBox.classList.remove('hidden');
    }

    const createSelectedServiceRow = ({ id, name, price, unit, quantity, quantityName, step = '1', minimum = '1', maximum = 999, fixedPrice = null, fixedLimit = null }) => {
        const row = document.createElement('div');
        row.className = 'rounded-lg border border-sky-100 p-3';
        row.dataset.selectedServiceId = id;

        const serviceInput = document.createElement('input');
        serviceInput.type = 'hidden';
        serviceInput.name = 'services[]';
        serviceInput.value = id;
        row.append(serviceInput);

        const heading = document.createElement('div');
        heading.className = 'flex items-start justify-between gap-3';

        const serviceName = document.createElement('span');
        serviceName.className = 'text-sm font-semibold text-slate-800';
        serviceName.textContent = name;

        const pricePerUnit = document.createElement('span');
        pricePerUnit.className = 'shrink-0 text-xs text-slate-500';
        pricePerUnit.textContent = fixedPrice === null
            ? `${formatMoney(price)} ${unit}`
            : `${formatMoney(price)}/kilo, ${formatMoney(fixedPrice)} up to ${fixedLimit} kg`;
        heading.append(serviceName, pricePerUnit);
        row.append(heading);

        const quantityArea = document.createElement('div');
        quantityArea.className = 'mt-3 flex items-center justify-between gap-3';

        const quantityLabel = document.createElement('label');
        quantityLabel.className = 'flex min-w-0 items-center gap-2 text-xs font-medium text-slate-600';
        quantityLabel.textContent = quantityName === 'weight'
            ? `Quantity (${unit.replace(/^\//, '')}, max 10)`
            : `Quantity (${unit.replace(/^\//, '')})`;

        const quantityInput = document.createElement('input');
        quantityInput.type = 'text';
        quantityInput.inputMode = step === '1' ? 'numeric' : 'decimal';
        quantityInput.maxLength = step === '1' ? String(maximum).length : String(maximum).length + 2;
        quantityInput.pattern = step === '1' ? '[0-9]*' : '[0-9]*\\.?[0-9]*';
        quantityInput.name = quantityName;
        quantityInput.value = Number(quantity) > 0 ? quantity : '';
        quantityInput.min = minimum;
        quantityInput.max = maximum;
        quantityInput.step = step;
        quantityInput.required = true;
        quantityInput.className = 'w-24 rounded-lg border border-sky-200 px-2.5 py-2 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-300';
        quantityLabel.append(quantityInput);

        const lineTotal = document.createElement('span');
        lineTotal.className = 'shrink-0 text-sm font-semibold text-slate-900';
        lineTotal.dataset.serviceLineTotal = '0';
        quantityArea.append(quantityLabel, lineTotal);
        row.append(quantityArea);

        const updateLineTotal = () => {
            const sanitizedValue = step === '1'
                ? quantityInput.value.replace(/\D/g, '').slice(0, String(maximum).length)
                : quantityInput.value.replace(/[^\d.]/g, '').replace(/(\..*)\./g, '$1').slice(0, String(maximum).length + 2);
            const numericValue = Number(sanitizedValue);
            quantityInput.value = sanitizedValue !== '' && Number.isFinite(numericValue) && numericValue > maximum
                ? String(maximum)
                : sanitizedValue;

            const quantity = Math.max(0, Number(quantityInput.value) || 0);
            const lineAmount = fixedPrice !== null && quantity > 0
                ? fixedPrice + Math.max(Math.floor(quantity) - fixedLimit, 0) * price
                : quantity * price;

            lineTotal.dataset.serviceLineTotal = String(lineAmount);
            lineTotal.textContent = formatMoney(lineAmount);
            updateOrderTotal();
        };

        quantityInput.addEventListener('input', updateLineTotal);
        updateLineTotal();

        return row;
    };

    const renderSelectedServices = () => {
        serviceList.querySelectorAll('[data-selected-service-id]').forEach((row) => row.remove());
        emptyMessage.classList.toggle('hidden', Boolean(typeInput.value));

        if (!typeInput.value) {
            updateOrderTotal();

            return;
        }

        const selectedType = Array.from(modalTypes).find((radio) => radio.value === typeInput.value);
        const typeId = selectedType.dataset.serviceId;
        const baseService = createSelectedServiceRow({
            id: typeId,
            name: typeInput.value,
            price: Number(selectedType.dataset.servicePrice),
            unit: selectedType.dataset.serviceUnit,
            quantity: baseQuantity,
            quantityName: typeInput.value === 'Drop Off' ? 'weight' : 'self_service_loads',
            step: typeInput.value === 'Drop Off' ? '0.1' : '1',
            minimum: typeInput.value === 'Drop Off' ? '0.1' : '1',
            maximum: typeInput.value === 'Drop Off' ? 10 : 100,
            fixedPrice: selectedType.dataset.serviceFixedPrice ? Number(selectedType.dataset.serviceFixedPrice) : null,
            fixedLimit: selectedType.dataset.serviceFixedLimit ? Number(selectedType.dataset.serviceFixedLimit) : null,
        });

        serviceList.prepend(baseService);

        chosenServices.forEach((quantity, serviceId) => {
            const option = modal.querySelector(`[data-order-modal-addon-input][value="${CSS.escape(serviceId)}"]`);

            if (!option || option.disabled) {
                return;
            }

            serviceList.append(createSelectedServiceRow({
                id: serviceId,
                name: option.dataset.serviceName,
                price: Number(option.dataset.servicePrice),
                unit: option.dataset.serviceUnit,
                quantity,
                quantityName: `service_quantities[${serviceId}]`,
                maximum: 999,
            }));
        });

        updateOrderTotal();
    };

    const refreshModalOptions = () => {
        const chosenType = modal.querySelector('[data-dialog-order-type]:checked')?.value || '';

        modalAddons.classList.toggle('hidden', !chosenType);
        modalAddonOptions.forEach((option) => {
            const checkbox = option.querySelector('[data-order-modal-addon-input]');
            const visible = ['All', 'Both'].includes(option.dataset.orderModalAddon) || option.dataset.orderModalAddon === chosenType;

            option.classList.toggle('hidden', !visible);
            checkbox.disabled = !visible;

            if (!visible) {
                checkbox.checked = false;
            }
        });
    };

    modalOrderForm.querySelector('[data-open-order-service-modal]')?.addEventListener('click', () => {
        modalTypes.forEach((radio) => {
            radio.checked = radio.value === typeInput.value;
        });
        modal.querySelectorAll('[data-order-modal-addon-input]').forEach((checkbox) => {
            checkbox.checked = chosenServices.has(checkbox.value);
        });
        modalError.classList.add('hidden');
        refreshModalOptions();
        modal.showModal();
    });

    modalTypes.forEach((radio) => radio.addEventListener('change', refreshModalOptions));
    modal.querySelector('[data-order-modal-cancel]')?.addEventListener('click', () => modal.close());
    modal.querySelector('[data-order-modal-done]')?.addEventListener('click', () => {
        const selectedType = modal.querySelector('[data-dialog-order-type]:checked');

        if (!selectedType) {
            modalError.textContent = 'Choose Drop Off or Self Service to continue.';
            modalError.classList.remove('hidden');

            return;
        }

        const existingQuantities = new Map();
        serviceList.querySelectorAll('[data-selected-service-id]').forEach((row) => {
            const quantityInput = row.querySelector('[name^="service_quantities["]');

            if (quantityInput) {
                existingQuantities.set(row.dataset.selectedServiceId, quantityInput.value);
            }
        });
        const currentBaseQuantity = serviceList.querySelector('[name="weight"], [name="self_service_loads"]')?.value;
        if (typeInput.value && currentBaseQuantity) {
            baseQuantities.set(typeInput.value, currentBaseQuantity);
        }
        baseQuantity = baseQuantities.get(selectedType.value) ?? (selectedType.value === 'Drop Off' ? oldWeight : oldLoads);
        typeInput.value = selectedType.value;
        chosenServices.clear();
        modal.querySelectorAll('[data-order-modal-addon-input]:checked:not(:disabled)').forEach((checkbox) => {
            chosenServices.set(checkbox.value, existingQuantities.get(checkbox.value) || '1');
        });
        renderSelectedServices();
        updateProgress(2);
        modal.close();
    });
    specialRequestPriceInput?.addEventListener('input', updateSpecialRequestPrice);

    updateSpecialRequestPrice();

    if (oldSelectedType) {
        typeInput.value = oldSelectedType;
        renderSelectedServices();
        updateProgress(2);
    } else {
        updateOrderTotal();
        updateProgress(1);
    }
}

const orderForm = document.querySelector('[data-order-phase="1"]')?.closest('form');

if (orderForm && !document.querySelector('[data-order-service-dialog]')) {
    const phaseOne = orderForm.querySelector('[data-order-phase="1"]');
    const phaseTwo = orderForm.querySelector('[data-order-phase="2"]');
    const typeChoices = orderForm.querySelectorAll('[data-order-type-choice]');
    const typeFields = orderForm.querySelectorAll('[data-order-type-fields]');
    const addonsFieldset = orderForm.querySelector('[data-order-addons]');
    const addonOptions = orderForm.querySelectorAll('[data-order-addon-option]');
    const baseServices = orderForm.querySelectorAll('[data-order-base-service]');
    const weightInput = orderForm.querySelector('[data-order-weight]');
    const loadsInput = orderForm.querySelector('[data-order-loads]');
    const summary = orderForm.querySelector('[data-order-options-summary]');
    const stepIndicators = orderForm.querySelectorAll('[data-order-step-indicator]');
    const laundryAmountInput = orderForm.querySelector('[name="laundry_amount"]');

    if (laundryAmountInput) {
        laundryAmountInput.closest('label')?.remove();
    }

    const selectedType = () => orderForm.querySelector('[data-order-type-choice]:checked')?.value ?? '';

    const refreshOrderServices = () => {
        const orderType = selectedType();

        typeFields.forEach((fields) => fields.classList.toggle('hidden', fields.dataset.orderTypeFields !== orderType));
        weightInput.disabled = orderType !== 'Drop Off';
        weightInput.required = orderType === 'Drop Off';
        loadsInput.disabled = orderType !== 'Self Service';
        loadsInput.required = orderType === 'Self Service';
        addonsFieldset.disabled = orderType === '';
        addonsFieldset.classList.toggle('hidden', orderType === '');

        addonOptions.forEach((option) => {
            const isAvailable = ['All', 'Both'].includes(option.dataset.orderAddonOption) || option.dataset.orderAddonOption === orderType;
            const checkbox = option.querySelector('[data-order-addon]');
            const quantityLabel = option.querySelector('[data-order-addon-quantity-label]');
            const quantityInput = option.querySelector('[data-order-addon-quantity]');

            option.classList.toggle('hidden', !isAvailable);
            checkbox.disabled = !orderType || !isAvailable;
            quantityLabel.classList.toggle('hidden', !checkbox.checked || !isAvailable);
            quantityInput.disabled = !checkbox.checked || !isAvailable;
            quantityInput.required = checkbox.checked && isAvailable;
        });

        baseServices.forEach((service) => {
            service.disabled = service.dataset.orderBaseService !== orderType;
        });

        const selectedAddons = Array.from(orderForm.querySelectorAll('[data-order-addon]:checked'), (checkbox) => checkbox.closest('div').querySelector('label').textContent.trim().split(' (')[0]);
        summary.textContent = orderType ? [orderType, ...selectedAddons].join(' · ') : 'Choose service options in phase 1.';
    };

    const showPhase = (phase) => {
        const isFirstPhase = phase === 1;

        phaseOne.hidden = !isFirstPhase;
        phaseTwo.hidden = isFirstPhase;

        const visiblePhase = isFirstPhase ? phaseOne : phaseTwo;

        visiblePhase.querySelectorAll('.card-entry-animation').forEach((card, index) => {
            card.classList.remove('card-entry-animation');
            card.style.animationDelay = `${index * 55}ms`;
            window.requestAnimationFrame(() => card.classList.add('card-entry-animation'));
        });
        stepIndicators.forEach((indicator) => {
            const isCurrent = indicator.dataset.orderStepIndicator === String(phase);

            if (isCurrent) {
                indicator.setAttribute('aria-current', 'step');
            } else {
                indicator.removeAttribute('aria-current');
            }
        });

        if (!isFirstPhase) {
            orderForm.querySelector('#customer-name')?.focus();
        }
    };

    typeChoices.forEach((choice) => choice.addEventListener('change', refreshOrderServices));
    orderForm.querySelectorAll('[data-order-addon]').forEach((checkbox) => checkbox.addEventListener('change', refreshOrderServices));
    orderForm.querySelector('[data-order-next]')?.addEventListener('click', () => {
        const requiredFields = phaseOne.querySelectorAll(':required');

        for (const field of requiredFields) {
            if (!field.reportValidity()) {
                return;
            }
        }

        showPhase(2);
    });
    orderForm.querySelector('[data-order-back]')?.addEventListener('click', () => showPhase(1));

    refreshOrderServices();
}

if (profilePictureInput) {
    const profilePictureError = document.querySelector('[data-profile-picture-error]');
    const profilePicturePreview = document.querySelector('[data-profile-picture-preview]');
    const profilePictureInitials = document.querySelector('[data-profile-picture-initials]');
    const cropper = document.querySelector('[data-profile-picture-cropper]');
    const cropFrame = document.querySelector('[data-profile-picture-crop-frame]');
    const cropImage = document.querySelector('[data-profile-picture-crop-image]');
    const cropCircle = document.querySelector('[data-profile-picture-crop-circle]');
    const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    let selectedImageUrl = null;
    let croppedPreviewUrl = null;
    let originalPreviewUrl = profilePicturePreview?.getAttribute('src') ?? null;
    let cropScale = 1;
    let cropLeft = 0;
    let cropTop = 0;
    let cropDiameter = 0;
    let circleLeft = 0;
    let circleTop = 0;
    let dragStart = null;

    const showProfilePictureError = (message) => {
        profilePictureError.textContent = message;
        profilePictureError.classList.remove('hidden');
    };

    const clearProfilePictureError = () => {
        profilePictureError.textContent = '';
        profilePictureError.classList.add('hidden');
    };

    const resetProfilePicturePreview = () => {
        if (selectedImageUrl) {
            URL.revokeObjectURL(selectedImageUrl);
            selectedImageUrl = null;
        }

        if (croppedPreviewUrl) {
            URL.revokeObjectURL(croppedPreviewUrl);
            croppedPreviewUrl = null;
        }

        if (originalPreviewUrl) {
            profilePicturePreview.src = originalPreviewUrl;
            profilePicturePreview.classList.remove('hidden');
            profilePictureInitials?.classList.add('hidden');
        } else {
            profilePicturePreview.removeAttribute('src');
            profilePicturePreview.classList.add('hidden');
            profilePictureInitials?.classList.remove('hidden');
        }
    };

    const discardPendingCrop = () => {
        profilePictureInput.value = '';

        if (cropper.open) {
            cropper.close();
        }

        resetProfilePicturePreview();
        clearProfilePictureError();
    };

    const positionCropImage = (center = false) => {
        const frameWidth = cropFrame.clientWidth;
        const frameHeight = cropFrame.clientHeight;
        const imageWidth = cropImage.naturalWidth * cropScale;
        const imageHeight = cropImage.naturalHeight * cropScale;
        const minimumLeft = frameWidth - imageWidth;
        const minimumTop = frameHeight - imageHeight;

        if (center) {
            cropLeft = (frameWidth - imageWidth) / 2;
            cropTop = (frameHeight - imageHeight) / 2;
        }

        cropLeft = Math.min(0, Math.max(minimumLeft, cropLeft));
        cropTop = Math.min(0, Math.max(minimumTop, cropTop));
        cropImage.style.width = imageWidth + 'px';
        cropImage.style.height = imageHeight + 'px';
        cropImage.style.left = cropLeft + 'px';
        cropImage.style.top = cropTop + 'px';
    };

    const positionCropCircle = (center = false) => {
        const frameWidth = cropFrame.clientWidth;
        const frameHeight = cropFrame.clientHeight;
        const minimumFrameSide = Math.min(frameWidth, frameHeight);

        cropDiameter = Math.min(minimumFrameSide * 0.98, Math.max(minimumFrameSide * 0.35, cropDiameter));

        if (center) {
            circleLeft = (frameWidth - cropDiameter) / 2;
            circleTop = (frameHeight - cropDiameter) / 2;
        }

        circleLeft = Math.min(frameWidth - cropDiameter, Math.max(0, circleLeft));
        circleTop = Math.min(frameHeight - cropDiameter, Math.max(0, circleTop));
        cropCircle.style.width = cropDiameter + 'px';
        cropCircle.style.height = cropDiameter + 'px';
        cropCircle.style.left = circleLeft + 'px';
        cropCircle.style.top = circleTop + 'px';
    };

    const updateCropScale = (center = false) => {
        const frameWidth = cropFrame.clientWidth;
        const frameHeight = cropFrame.clientHeight;

        cropDiameter = Math.min(frameWidth, frameHeight) * 0.92;
        positionCropCircle(true);
        const coverScale = Math.max(frameWidth / cropImage.naturalWidth, frameHeight / cropImage.naturalHeight);

        cropScale = coverScale;
        positionCropImage(center);
    };

    profilePictureInput.addEventListener('change', () => {
        const file = profilePictureInput.files?.[0];

        clearProfilePictureError();

        if (!file) {
            return;
        }

        const extension = file.name.split('.').pop()?.toLowerCase();

        if (!allowedExtensions.includes(extension) || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            profilePictureInput.value = '';
            if (cropper.open) {
                cropper.close();
            }
            resetProfilePicturePreview();
            showProfilePictureError('That file type is not allowed. Choose a JPG, PNG, or WebP image.');

            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            profilePictureInput.value = '';
            if (cropper.open) {
                cropper.close();
            }
            resetProfilePicturePreview();
            showProfilePictureError('The picture is larger than 2 MB. Choose a smaller image.');

            return;
        }

        if (selectedImageUrl) {
            URL.revokeObjectURL(selectedImageUrl);
        }

        selectedImageUrl = URL.createObjectURL(file);
        cropImage.onload = () => {
            cropper.showModal();
            updateCropScale(true);
            cropFrame.focus();
        };
        cropImage.src = selectedImageUrl;
    });

    cropFrame.addEventListener('pointerdown', (event) => {
        if (event.target.closest('[data-profile-picture-crop-circle]')) {
            return;
        }

        dragStart = {
            mode: 'image',
            pointerId: event.pointerId,
            x: event.clientX,
            y: event.clientY,
            left: cropLeft,
            top: cropTop,
        };

        cropFrame.setPointerCapture(event.pointerId);
    });

    cropFrame.addEventListener('pointermove', (event) => {
        if (!dragStart || dragStart.pointerId !== event.pointerId) {
            return;
        }

        const horizontalMovement = event.clientX - dragStart.x;
        const verticalMovement = event.clientY - dragStart.y;

        if (dragStart.mode === 'image') {
            cropLeft = dragStart.left + horizontalMovement;
            cropTop = dragStart.top + verticalMovement;
            positionCropImage();
        } else if (dragStart.mode === 'circle') {
            circleLeft = dragStart.left + horizontalMovement;
            circleTop = dragStart.top + verticalMovement;
            positionCropCircle();
        } else {
            const minimumFrameSide = Math.min(cropFrame.clientWidth, cropFrame.clientHeight);
            const corner = dragStart.corner.split('-');
            const horizontalDirection = corner[1] === 'right' ? 1 : -1;
            const verticalDirection = corner[0] === 'bottom' ? 1 : -1;
            const diameterChange = (horizontalDirection * horizontalMovement + verticalDirection * verticalMovement) / 2;
            const centerX = dragStart.left + dragStart.diameter / 2;
            const centerY = dragStart.top + dragStart.diameter / 2;

            cropDiameter = dragStart.diameter + diameterChange;
            positionCropCircle();
            circleLeft = centerX - cropDiameter / 2;
            circleTop = centerY - cropDiameter / 2;
            positionCropCircle();
        }
    });

    cropFrame.addEventListener('pointerup', () => {
        dragStart = null;
    });

    cropFrame.addEventListener('pointercancel', () => {
        dragStart = null;
    });

    cropCircle.addEventListener('pointerdown', (event) => {
        event.stopPropagation();

        const resizeHandle = event.target.closest('[data-profile-picture-crop-resize]');

        dragStart = {
            mode: resizeHandle ? 'resize' : 'circle',
            corner: resizeHandle?.dataset.profilePictureCropResize,
            pointerId: event.pointerId,
            x: event.clientX,
            y: event.clientY,
            left: circleLeft,
            top: circleTop,
            diameter: cropDiameter,
        };

        cropFrame.setPointerCapture(event.pointerId);
    });

    cropCircle.addEventListener('keydown', (event) => {
        const movement = event.shiftKey ? 8 : 12;

        if (event.shiftKey && ['ArrowLeft', 'ArrowDown'].includes(event.key)) {
            cropDiameter -= movement;
        } else if (event.shiftKey && ['ArrowRight', 'ArrowUp'].includes(event.key)) {
            cropDiameter += movement;
        } else if (event.key === 'ArrowLeft') {
            circleLeft -= movement;
        } else if (event.key === 'ArrowRight') {
            circleLeft += movement;
        } else if (event.key === 'ArrowUp') {
            circleTop -= movement;
        } else if (event.key === 'ArrowDown') {
            circleTop += movement;
        } else {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        positionCropCircle();
    });

    cropFrame.addEventListener('keydown', (event) => {
        const movement = event.shiftKey ? 25 : 8;

        if (event.key === 'ArrowLeft') {
            cropLeft -= movement;
        } else if (event.key === 'ArrowRight') {
            cropLeft += movement;
        } else if (event.key === 'ArrowUp') {
            cropTop -= movement;
        } else if (event.key === 'ArrowDown') {
            cropTop += movement;
        } else {
            return;
        }

        event.preventDefault();
        positionCropImage();
    });

    document.querySelector('[data-profile-picture-crop]')?.addEventListener('click', () => {
        const sourceX = (circleLeft - cropLeft) / cropScale;
        const sourceY = (circleTop - cropTop) / cropScale;
        const sourceSize = cropDiameter / cropScale;
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');
        const sourceFile = profilePictureInput.files?.[0];

        if (!context || !sourceFile) {
            showProfilePictureError('The crop could not be created. Please choose the picture again.');

            return;
        }

        canvas.width = 512;
        canvas.height = 512;

        if (sourceFile.type === 'image/jpeg') {
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, canvas.width, canvas.height);
        }

        context.drawImage(cropImage, sourceX, sourceY, sourceSize, sourceSize, 0, 0, canvas.width, canvas.height);
        canvas.toBlob((blob) => {
            if (!blob) {
                showProfilePictureError('The crop could not be created. Please try again.');

                return;
            }

            const extension = sourceFile.name.split('.').pop().toLowerCase();
            const croppedFile = new File([blob], 'profile-picture.' + extension, {
                type: sourceFile.type,
                lastModified: Date.now(),
            });
            const transfer = new DataTransfer();

            transfer.items.add(croppedFile);
            profilePictureInput.files = transfer.files;
            if (croppedPreviewUrl) {
                URL.revokeObjectURL(croppedPreviewUrl);
            }

            croppedPreviewUrl = URL.createObjectURL(blob);
            profilePicturePreview.src = croppedPreviewUrl;
            profilePicturePreview.classList.remove('hidden');
            profilePictureInitials?.classList.add('hidden');
            cropper.close();
            clearProfilePictureError();
        }, sourceFile.type, 0.92);
    });

    document.querySelector('[data-profile-picture-cancel]')?.addEventListener('click', discardPendingCrop);

    cropper.addEventListener('cancel', (event) => {
        event.preventDefault();
        discardPendingCrop();
    });

    cropper.addEventListener('click', (event) => {
        if (event.target === cropper) {
            discardPendingCrop();
        }
    });

    profilePictureResizeHandler = () => {
        if (cropper.open && cropImage.complete) {
            cropDiameter = Math.min(cropFrame.clientWidth, cropFrame.clientHeight) * 0.92;
            updateCropScale(true);
        }
    };
    window.addEventListener('resize', profilePictureResizeHandler);
}

}

initializePage();
document.addEventListener('htmx:afterSwap', initializePage);


const estimateLabels = document.querySelectorAll('[data-estimate-end]');

if (estimateLabels.length) {
    const refreshEstimates = () => {
        const now = Date.now();

        estimateLabels.forEach((label) => {
            const target = label.querySelector('[data-estimate-countdown]');
            const end = new Date(label.dataset.estimateEnd).getTime();
            const start = new Date(label.dataset.estimateStart).getTime();
            const minutesLeft = Math.ceil((end - now) / 60000);
            const format = (minutes) => {
                const hours = Math.floor(minutes / 60);
                const rest = minutes % 60;

                return [hours ? `${hours} hr` : '', rest || !hours ? `${rest} min` : ''].filter(Boolean).join(' ');
            };

            target.textContent = now < start
                ? `Queued · starts in ${format(Math.ceil((start - now) / 60000))}`
                : minutesLeft > 0 ? `${format(minutesLeft)} left` : 'Should be done, check the machine';
        });
    };

    refreshEstimates();
    window.setInterval(refreshEstimates, 30000);
}
