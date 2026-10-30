document.addEventListener('DOMContentLoaded', () => {

  // ── Sidebar toggle (mobile overlay) ──
  const sidebarToggle = document.querySelector('[data-admin-sidebar-toggle]');
  const adminSidebar = document.querySelector('.admin-sidebar');
  const sidebarOverlay = document.querySelector('[data-admin-sidebar-overlay]');
  const sidebarClose = document.querySelector('[data-admin-sidebar-close]');

  const openSidebar = () => {
    adminSidebar?.classList.add('admin-sidebar--open');
    sidebarOverlay?.classList.add('admin-sidebar-overlay--open');
    document.body.classList.add('no-scroll');
  };

  const closeSidebar = () => {
    adminSidebar?.classList.remove('admin-sidebar--open');
    sidebarOverlay?.classList.remove('admin-sidebar-overlay--open');
    document.body.classList.remove('no-scroll');
  };

  sidebarToggle?.addEventListener('click', openSidebar);
  sidebarClose?.addEventListener('click', closeSidebar);
  sidebarOverlay?.addEventListener('click', closeSidebar);

  // Close sidebar when a nav link is clicked (mobile)
  adminSidebar?.querySelectorAll('.admin-sidebar__link').forEach(link => {
    link.addEventListener('click', () => {
      if (window.innerWidth <= 768) {
        closeSidebar();
      }
    });
  });

  // ── Image preview ──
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

  // ── Drag and drop upload ──
  const dropZone = document.getElementById('drop-zone');
  const fileInput = document.getElementById('file-input');

  if (dropZone && fileInput) {
    dropZone.addEventListener('click', () => fileInput.click());

    dropZone.addEventListener('dragover', (e) => {
      e.preventDefault();
      dropZone.classList.add('drop-zone--active');
    });

    dropZone.addEventListener('dragleave', () => {
      dropZone.classList.remove('drop-zone--active');
    });

    dropZone.addEventListener('drop', (e) => {
      e.preventDefault();
      dropZone.classList.remove('drop-zone--active');
      fileInput.files = e.dataTransfer.files;
      fileInput.dispatchEvent(new Event('change'));
    });

    fileInput.addEventListener('change', () => {
      if (!fileInput.files || !fileInput.files.length) return;
      const uploadForm = document.getElementById('upload-form');
      if (uploadForm) {
        const typeSelect = uploadForm.querySelector('select[name="type"]');
        if (typeSelect) {
          const mime = fileInput.files[0].type || '';
          if (mime.startsWith('video/')) typeSelect.value = 'video';
          else if (mime.startsWith('image/')) typeSelect.value = 'image';
          else typeSelect.value = 'document';
        }
        uploadForm.submit();
      }
    });
  }

  // ── Handle [data-confirm] links & buttons ──
  document.addEventListener('click', (e) => {
    const el = e.target.closest('[data-confirm]');
    if (!el) return;
    const msg = el.getAttribute('data-confirm') || 'Tem certeza que deseja continuar?';
    if (!window.confirm(msg)) {
      e.preventDefault();
    }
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
      success: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#28A745" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
      error: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#DC3545" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>',
      info: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--gold)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>'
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

  // ── Confirm dialog ──
  window.showConfirm = (title, text, callback) => {
    let overlay = document.querySelector('.modal-overlay');
    if (overlay) overlay.remove();

    overlay = document.createElement('div');
    overlay.className = 'modal-overlay';
    overlay.innerHTML = `
      <div class="modal-box">
        <div class="modal-box__title">${title}</div>
        <div class="modal-box__text">${text}</div>
        <div class="modal-box__actions">
          <button class="btn btn--outline" data-confirm-cancel>Cancelar</button>
          <button class="btn btn--danger" data-confirm-ok>Confirmar</button>
        </div>
      </div>
    `;
    document.body.appendChild(overlay);

    requestAnimationFrame(() => {
      overlay.classList.add('modal-overlay--open');
    });

    const close = (result) => {
      overlay.classList.remove('modal-overlay--open');
      setTimeout(() => overlay.remove(), 300);
      if (callback) callback(result);
    };

    overlay.querySelector('[data-confirm-cancel]').addEventListener('click', () => close(false));
    overlay.querySelector('[data-confirm-ok]').addEventListener('click', () => close(true));
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) close(false);
    });

    document.addEventListener('keydown', function handler(e) {
      if (e.key === 'Escape') {
        close(false);
        document.removeEventListener('keydown', handler);
      }
    });
  };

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
      ripple.style.cssText += 'position:absolute;border-radius:50%;background:rgba(255,255,255,.4);transform:scale(0);animation:rippleAnim .6s ease-out forwards;pointer-events:none;';
      this.appendChild(ripple);

      setTimeout(() => ripple.remove(), 600);
    });
  });

  // ── Animate stat cards on scroll with staggered entrance ──
  const statCards = document.querySelectorAll('.stat-card');
  if (statCards.length && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry, i) => {
        if (entry.isIntersecting) {
          entry.target.style.animationDelay = (i * 0.1) + 's';
          entry.target.style.opacity = '0';
          entry.target.style.transform = 'translateY(20px)';
          requestAnimationFrame(() => {
            entry.target.classList.add('stat-card--visible');
          });
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.05, rootMargin: '0px 0px -20px 0px' });

    statCards.forEach(el => observer.observe(el));
  }

  console.log('🌿 Puxirum Admin — carregado');
});

// ── rippleAnim keyframe for ripple ──
const style = document.createElement('style');
style.textContent = `
  @keyframes rippleAnim {
    to { transform: scale(4); opacity: 0; }
  }
`;
document.head.appendChild(style);
