/**
 * Villa Kaveri — Subtle Interactive Date-Range Calendar Picker
 * Uses Pure White surface (#FFFFFF), Muted Wine (#7E3B4D) for selected dates,
 * and Pale Blush Mist (#F5ECEE) for the stay range and hover highlights.
 */
(function () {
  'use strict';

  const MONTHS = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December',
  ];
  const WEEKDAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];

  function pad(n) {
    return String(n).padStart(2, '0');
  }

  function toISO(date) {
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
  }

  function parseISO(str) {
    if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
    const [y, m, d] = str.split('-').map(Number);
    return new Date(y, m - 1, d);
  }

  function formatDisplay(iso) {
    const dt = parseISO(iso);
    if (!dt) return 'Select date';
    return dt.toLocaleDateString('en-US', {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
    });
  }

  function initDateRangePicker(root) {
    const checkInInput = root.querySelector('[data-cal-input="check_in"]');
    const checkOutInput = root.querySelector('[data-cal-input="check_out"]');
    const checkInDisplay = root.querySelector('[data-cal-display="check_in"]');
    const checkOutDisplay = root.querySelector('[data-cal-display="check_out"]');
    const triggers = root.querySelectorAll('[data-cal-trigger]');
    const popover = root.querySelector('[data-cal-popover]');

    if (!checkInInput || !checkOutInput || !popover) return;

    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const todayISO = toISO(today);

    let startISO = checkInInput.value || '';
    let endISO = checkOutInput.value || '';
    let selecting = 'start';
    const initialDate = parseISO(startISO) || today;
    let viewYear = initialDate.getFullYear();
    let viewMonth = initialDate.getMonth();

    function syncDisplays() {
      checkInInput.value = startISO;
      checkOutInput.value = endISO;
      if (checkInDisplay) checkInDisplay.textContent = startISO ? formatDisplay(startISO) : 'Select date';
      if (checkOutDisplay) checkOutDisplay.textContent = endISO ? formatDisplay(endISO) : 'Select date';
      root.dispatchEvent(new CustomEvent('dates:change', {
        bubbles: true,
        detail: { checkIn: startISO, checkOut: endISO },
      }));
    }

    function render() {
      const firstDay = new Date(viewYear, viewMonth, 1).getDay();
      const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

      let html = `
        <div class="cal-header">
          <button type="button" class="cal-nav" data-cal-prev aria-label="Previous month">&#8249;</button>
          <span class="cal-title">${MONTHS[viewMonth]} ${viewYear}</span>
          <button type="button" class="cal-nav" data-cal-next aria-label="Next month">&#8250;</button>
        </div>
        <div class="cal-weekdays">${WEEKDAYS.map((w) => `<span>${w}</span>`).join('')}</div>
        <div class="cal-grid">
      `;

      for (let i = 0; i < firstDay; i += 1) {
        html += '<span class="cal-day--empty"></span>';
      }

      for (let d = 1; d <= daysInMonth; d += 1) {
        const iso = `${viewYear}-${pad(viewMonth + 1)}-${pad(d)}`;
        const isPast = iso < todayISO;
        const classes = ['cal-day'];
        if (iso === todayISO) classes.push('is-today');
        if (iso === startISO || iso === endISO) classes.push('is-selected');
        if (iso === startISO && endISO) classes.push('is-range-start');
        if (iso === endISO && startISO) classes.push('is-range-end');
        if (startISO && endISO && iso > startISO && iso < endISO) {
          classes.push('is-in-range');
        }

        html += `<button type="button" class="${classes.join(' ')}" data-date="${iso}" ${isPast ? 'disabled' : ''}>${d}</button>`;
      }

      let helperText = 'Select check-in date';
      if (selecting === 'end' && startISO && !endISO) {
        helperText = 'Select check-out date';
      } else if (startISO && endISO) {
        const nights = Math.round((parseISO(endISO) - parseISO(startISO)) / 86400000);
        helperText = `${nights} ${nights === 1 ? 'night' : 'nights'} selected`;
      }

      html += `
        </div>
        <div class="cal-footer">
          <span>${helperText}</span>
          <button type="button" class="btn btn--sm btn--soft" data-cal-done>Done</button>
        </div>
      `;

      popover.innerHTML = html;

      popover.querySelector('[data-cal-prev]').addEventListener('click', (e) => {
        e.stopPropagation();
        viewMonth -= 1;
        if (viewMonth < 0) {
          viewMonth = 11;
          viewYear -= 1;
        }
        render();
      });

      popover.querySelector('[data-cal-next]').addEventListener('click', (e) => {
        e.stopPropagation();
        viewMonth += 1;
        if (viewMonth > 11) {
          viewMonth = 0;
          viewYear += 1;
        }
        render();
      });

      popover.querySelector('[data-cal-done]').addEventListener('click', (e) => {
        e.stopPropagation();
        popover.classList.remove('is-open');
      });

      popover.querySelectorAll('[data-date]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const chosen = btn.dataset.date;

          if (selecting === 'start' || !startISO || chosen <= startISO) {
            startISO = chosen;
            endISO = '';
            selecting = 'end';
          } else {
            endISO = chosen;
            selecting = 'start';
          }

          syncDisplays();
          render();
          if (startISO && endISO) {
            setTimeout(() => popover.classList.remove('is-open'), 180);
          }
        });
      });
    }

    triggers.forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const mode = btn.dataset.calTrigger === 'check_out' && startISO ? 'end' : 'start';
        selecting = mode;
        const alreadyOpen = popover.classList.contains('is-open');
        document.querySelectorAll('.calendar-popover.is-open').forEach((p) => p.classList.remove('is-open'));
        if (!alreadyOpen || mode === 'end') {
          popover.classList.add('is-open');
          render();
        }
      });
    });

    popover.addEventListener('click', (e) => e.stopPropagation());

    document.addEventListener('click', () => {
      popover.classList.remove('is-open');
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') popover.classList.remove('is-open');
    });

    // Keep synced when native inputs exist (inline mode)
    syncDisplays();
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-date-picker]').forEach(initDateRangePicker);
  });
})();
