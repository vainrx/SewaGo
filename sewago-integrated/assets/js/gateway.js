/* assets/js/gateway.js — simulates the connection to the bank, then lets the customer submit the payment. */
(function () {
  const lines = ['Connecting securely…', 'Contacting your bank…', 'Waiting for approval…'];
  const status = document.getElementById('gw-status');
  const spinner = document.getElementById('gw-spinner');
  const bar = document.getElementById('gw-bar');
  const btn = document.getElementById('gw-confirm');
  const err = document.getElementById('gw-error');
  let i = 0;

  const timer = setInterval(() => {
    i += 1;
    if (i < lines.length) status.textContent = lines[i];
  }, 1400);

  setTimeout(() => {
    clearInterval(timer);
    spinner.hidden = true;
    bar.hidden = true;
    status.textContent = 'Approved by your bank. Submit to complete your payment.';
    btn.hidden = false;
    btn.focus();
  }, 4500);

  btn.addEventListener('click', async () => {
    btn.disabled = true;
    err.hidden = true;
    try {
      const res = await fetch('api/confirm_payment.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({ booking_id: Number(document.querySelector('meta[name="booking-id"]').content) }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Something went wrong.');
      window.location.href = data.redirect;
    } catch (e) {
      err.textContent = e.message;
      err.hidden = false;
      btn.disabled = false;
    }
  });
})();
