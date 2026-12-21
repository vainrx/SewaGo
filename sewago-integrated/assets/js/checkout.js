/* assets/js/checkout.js — step navigation, validation, and submission. Needs order-summary.js loaded first. */
(function () {
  const form = document.getElementById('checkout-form');
  const steps = [...form.querySelectorAll('.step[data-step]')].filter((s) => s.dataset.step !== 'done');
  const dots = [...document.querySelectorAll('[data-dot]')];
  const payBtn = document.getElementById('pay-btn');
  let current = 0;

  const val = (name) => (form.elements[name] && form.elements[name].value || '').trim();
  const checked = (name) => { const r = form.querySelector(`input[name="${name}"]:checked`); return r ? r.value : ''; };
  const labels = { tng: "Touch 'n Go eWallet", fpx: 'Online banking (FPX)', card: 'Credit / debit card', grab: 'GrabPay' };
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function show(i) {
    current = i;
    steps.forEach((s, n) => s.classList.toggle('active', n === i));
    dots.forEach((d, n) => {
      d.classList.toggle('active', n === i);
      d.classList.toggle('done', n < i);
    });
    if (i === 3) fillReview();
    window.scrollTo({ top: 0 });
  }

  function showError(step, msg) {
    const el = steps[step].querySelector('.error');
    if (!el) return;
    el.textContent = msg;
    el.hidden = !msg;
  }

  function validate(step) {
    showError(step, '');

    // Step 0 = Delivery or pickup
    if (step === 0) {
      if (!SewagoOrder.hasBooking()) {
        showError(0, 'Booking details are still loading or could not be loaded. Please refresh and try again.');
        return false;
      }

      if (
        checked('fulfilment') === 'delivery' &&
        !val('address')
      ) {
        showError(0, 'Enter the delivery address.');
        return false;
      }
    }

    // Booking Summary requires no additional validation.
    return true;
  }

  function fillReview() {
    const b = SewagoOrder.booking();
    const delivery = checked('fulfilment') === 'delivery';
    const pay = checked('payment');
    const rows = [
      ['Vehicle', b.vehicle],
      ['Contact', `${b.full_name} · ${b.phone}`],
      ['Method', delivery ? 'Delivery' : 'Pickup'],
      [delivery ? 'Deliver to' : 'Pickup at', delivery ? val('address') : b.location],
      ['Time', checked('slot')],
      ['Payment', pay === 'cash' ? (delivery ? 'Cash on delivery' : 'Pay at pickup') : labels[pay]],
    ];
    form.querySelector('[data-review]').innerHTML = rows
      .map(([k, v]) => `<p><span>${esc(k)}</span><span>${esc(v)}</span></p>`).join('');
    updatePayLabel();
  }

  function updatePayLabel() {
    const t = SewagoOrder.totals();
    payBtn.textContent = (checked('payment') === 'cash' ? 'Confirm booking' : 'Pay') + ' · ' + SewagoOrder.money(t.total);
  }

  function onFulfilmentChange() {
    const delivery = checked('fulfilment') === 'delivery';
    form.querySelector('[data-panel="delivery"]').hidden = !delivery;
    form.querySelector('[data-panel="pickup"]').hidden = delivery;
    form.querySelector('[data-slot-title]').textContent = delivery ? 'Delivery time' : 'Pickup time';
    form.querySelector('[data-cash-name]').textContent = delivery ? 'Cash on delivery' : 'Pay at pickup';
    form.querySelector('[data-cash-sub]').textContent = delivery ? 'Pay our driver on arrival' : 'Pay at the counter';
    SewagoOrder.setMode(delivery ? 'delivery' : 'pickup');
  }

  form.addEventListener('click', (e) => {
    if (e.target.closest('[data-next]') && validate(current)) show(Math.min(current + 1, steps.length - 1));
    if (e.target.closest('[data-prev]')) show(Math.max(current - 1, 0));
  });
  form.addEventListener('change', (e) => {
    if (e.target.name === 'fulfilment') onFulfilmentChange();
    if (e.target.name === 'payment') updatePayLabel();
  });
  document.addEventListener('sewago:summary', () => { if (current === 3) updatePayLabel(); });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!validate(0)) { show(0); return; }
    payBtn.disabled = true;
    showError(3, '');
    try {
      const res = await fetch('api/place_order.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({
          booking_id: Number(document.querySelector('meta[name="booking-id"]').content),
          fulfilment: checked('fulfilment'),
          slot: checked('slot'),
          payment: checked('payment'),
          address: val('address'),
          note: val('note'),
        }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Something went wrong.');

      window.location.href = data.redirect;   // gateway.php (online) or payment_complete.php (cash)
    } catch (err) {
      showError(3, err.message);
      payBtn.disabled = false;
    }
  });

  show(0);
})();
