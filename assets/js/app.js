const navigationEntry = performance.getEntriesByType('navigation')[0];
const currentFile = window.location.pathname.split('/').pop();
if (navigationEntry?.type === 'reload' && currentFile !== '' && currentFile !== 'landing.php') {
  window.location.replace('landing.php');
}

document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
});

document.querySelectorAll('input[type="date"]').forEach(input => {
  if (!input.min) {
    const now = new Date();
    input.min = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
  }
});

document.querySelectorAll('[data-password-toggle]').forEach(toggle => {
  toggle.addEventListener('click', () => {
    const input = toggle.parentElement.querySelector('input');
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    toggle.classList.toggle('is-visible', visible);
  });
});

const bookingModal = document.querySelector('#booking-modal');
const authModal = document.querySelector('#auth-modal');
if (bookingModal) {
  const openModal = () => {
    bookingModal.classList.add('is-open');
    bookingModal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');
  };
  const closeModal = () => {
    bookingModal.classList.remove('is-open');
    bookingModal.setAttribute('aria-hidden', 'true');
    if (!authModal?.classList.contains('is-open')) document.body.classList.remove('modal-open');
  };
  document.querySelectorAll('[data-open-booking]').forEach(button => {
    button.addEventListener('click', () => {
      openModal();
      bookingModal.querySelector('.modal-close').focus();
    });
  });
  if (document.body.classList.contains('app-page')) {
    window.setTimeout(() => {
      if (!authModal?.classList.contains('is-open')) openModal();
    }, 250);
  }
  bookingModal.querySelectorAll('[data-close-booking]').forEach(button => button.addEventListener('click', closeModal));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && bookingModal.classList.contains('is-open')) closeModal();
  });
}

if (authModal) {
  const panels = Array.from(authModal.querySelectorAll('[data-auth-panel]'));
  const title = authModal.querySelector('#auth-modal-title');
  const eyebrow = authModal.querySelector('#auth-modal-eyebrow');
  const description = authModal.querySelector('#auth-modal-description');
  let returnFocus = null;
  const closeAuthModal = () => {
    authModal.classList.remove('is-open');
    authModal.setAttribute('aria-hidden', 'true');
    if (!bookingModal?.classList.contains('is-open')) document.body.classList.remove('modal-open');
    if (returnFocus?.isConnected) returnFocus.focus();
  };
  const openAuthModal = (mode, source) => {
    const activePanel = panels.find(panel => panel.dataset.authPanel === mode);
    if (!activePanel) return;
    returnFocus = source;
    if (bookingModal?.classList.contains('is-open')) {
      bookingModal.classList.remove('is-open');
      bookingModal.setAttribute('aria-hidden', 'true');
    }
    panels.forEach(panel => {
      panel.hidden = panel !== activePanel;
      const error = panel.querySelector('[data-auth-error]');
      error.hidden = true;
      error.textContent = '';
    });
    const headings = {
      login: ['Sign in', 'WELCOME BACK', 'Sign in to manage your court time.'],
      register: ['Create your player account', 'JOIN THE GAME', 'A few details and you’re ready to book.'],
      admin: ['Administrator sign in', 'STAFF ACCESS', 'Use your authorized PaddlePlay administrator account.']
    };
    [title.textContent, eyebrow.textContent, description.textContent] = headings[mode];
    authModal.classList.add('is-open');
    authModal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');
    activePanel.querySelector('input:not([type="hidden"])')?.focus();
  };
  document.querySelectorAll('[data-auth-modal]').forEach(link => {
    link.addEventListener('click', event => {
      event.preventDefault();
      openAuthModal(link.dataset.authModal, link);
    });
  });
  authModal.querySelectorAll('[data-close-auth]').forEach(button => button.addEventListener('click', closeAuthModal));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && authModal.classList.contains('is-open')) closeAuthModal();
  });
  authModal.querySelectorAll('[data-auth-form]').forEach(form => {
    form.addEventListener('submit', async event => {
      event.preventDefault();
      const panel = form.closest('[data-auth-panel]');
      const error = panel.querySelector('[data-auth-error]');
      const submit = form.querySelector('button[type="submit"],button:not([type])');
      error.hidden = true;
      error.textContent = '';
      submit.disabled = true;
      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
          body: new FormData(form)
        });
        const result = await response.json().catch(() => null);
        if (!result) throw new Error('Could not process the response. Please refresh and try again.');
        if (!response.ok) throw new Error(result.error || 'The form could not be submitted.');
        if (!result.redirect) throw new Error('The server did not confirm the sign-in or registration.');
        window.location.assign(result.redirect);
      } catch (requestError) {
        error.textContent = requestError instanceof Error ? requestError.message : 'The request failed. Please try again.';
        error.hidden = false;
      } finally {
        submit.disabled = false;
      }
    });
  });
}

document.documentElement.classList.add('motion-ready');
const revealItems = document.querySelectorAll('.hero-copy, .hero-visual, .feature-strip, .section-heading, .steps article, .cta-band, .page-top, .stat-card, .content-heading, .court-card, .next-booking, .table-card, .booking-form-card, .booking-preview, .event-card, .tournament-card, .profile-card');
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

