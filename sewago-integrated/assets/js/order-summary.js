/* assets/js/order-summary.js
 * Loads the booking from api/booking.php and renders it into every [data-order-summary] element.
 *   data-order-summary="full"   -> booking details + totals
 *   data-order-summary="totals" -> totals only
 * Exposes window.SewagoOrder for other scripts (checkout.js). */
(function () {
  const state = { booking: null, fees: { delivery: 0, service: 0 }, mode: 'delivery', ready: false };

  const money = (n) => 'RM ' + n.toFixed(2);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => (
    { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
  ));
  const day = (s) => new Date(s + 'T00:00:00').toLocaleDateString('en-MY', { day: 'numeric', month: 'short', year: 'numeric' });

  function totals() {
    const subtotal = state.booking ? state.booking.total : 0;
    const delivery = state.mode === 'delivery' ? state.fees.delivery : 0;
    const service = state.fees.service;
    return { subtotal, delivery, service, total: subtotal + delivery + service };
  }

  function render() {
    if (!state.ready) return;
    const t = totals();
    const b = state.booking;
    document.querySelectorAll('[data-order-summary]').forEach((el) => {
      const details = el.dataset.orderSummary === 'full'
        ? `<div class="os-item">
             <div class="os-name">
               <span>${esc(b.vehicle)}</span>
               <small>${esc(day(b.start_date))} → ${esc(day(b.end_date))}</small>
               <small>${esc(b.location)}</small>
             </div>
           </div>`
        : '';
      el.innerHTML = `${details}
        <div class="os-row"><span>Rental total</span><span>${money(t.subtotal)}</span></div>
        <div class="os-row"><span>${state.mode === 'delivery' ? 'Delivery fee' : 'Pickup'}</span><span>${state.mode === 'delivery' ? money(t.delivery) : 'Free'}</span></div>
        <div class="os-row"><span>Service fee</span><span>${money(t.service)}</span></div>
        <div class="os-row os-total"><span>Total</span><span>${money(t.total)}</span></div>`;
    });
    document.dispatchEvent(new CustomEvent('sewago:summary', { detail: t }));
  }

  async function load() {
    const id = document.querySelector('meta[name="booking-id"]').content;
    try {
      const res = await fetch('api/booking.php?booking_id=' + encodeURIComponent(id), { credentials: 'same-origin' });
      if (!res.ok) throw new Error('Booking request failed');
      const data = await res.json();
      state.booking = data.booking;
      state.fees = data.fees;
    } catch (e) {
      document.querySelectorAll('[data-order-summary]').forEach((el) => {
        el.innerHTML = '<p class="os-empty">Could not load your booking. Refresh and try again.</p>';
      });
      return;
    }
    state.ready = true;
    render();
  }

  window.SewagoOrder = {
    load,
    totals,
    setMode(mode) { state.mode = mode; render(); },
    hasBooking: () => state.ready && !!state.booking,
    booking: () => state.booking,
    money,
  };

  document.addEventListener('DOMContentLoaded', load);
})();
