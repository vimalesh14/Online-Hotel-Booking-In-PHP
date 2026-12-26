/**
 * Villa Kaveri — Front-end Interactions
 * Handles mobile navigation, live stay totals, room tier highlighting,
 * booking tabs, FAQ accordions, and subtle client-side form checks.
 */
(function () {
  'use strict';

  function formatMoney(amount) {
    return '₹' + Number(amount).toLocaleString('en-IN', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
  }

  function nightsBetween(inStr, outStr) {
    if (!inStr || !outStr) return 0;
    const d1 = new Date(inStr + 'T00:00:00');
    const d2 = new Date(outStr + 'T00:00:00');
    if (Number.isNaN(d1.getTime()) || Number.isNaN(d2.getTime()) || d2 <= d1) return 0;
    return Math.round((d2 - d1) / 86400000);
  }

  document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Navigation Toggle
    const header = document.querySelector('.site-header');
    const toggle = document.querySelector('.nav-toggle');
    if (header && toggle) {
      toggle.addEventListener('click', () => {
        const isOpen = header.classList.toggle('is-menu-open');
        toggle.setAttribute('aria-expanded', String(isOpen));
      });
    }

    // 2. FAQ Accordions
    document.querySelectorAll('.faq-question').forEach((btn) => {
      btn.addEventListener('click', () => {
        const item = btn.closest('.faq-item');
        if (!item) return;
        const expanded = item.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', String(expanded));
      });
    });

    // 3. Booking Tabs (New Reservation / Lookup Existing)
    const tabButtons = document.querySelectorAll('[data-tab-target]');
    const tabPanels = document.querySelectorAll('[data-tab-panel]');
    tabButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = btn.dataset.tabTarget;
        tabButtons.forEach((b) => b.classList.toggle('is-active', b === btn));
        tabPanels.forEach((panel) => {
          panel.hidden = panel.dataset.tabPanel !== target;
        });
      });
    });

    // 4. Live Price Breakdown Calculator (room.php & booking.php)
    document.querySelectorAll('[data-booking-form]').forEach((form) => {
      const taxRate = parseFloat(form.dataset.taxRate || '0.12');
      const checkInInput = form.querySelector('[name="check_in"]');
      const checkOutInput = form.querySelector('[name="check_out"]');
      const tierLabels = form.querySelectorAll('.tier-option');

      const rateEl = form.querySelector('[data-sum-rate]');
      const nightsEl = form.querySelector('[data-sum-nights]');
      const subtotalEl = form.querySelector('[data-sum-subtotal]');
      const taxEl = form.querySelector('[data-sum-tax]');
      const totalEl = form.querySelector('[data-sum-total]');
      const submitBtn = form.querySelector('[data-booking-submit]');

      function getNightlyRate() {
        const checkedTier = form.querySelector('input[name="room_id"]:checked');
        if (checkedTier && checkedTier.dataset.price) {
          return parseFloat(checkedTier.dataset.price);
        }
        return parseFloat(form.dataset.nightlyRate || '0');
      }

      function updateSummary() {
        const rate = getNightlyRate();
        const nights = nightsBetween(
          checkInInput ? checkInInput.value : '',
          checkOutInput ? checkOutInput.value : ''
        );

        tierLabels.forEach((label) => {
          const input = label.querySelector('input[type="radio"]');
          label.classList.toggle('is-selected', Boolean(input && input.checked));
        });

        if (rateEl) rateEl.textContent = formatMoney(rate);
        if (nightsEl) nightsEl.textContent = nights > 0 ? `${nights} ${nights === 1 ? 'night' : 'nights'}` : 'Select dates';

        const subtotal = nights * rate;
        const tax = subtotal * taxRate;
        const total = subtotal + tax;

        if (subtotalEl) subtotalEl.textContent = formatMoney(subtotal);
        if (taxEl) taxEl.textContent = formatMoney(tax);
        if (totalEl) totalEl.textContent = formatMoney(total);
        if (submitBtn && nights > 0) {
          submitBtn.textContent = `Confirm Reservation · ${formatMoney(total)}`;
        }
      }

      form.addEventListener('dates:change', updateSummary);
      form.addEventListener('change', (e) => {
        if (e.target.matches('input[name="room_id"], [name="check_in"], [name="check_out"]')) {
          updateSummary();
        }
      });

      updateSummary();
    });
  });
})();