const bookingForm = document.querySelector('#booking-form');
if (bookingForm) {
  const court = bookingForm.querySelector('#booking-court');
  const date = bookingForm.querySelector('#booking-date');
  const selectedSlot = bookingForm.querySelector('#booking-time-slot');
  const duration = bookingForm.querySelector('#booking-duration');
  const paymentMethod = bookingForm.querySelector('#payment-method');
  const confirmPayment = bookingForm.querySelector('#confirm-payment');
  const summaryCourt = document.querySelector('#summary-court');
  const summaryDate = document.querySelector('#summary-date');
  const summaryTime = document.querySelector('#summary-time');
  const summaryPrice = document.querySelector('#summary-price');
  const paymentStatus = document.querySelector('#payment-status');
  const slots = Array.from(bookingForm.querySelectorAll('.time-slot'));
  let selectedHours = [];
  const formatTime = time => {
    const [hour, minute] = time.split(':').map(Number);
    const date = new Date(2000, 0, 1, hour, minute);
    return date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
  };
  const setSelectedHours = hours => {
    selectedHours = hours;
    selectedSlot.value = hours.length ? `${String(hours[0]).padStart(2, '0')}:00` : '';
    duration.value = String(hours.length);
    slots.forEach(slot => slot.classList.toggle('selected', hours.includes(Number(slot.dataset.time.slice(0, 2)))));
    updatePaymentSummary();
  };
  const updatePaymentSummary = () => {
    if (court && summaryCourt) summaryCourt.textContent = court.selectedOptions[0]?.textContent || 'No court selected';
    if (date && summaryDate) {
      const [year, month, day] = date.value.split('-').map(Number);
      summaryDate.textContent = new Date(year, month - 1, day).toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
    }
    const slot = slots.find(item => item.dataset.time === selectedSlot.value && !item.disabled);
    const durationHours = Number(duration?.value) || 0;
    const startHour = slot ? Number(slot.dataset.time.slice(0, 2)) : 0;
    const endTime = slot ? `${String(startHour + durationHours).padStart(2, '0')}:00` : '';
    const total = slot && durationHours
      ? Array.from({ length: durationHours }, (_, index) => {
          const hourSlot = slots.find(item => Number(item.dataset.time.slice(0, 2)) === startHour + index);
          return Number(hourSlot?.dataset.price) || 0;
        }).reduce((sum, price) => sum + price, 0)
      : 0;
    if (summaryTime) summaryTime.textContent = slot && durationHours ? `${formatTime(slot.dataset.time)} – ${formatTime(endTime)} (${durationHours} ${durationHours === 1 ? 'hour' : 'hours'})` : 'Select an available slot';
    if (summaryPrice) summaryPrice.textContent = slot && durationHours ? `$${total.toFixed(2)}` : 'Select a slot';
    const canConfirm = Boolean(slot && durationHours && paymentMethod.value);
    if (confirmPayment) confirmPayment.disabled = !canConfirm;
    if (paymentStatus) {
      paymentStatus.textContent = !slot || !paymentMethod.value
        ? 'Pending selection'
        : paymentMethod.value === 'online'
          ? 'Online payment coming soon'
          : 'Pending verification';
    }
  };

  if (court) court.addEventListener('change', () => {
    const params = new URLSearchParams({ court_id: court.value, date: date.value });
    window.location.href = `book.php?${params.toString()}`;
  });
  if (date) date.addEventListener('change', () => {
    const params = new URLSearchParams({ court_id: court.value, date: date.value });
    window.location.href = `book.php?${params.toString()}`;
  });
  slots.forEach(slot => slot.addEventListener('click', () => {
    if (slot.disabled) return;
    const hour = Number(slot.dataset.time.slice(0, 2));
    if (!selectedHours.length) {
      setSelectedHours([hour]);
      return;
    }
    const first = selectedHours[0];
    const last = selectedHours[selectedHours.length - 1];
    if (selectedHours.includes(hour)) {
      if (selectedHours.length === 1) setSelectedHours([]);
      else if (hour === first) setSelectedHours(selectedHours.slice(1));
      else if (hour === last) setSelectedHours(selectedHours.slice(0, -1));
      return;
    }
    if (hour === first - 1) setSelectedHours([hour, ...selectedHours]);
    else if (hour === last + 1) setSelectedHours([...selectedHours, hour]);
    else setSelectedHours([hour]);
  }));
  if (paymentMethod) paymentMethod.addEventListener('change', updatePaymentSummary);
  const initialStartHour = Number(selectedSlot.value.slice(0, 2));
  const initialDuration = Number(duration.value);
  if (selectedSlot.value && initialDuration > 0) {
    const initialHours = Array.from({ length: initialDuration }, (_, index) => initialStartHour + index);
    const validSelection = initialHours.every(hour => {
      const slot = slots.find(item => Number(item.dataset.time.slice(0, 2)) === hour);
      return slot && !slot.disabled;
    });
    if (validSelection) selectedHours = initialHours;
    else {
      selectedSlot.value = '';
      duration.value = '0';
    }
  } else {
    selectedSlot.value = '';
    duration.value = '0';
  }
  slots.forEach(slot => slot.classList.toggle('selected', selectedHours.includes(Number(slot.dataset.time.slice(0, 2)))));
  updatePaymentSummary();
}

document.querySelectorAll('form:not(#booking-form)').forEach(form => {
  const startTime = form.querySelector('select[name="time_slot"]');
  const duration = form.querySelector('select[name="duration_hours"]');
  if (!startTime || !duration) return;
  const updateDurationOptions = () => {
    const previousDuration = Number(duration.value) || 1;
    const maxDuration = 24 - Number(startTime.value.slice(0, 2));
    duration.replaceChildren();
    for (let hours = 1; hours <= maxDuration; hours++) {
      const option = document.createElement('option');
      option.value = String(hours);
      option.textContent = `${hours} ${hours === 1 ? 'hour' : 'hours'}`;
      option.selected = hours === Math.min(previousDuration, maxDuration);
      duration.append(option);
    }
  };
  startTime.addEventListener('change', updateDurationOptions);
  updateDurationOptions();
});
