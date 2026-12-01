document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
});
document.querySelectorAll('input[type="date"]').forEach(input => {
  if (!input.min) input.min = new Date().toISOString().slice(0, 10);
});

document.documentElement.classList.add('motion-ready');
const revealItems = document.querySelectorAll('.hero-copy, .hero-visual, .feature-strip, .section-heading, .steps article, .cta-band, .page-top, .stat-card, .content-heading, .court-card, .next-booking, .table-card, .booking-panel, .booking-heading, .booking-form-card, .booking-preview, .admin-grid');
revealItems.forEach(item => item.classList.add('reveal'));

if ('IntersectionObserver' in window) {
  const revealObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        revealObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12 });
  revealItems.forEach(item => revealObserver.observe(item));
} else {
  revealItems.forEach(item => item.classList.add('is-visible'));
}

const heroVisual = document.querySelector('.hero-visual');
if (heroVisual && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
  heroVisual.addEventListener('pointermove', event => {
    const bounds = heroVisual.getBoundingClientRect();
    const x = (event.clientX - bounds.left) / bounds.width - 0.5;
    const y = (event.clientY - bounds.top) / bounds.height - 0.5;
    heroVisual.style.setProperty('--pointer-x', `${x * 12}px`);
    heroVisual.style.setProperty('--pointer-y', `${y * 12}px`);
  });
  heroVisual.addEventListener('pointerleave', () => {
    heroVisual.style.setProperty('--pointer-x', '0px');
    heroVisual.style.setProperty('--pointer-y', '0px');
  });
}

const welcomeScreen = document.querySelector('#welcome-screen');
if (welcomeScreen) {
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const delay = reducedMotion ? 700 : Number(welcomeScreen.dataset.redirectDelay || 6000);
  window.setTimeout(() => window.location.replace('dashboard.php'), delay);
}

const bookingForm = document.querySelector('#booking-form');
if (bookingForm) {
  const court = bookingForm.querySelector('#booking-court');
  const date = bookingForm.querySelector('#booking-date');
  const start = bookingForm.querySelector('#booking-start');
  const end = bookingForm.querySelector('#booking-end');
  const summaryCourt = document.querySelector('#summary-court');
  const summaryDate = document.querySelector('#summary-date');
  const summaryStart = document.querySelector('#summary-start');
  const summaryEnd = document.querySelector('#summary-end');
  const summaryDuration = document.querySelector('#summary-duration');

  const updateBookingSummary = () => {
    if (court && summaryCourt) summaryCourt.textContent = court.selectedOptions[0]?.textContent || 'No court selected';
    if (date && summaryDate) {
      if (!date.value) {
        summaryDate.textContent = 'Choose a date';
      } else {
        const [year, month, day] = date.value.split('-').map(Number);
        summaryDate.textContent = new Date(year, month - 1, day).toLocaleDateString(undefined, {
          weekday: 'short',
          month: 'short',
          day: 'numeric'
        });
      }
    }

    if (start && end) {
      Array.from(end.options).forEach(option => {
        option.disabled = option.value <= start.value;
      });
      if (end.selectedOptions[0]?.disabled) {
        const nextAvailable = Array.from(end.options).find(option => !option.disabled);
        if (nextAvailable) end.value = nextAvailable.value;
      }
      if (summaryStart) summaryStart.textContent = start.selectedOptions[0]?.textContent || '—';
      if (summaryEnd) summaryEnd.textContent = end.selectedOptions[0]?.textContent || '—';
      if (summaryDuration) {
        const duration = Number(end.value.slice(0, 2)) - Number(start.value.slice(0, 2));
        summaryDuration.textContent = duration > 0 ? `${duration} ${duration === 1 ? 'hour' : 'hours'}` : 'Choose a time';
      }
    }
  };

  [court, date, start, end].forEach(field => {
    if (field) field.addEventListener('change', updateBookingSummary);
  });
  updateBookingSummary();
}
