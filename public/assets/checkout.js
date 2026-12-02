const dialog = document.querySelector('.checkout-dialog');
const form = document.querySelector('#checkout-form');
const submit = document.querySelector('#checkout-submit');
const error = document.querySelector('#quote-error');
const address = document.querySelector('#address-field');
const money = new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 2, minimumFractionDigits: 0 });
const monetary = new Set(['subtotal', 'promo_discount', 'delivery_cost', 'total']);
let generation = 0;
let timer;

if (typeof dialog.showModal === 'function') {
    dialog.removeAttribute('open');
    dialog.showModal();
}
dialog.addEventListener('cancel', (event) => {
    event.preventDefault();
    window.location.href = dialog.querySelector('a').href;
});

async function fetchQuote(version) {
    const data = Object.fromEntries(new FormData(form));
    try {
        const response = await fetch(form.dataset.quoteUrl, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': data._token },
            body: JSON.stringify({ promo: data.promo, points: data.points, delivery_method: data.delivery_method }),
        });
        const quote = await response.json();
        if (version !== generation) return;
        if (!response.ok) throw new Error(quote.message || 'Расчёт недоступен. Обновите страницу.');
        form.querySelectorAll('[data-value]').forEach((value) => {
            const key = value.dataset.value;
            value.textContent = monetary.has(key) ? money.format(quote[key] / 100) : quote[key];
        });
        form.elements.fingerprint.value = quote.fingerprint;
        error.textContent = '';
        submit.disabled = false;
    } catch (problem) {
        if (version !== generation) return;
        form.querySelectorAll('[data-value]').forEach((value) => { value.textContent = '—'; });
        error.textContent = problem.message;
    }
}

function scheduleQuote(delay) {
    generation += 1;
    const version = generation;
    submit.disabled = true;
    form.elements.fingerprint.value = '';
    address.hidden = form.elements.delivery_method.value !== 'courier';
    form.elements.delivery_address.required = !address.hidden;
    clearTimeout(timer);
    timer = setTimeout(() => fetchQuote(version), delay);
}

form.addEventListener('input', (event) => {
    if (['promo', 'points', 'delivery_method'].includes(event.target.name)) scheduleQuote(220);
});
form.addEventListener('submit', () => { submit.disabled = true; });
scheduleQuote(0);
