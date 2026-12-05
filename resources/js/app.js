import './bootstrap';

const on = (selector, event, handler) =>
    document.addEventListener(event, (e) => {
        const target = e.target.closest(selector);
        if (target) handler(e, target);
    });

// Show / hide password fields.
on('[data-password-toggle]', 'click', (_e, button) => {
    const input = document.querySelector(button.dataset.passwordToggle);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    button.querySelector('i')?.classList.toggle('fa-eye-slash', input.type === 'text');
});

// Generic visibility toggle (mobile navigation).
on('[data-toggle]', 'click', (_e, button) => {
    document.querySelector(button.dataset.toggle)?.classList.toggle('hidden');
});

// Sign-in role tabs only change the email hint; one login serves every role.
on('[data-tabs] [role="tab"]', 'click', (_e, tab) => {
    tab.parentElement.querySelectorAll('[role="tab"]').forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
    const email = document.querySelector('[data-tab-placeholder]');
    if (email) email.placeholder = tab.dataset.placeholder;
});

// Order form: add another material line.
on('[data-add-material]', 'click', () => {
    const rows = document.querySelector('[data-material-rows]');
    const last = rows?.querySelector('[data-material-row]:last-child');
    if (!last) return;
    const index = rows.querySelectorAll('[data-material-row]').length;
    const clone = last.cloneNode(true);
    clone.querySelectorAll('select, input').forEach((field) => {
        field.name = field.name.replace(/materials\[\d+\]/, `materials[${index}]`);
        field.value = '';
    });
    rows.appendChild(clone);
    clone.querySelector('select')?.focus();
});

// Invoice form: suggest an amount from the order's contract and the invoice type.
const suggestInvoiceAmount = () => {
    const form = document.querySelector('[data-invoice-form]');
    if (!form) return;
    const option = form.querySelector('[data-invoice-order]').selectedOptions[0];
    const amount = form.querySelector('[data-invoice-amount]');
    if (!option?.dataset.contract || amount.dataset.touched) return;
    const contract = Number(option.dataset.contract);
    const remaining = Number(option.dataset.remaining);
    const type = form.querySelector('[data-invoice-type]').value;
    const suggested = type === 'deposit' ? Math.min(contract / 2, remaining) : remaining;
    amount.value = suggested.toFixed(2);
};
on('[data-invoice-order], [data-invoice-type]', 'change', suggestInvoiceAmount);
on('[data-invoice-amount]', 'input', (_e, input) => (input.dataset.touched = '1'));
document.addEventListener('DOMContentLoaded', () => {
    const amount = document.querySelector('[data-invoice-amount]');
    if (amount && !amount.value) suggestInvoiceAmount();
});

// Login page test accounts: clicking one fills the sign-in form.
on('[data-demo-login]', 'click', (_e, btn) => {
    const form = document.querySelector('form[action$="/login"]');
    if (!form) return;
    form.querySelector('[name="email"]').value = btn.dataset.demoLogin;
    form.querySelector('[name="password"]').value = btn.dataset.demoPassword;
    form.querySelector('[type="submit"]').focus();
});
