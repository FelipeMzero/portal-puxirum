document.addEventListener('DOMContentLoaded', () => {

  // ── Header scroll effect ──
  const header = document.querySelector('.header');
  const updateHeader = () => {
    const y = window.scrollY;
    header?.classList.toggle('header--scrolled', y > 80);
  };
  updateHeader();
  window.addEventListener('scroll', updateHeader, { passive: true });

  // ── Mobile Menu (Sidebar Drawer) ──
  const toggleBtn = document.querySelector('[data-menu-toggle]');
  const mobileMenu = document.querySelector('[data-menu-mobile]');
  const menuOverlay = document.querySelector('[data-menu-overlay]');
  const menuClose = document.querySelector('[data-menu-close]');

  const openMobileMenu = () => {
    mobileMenu?.classList.add('nav-mobile--open');
    menuOverlay?.classList.add('nav-mobile-overlay--open');
    document.body.classList.add('no-scroll');
  };

  const closeMobileMenu = () => {
    mobileMenu?.classList.remove('nav-mobile--open');
    menuOverlay?.classList.remove('nav-mobile-overlay--open');
    document.body.classList.remove('no-scroll');
  };

  toggleBtn?.addEventListener('click', openMobileMenu);
  menuClose?.addEventListener('click', closeMobileMenu);
  menuOverlay?.addEventListener('click', closeMobileMenu);

  mobileMenu?.querySelectorAll('.nav-mobile__link, .nav-mobile__cta').forEach(link => {
    link.addEventListener('click', closeMobileMenu);
  });

  // ── Scroll Reveal (Intersection Observer) ──
  const animateElements = document.querySelectorAll('.animate');

  if (animateElements.length && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const delay = entry.target.dataset.animateDelay || '';
          if (delay) {
            entry.target.style.animationDelay = delay;
          }
          entry.target.classList.add('animate--visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

    animateElements.forEach(el => observer.observe(el));
  } else {
    animateElements.forEach(el => el.classList.add('animate--visible'));
  }

  // ── Lightbox ──
  const lightbox = document.getElementById('lightbox');
  const lightboxImg = lightbox?.querySelector('.lightbox__img');
  const lightboxClose = lightbox?.querySelector('.lightbox__close');

  const openLightbox = (el) => {
    const imgSrc = el.getAttribute('data-lightbox');
    if (lightbox && lightboxImg) {
      lightboxImg.src = imgSrc;
      lightbox.classList.add('lightbox--open');
      document.body.classList.add('no-scroll');
    }
  };

  document.querySelectorAll('[data-lightbox]').forEach(el => {
    el.addEventListener('click', () => openLightbox(el));
    el.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openLightbox(el);
      }
    });
    if (el.getAttribute('tabindex') === null && el.tagName !== 'A' && el.tagName !== 'BUTTON') {
      el.setAttribute('tabindex', '0');
    }
    if (el.getAttribute('role') === null && el.tagName !== 'A' && el.tagName !== 'BUTTON') {
      el.setAttribute('role', 'button');
    }
  });

  const closeLightbox = () => {
    if (lightbox) {
      lightbox.classList.remove('lightbox--open');
      document.body.classList.remove('no-scroll');
    }
  };

  lightboxClose?.addEventListener('click', closeLightbox);

  if (lightbox) {
    lightbox.addEventListener('click', (e) => {
      if (e.target === lightbox) closeLightbox();
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeLightbox();
    });
  }

  // ── Image preview on file input ──
  document.querySelectorAll('[data-preview]').forEach(input => {
    input.addEventListener('change', function () {
      const previewId = this.getAttribute('data-preview');
      const previewEl = document.getElementById(previewId);
      if (!previewEl) return;

      const file = this.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = (e) => {
          previewEl.src = e.target.result;
          previewEl.style.display = 'block';
        };
        reader.readAsDataURL(file);
      }
    });
  });

  // ── Form submit loading state with animation ──
  document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function () {
      const btn = this.querySelector('[type="submit"]');
      if (btn && !btn.dataset.noLoading) {
        btn.disabled = true;
        const originalWidth = btn.offsetWidth;
        btn.style.minWidth = originalWidth + 'px';
        btn.innerHTML = '<span class="spinner" style="width:20px;height:20px;border-width:2px;margin:0 auto"></span>';
      }
    });
  });

  // ── Testimonials auto-scroll ──
  const track = document.querySelector('.testimonials-track');
  if (track) {
    let scrollAmount = 0;
    let isPaused = false;

    const step = () => {
      if (isPaused) { requestAnimationFrame(step); return; }
      if (track.scrollWidth <= track.clientWidth) return;
      scrollAmount += 0.5;
      if (scrollAmount >= track.scrollWidth - track.clientWidth) {
        scrollAmount = 0;
      }
      track.scrollLeft = scrollAmount;
      requestAnimationFrame(step);
    };

    step();

    let isDown = false;
    let startX, scrollLeft;

    track.addEventListener('mousedown', (e) => {
      isDown = true;
      isPaused = true;
      track.style.cursor = 'grabbing';
      startX = e.pageX - track.offsetLeft;
      scrollLeft = track.scrollLeft;
    });

    track.addEventListener('mouseleave', () => {
      isDown = false;
      isPaused = false;
      track.style.cursor = 'grab';
    });

    track.addEventListener('mouseup', () => {
      isDown = false;
      isPaused = false;
      track.style.cursor = 'grab';
    });

    track.addEventListener('mousemove', (e) => {
      if (!isDown) return;
      e.preventDefault();
      const x = e.pageX - track.offsetLeft;
      const walk = (x - startX) * 2;
      track.scrollLeft = scrollLeft - walk;
    });
  }

  // ── Back to top button ──
  const backToTop = document.createElement('button');
  backToTop.className = 'back-to-top';
  backToTop.setAttribute('aria-label', 'Voltar ao topo');
  backToTop.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><polyline points="18 15 12 9 6 15"></polyline></svg>';
  document.body.appendChild(backToTop);

  const updateBackToTop = () => {
    backToTop.classList.toggle('back-to-top--visible', window.scrollY > 400);
  };

  window.addEventListener('scroll', updateBackToTop, { passive: true });
  updateBackToTop();

  backToTop.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // ── Smooth scroll for anchor links ──
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', (e) => {
      const target = document.querySelector(anchor.getAttribute('href'));
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });

  // ── Ripple effect on buttons ──
  document.querySelectorAll('.btn').forEach(btn => {
    btn.addEventListener('click', function (e) {
      const existing = this.querySelector('.ripple');
      if (existing) existing.remove();

      const ripple = document.createElement('span');
      ripple.className = 'ripple';
      const rect = this.getBoundingClientRect();
      const size = Math.max(rect.width, rect.height);
      ripple.style.width = ripple.style.height = size + 'px';
      ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
      ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';
      this.appendChild(ripple);

      setTimeout(() => ripple.remove(), 600);
    });
  });

  // ── Form validation feedback ──
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.querySelectorAll('.form__input, .form__select, .form__textarea').forEach(input => {
      input.addEventListener('blur', function () {
        const errorEl = this.parentElement.querySelector('.form__error');
        if (errorEl) errorEl.remove();

        if (this.hasAttribute('required') && !this.value.trim()) {
          this.classList.add('form__input--error');
          this.classList.remove('form__input--success');
          const err = document.createElement('div');
          err.className = 'form__error';
          err.textContent = 'Este campo é obrigatório';
          this.parentElement.appendChild(err);
        } else if (this.type === 'email' && this.value && !this.value.includes('@')) {
          this.classList.add('form__input--error');
          this.classList.remove('form__input--success');
          const err = document.createElement('div');
          err.className = 'form__error';
          err.textContent = 'E-mail inválido';
          this.parentElement.appendChild(err);
        } else if (this.value.trim()) {
          this.classList.remove('form__input--error');
          this.classList.add('form__input--success');
        }
      });

      input.addEventListener('input', function () {
        this.classList.remove('form__input--error');
        this.classList.remove('form__input--success');
        const errorEl = this.parentElement.querySelector('.form__error');
        if (errorEl) errorEl.remove();
      });
    });
  });

  // ── Toast notification system ──
  window.showToast = (message, type = 'info') => {
    let container = document.querySelector('.toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast toast--${type}`;

    const icons = {
      success: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#28A745" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
      error: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#DC3545" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>',
      info: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--gold)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>'
    };

    toast.innerHTML = `<span class="toast__icon">${icons[type] || icons.info}</span> ${message}`;
    container.appendChild(toast);

    requestAnimationFrame(() => {
      toast.classList.add('toast--visible');
    });

    setTimeout(() => {
      toast.classList.remove('toast--visible');
      setTimeout(() => toast.remove(), 400);
    }, 4000);
  };

  // ── LGPD Cookie Consent Banner ──
  const cookieBanner = document.getElementById('cookieBanner');
  const cookieAccept = document.getElementById('cookieAccept');

  const getCookie = (name) => {
    const match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
    return match ? decodeURIComponent(match[2]) : null;
  };

  const setCookie = (name, value, days) => {
    const date = new Date();
    date.setTime(date.getTime() + days * 24 * 60 * 60 * 1000);
    document.cookie = name + '=' + encodeURIComponent(value) + '; expires=' + date.toUTCString() + '; path=/; SameSite=Lax';
  };

  if (cookieBanner && cookieAccept && !getCookie('lgpd_consent')) {
    cookieBanner.style.display = 'block';
    cookieAccept.addEventListener('click', () => {
      setCookie('lgpd_consent', '1', 365);
      cookieBanner.style.display = 'none';
    });
  } else if (cookieBanner) {
    cookieBanner.remove();
  }

  // ── Accessibility & Theme System ──
  const loadSetting = (key, fallback) => localStorage.getItem(key) || fallback;
  const saveSetting = (key, val) => localStorage.setItem(key, val);

  // Dark mode
  const darkBtn = document.querySelector('[data-access-dark]');
  const applyDark = (val) => {
    document.documentElement.setAttribute('data-theme', val === '1' ? 'dark' : 'light');
    darkBtn?.classList.toggle('active', val === '1');
  };
  const darkVal = loadSetting('puxirum_dark', '0');
  applyDark(darkVal);
  darkBtn?.addEventListener('click', (e) => {
    e.stopPropagation();
    const next = document.documentElement.getAttribute('data-theme') === 'dark' ? '0' : '1';
    applyDark(next);
    saveSetting('puxirum_dark', next);
  });

  // High contrast
  const contrastBtn = document.querySelector('[data-access-contrast]');
  const applyContrast = (val) => {
    document.documentElement.setAttribute('data-contrast', val === '1' ? 'high' : 'normal');
    contrastBtn?.classList.toggle('active', val === '1');
  };
  const contrastVal = loadSetting('puxirum_contrast', '0');
  applyContrast(contrastVal);
  contrastBtn?.addEventListener('click', (e) => {
    e.stopPropagation();
    const next = document.documentElement.getAttribute('data-contrast') === 'high' ? '0' : '1';
    applyContrast(next);
    saveSetting('puxirum_contrast', next);
  });

  // Font size - Step of 5% up to 200%
  const accessTrigger = document.querySelector('[data-access-trigger]');
  const accessPopup = document.querySelector('.access-menu-popup');
  const fontLevel = document.querySelector('[data-font-level]');
  const fontIncrease = document.querySelector('[data-font-increase]');
  const fontDecrease = document.querySelector('[data-font-decrease]');
  const fontReset = document.querySelector('[data-font-reset]');

  // Initialize field popup early to avoid ReferenceError in applyFont
  const fieldPopup = document.createElement('div');
  fieldPopup.className = 'field-font-popup';
  fieldPopup.innerHTML =
    '<button class="field-font-popup__btn" data-field-font-dec aria-label="Diminuir fonte">A−</button>' +
    '<span class="field-font-popup__label" data-field-font-label>100%</span>' +
    '<button class="field-font-popup__btn" data-field-font-inc aria-label="Aumentar fonte">A+</button>';
  document.body.appendChild(fieldPopup);

  const MIN_FONT_SIZE = 100;
  const MAX_FONT_SIZE = 200;
  const FONT_SIZE_STEP = 5;

  const applyFont = (pct) => {
    let fontPct = Math.max(MIN_FONT_SIZE, Math.min(MAX_FONT_SIZE, pct));
    fontPct = Math.round(fontPct / FONT_SIZE_STEP) * FONT_SIZE_STEP;

    document.body.style.fontSize = fontPct === 100 ? '' : fontPct + '%';

    let headingStyle = document.getElementById('puxirum-heading-scale');
    if (headingStyle) headingStyle.remove();
    if (fontPct !== 100) {
      const s = fontPct / 100;
      headingStyle = document.createElement('style');
      headingStyle.id = 'puxirum-heading-scale';
      headingStyle.textContent =
        'h1, .hero__title, .hero__title-highlight { font-size: calc(' + s + ' * 2.2rem) !important; }' +
        'h2, .section__title { font-size: calc(' + s + ' * 1.5rem) !important; }' +
        'h3, .card__title, .quick-card__title { font-size: calc(' + s + ' * 1.15rem) !important; }' +
        'h4 { font-size: calc(' + s + ' * 1rem) !important; }' +
        '.cta-banner__title { font-size: calc(' + s + ' * 1.4rem) !important; }' +
        '.page-header__title { font-size: calc(' + s + ' * 1.6rem) !important; }';
      document.head.appendChild(headingStyle);
    }

    document.body.classList.remove('font-size--large', 'font-size--xlarge');

    if (fontLevel) fontLevel.textContent = fontPct + '%';
    const label = fieldPopup.querySelector('[data-field-font-label]');
    if (label) label.textContent = fontPct + '%';

    saveSetting('puxirum_font_pct', fontPct);
    
    let legacyIdx = 0;
    if (fontPct >= 150) legacyIdx = 2;
    else if (fontPct >= 125) legacyIdx = 1;
    saveSetting('puxirum_font', legacyIdx);

    currentFontPct = fontPct;
  };

  let currentFontPct = 100;
  const storedPct = loadSetting('puxirum_font_pct', null);
  if (storedPct !== null) {
    currentFontPct = parseInt(storedPct, 10);
  } else {
    const legacyIdx = parseInt(loadSetting('puxirum_font', '0'), 10);
    if (legacyIdx === 1) currentFontPct = 125;
    else if (legacyIdx === 2) currentFontPct = 150;
  }
  applyFont(currentFontPct);

  accessTrigger?.addEventListener('click', (e) => {
    e.stopPropagation();
    const isOpen = accessPopup?.classList.toggle('access-menu-popup--open');
    accessTrigger.setAttribute('aria-expanded', isOpen);
  });

  const infoContent = document.querySelector('.access-menu-popup__info-content');
  const infoIcon = document.querySelector('.info-toggle-icon');

  const toggleInfoContent = (e) => {
    e.stopPropagation();
    const isExpanded = infoContent?.classList.toggle('access-menu-popup__info-content--open');
    if (isExpanded) {
      if (infoContent) infoContent.style.maxHeight = '250px';
      if (infoIcon) infoIcon.style.transform = 'rotate(180deg)';
    } else {
      if (infoContent) infoContent.style.maxHeight = '0';
      if (infoIcon) infoIcon.style.transform = 'rotate(0deg)';
    }
  };

  document.querySelectorAll('[data-access-info-trigger]').forEach(el => {
    el.addEventListener('click', toggleInfoContent);
    el.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        toggleInfoContent(e);
      }
    });
  });

  fontIncrease?.addEventListener('click', (e) => {
    e.stopPropagation();
    applyFont(currentFontPct + FONT_SIZE_STEP);
  });
  fontDecrease?.addEventListener('click', (e) => {
    e.stopPropagation();
    applyFont(currentFontPct - FONT_SIZE_STEP);
  });
  fontReset?.addEventListener('click', (e) => {
    e.stopPropagation();
    applyFont(100);
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.access-toolbar__group')) {
      accessPopup?.classList.remove('access-menu-popup--open');
      accessTrigger?.setAttribute('aria-expanded', 'false');
    }
  });

  // ── Inline font controls on text fields ──
  let activeField = null;
  let hideTimer = null;

  const showFieldPopup = (field) => {
    if (hideTimer) { clearTimeout(hideTimer); hideTimer = null; }
    activeField = field;
    const rect = field.getBoundingClientRect();
    const label = fieldPopup.querySelector('[data-field-font-label]');
    if (label) label.textContent = currentFontPct + '%';
    fieldPopup.classList.add('field-font-popup--visible');
    const popupRect = fieldPopup.getBoundingClientRect();
    let top = rect.top - popupRect.height - 6;
    let left = rect.left;
    if (top < 4) top = rect.bottom + 6;
    if (left + popupRect.width > window.innerWidth - 4) left = window.innerWidth - popupRect.width - 4;
    if (left < 4) left = 4;
    fieldPopup.style.top = top + 'px';
    fieldPopup.style.left = left + 'px';
  };

  const hideFieldPopup = () => {
    fieldPopup.classList.remove('field-font-popup--visible');
    activeField = null;
  };

  document.addEventListener('focusin', (e) => {
    const tag = e.target.tagName;
    if ((tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') && !e.target.closest('.section--auth, .auth-card, .login-box')) {
      setTimeout(() => showFieldPopup(e.target), 50);
    }
  });

  document.addEventListener('click', (e) => {
    const tag = e.target.tagName;
    if ((tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') && !e.target.closest('.section--auth, .auth-card, .login-box')) {
      setTimeout(() => showFieldPopup(e.target), 50);
    }
  });

  document.addEventListener('focusout', (e) => {
    const tag = e.target.tagName;
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
      hideTimer = setTimeout(() => {
        if (document.activeElement === activeField || fieldPopup.contains(document.activeElement)) return;
        hideFieldPopup();
      }, 150);
    }
  });

  fieldPopup.addEventListener('mousedown', (e) => e.preventDefault());

  fieldPopup.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-field-font-inc], [data-field-font-dec]');
    if (!btn) return;
    const isInc = btn.hasAttribute('data-field-font-inc');
    applyFont(currentFontPct + (isInc ? FONT_SIZE_STEP : -FONT_SIZE_STEP));
    if (activeField) activeField.focus();
  });

  // ── Confirmation dialogs ──
  document.addEventListener('click', (e) => {
    const el = e.target.closest('[data-confirm]');
    if (!el) return;
    if (!confirm(el.getAttribute('data-confirm'))) {
      e.preventDefault();
    }
  });

  // ── Expose functions globally ──
  window.closeLightbox = closeLightbox;

  console.log('🌿 Puxirum da TI — feito com 💚 na Amazônia');
});

