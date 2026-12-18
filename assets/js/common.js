// Shared utilities across Public Storefront and Back Office
(() => {
  /**
   * Enforce digits-only (0-9) on phone, PromptPay, and numeric inputs.
   */
  window.bindDigitsOnlyInputs = function(root = document) {
    root.querySelectorAll('input[data-digits-only], input[type="tel"], input[type="number"]').forEach((inp) => {
      if (inp.dataset.digitsBound === '1') return;
      inp.dataset.digitsBound = '1';
      inp.setAttribute('inputmode', 'numeric');

      inp.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        const allowed = [
          'Backspace', 'Delete', 'Tab', 'Escape', 'Enter',
          'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'
        ];
        if (allowed.includes(e.key)) return;
        if (!/^[0-9]$/.test(e.key)) {
          e.preventDefault();
        }
      });

      inp.addEventListener('beforeinput', (e) => {
        if (e.data && /[^0-9]/.test(e.data)) {
          e.preventDefault();
        }
      });

      inp.addEventListener('input', () => {
        const cleaned = inp.value.replace(/\D+/g, '');
        if (inp.value !== cleaned) {
          inp.value = cleaned;
        }
      });

      inp.addEventListener('paste', (e) => {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData)?.getData('text') || '';
        const digits = text.replace(/\D+/g, '');
        const maxLen = inp.maxLength > 0 ? inp.maxLength : Infinity;
        try {
          if (inp.type !== 'number' && typeof inp.selectionStart === 'number') {
            const start = inp.selectionStart;
            const end = inp.selectionEnd ?? start;
            inp.value = (inp.value.slice(0, start) + digits + inp.value.slice(end)).slice(0, maxLen);
          } else {
            inp.value = digits.slice(0, maxLen);
          }
        } catch (_) {
          inp.value = digits.slice(0, maxLen);
        }
        inp.dispatchEvent(new Event('input', { bubbles: true }));
      });
    });
  };

  /**
   * Play a short two-tone notification chime via Web Audio API.
   */
  window.playAlertChime = function(freqStart, freqEnd, gainPeak = 0.14, duration = 0.42) {
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      const ctx = new AudioCtx();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(freqStart, ctx.currentTime);
      osc.frequency.setValueAtTime(freqEnd, ctx.currentTime + 0.13);
      gain.gain.setValueAtTime(gainPeak, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + duration);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + duration + 0.03);
    } catch (_) {}
  };

  document.addEventListener('DOMContentLoaded', () => {
    window.bindDigitsOnlyInputs();

    // Global Light / Warm Espresso Dark Theme Switcher (persisted in localStorage)
    const THEME_KEY = 'dekcom_theme';
    const syncThemeButtons = () => {
      const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
      document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        const label = isDark ? 'สลับเป็นโหมดสว่าง' : 'สลับเป็นโหมดมืด';
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);
        const ic = btn.querySelector('[data-theme-icon]');
        if (ic) {
          ic.className = isDark ? 'bi bi-sun-fill' : 'bi bi-moon-stars';
        }
      });
    };

    window.toggleDekcomTheme = function() {
      const root = document.documentElement;
      const nextDark = root.getAttribute('data-theme') !== 'dark';
      const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

      const applyTheme = () => {
        if (nextDark) {
          root.setAttribute('data-theme', 'dark');
        } else {
          root.removeAttribute('data-theme');
        }
        try {
          localStorage.setItem(THEME_KEY, nextDark ? 'dark' : 'light');
        } catch (_) {}
        syncThemeButtons();
        window.dispatchEvent(new CustomEvent('dekcom:themechange', { detail: { theme: nextDark ? 'dark' : 'light' } }));
      };

      if (typeof document.startViewTransition === 'function' && !reducedMotion) {
        root.classList.add('disable-transitions');
        const vt = document.startViewTransition(() => {
          applyTheme();
        });
        vt.finished.finally(() => {
          root.classList.remove('disable-transitions');
        });
      } else {
        root.classList.add('disable-transitions');
        applyTheme();
        void root.offsetHeight;
        requestAnimationFrame(() => {
          root.classList.remove('disable-transitions');
        });
      }
    };

    syncThemeButtons();
    document.addEventListener('click', (e) => {
      const btn = e.target.closest?.('[data-theme-toggle]');
      if (!btn) return;
      e.preventDefault();
      window.toggleDekcomTheme();
    });

    // Dismiss Page Entry Loader cleanly & fast (first visit in session only; repeat loads stay instant)
    const pageLoader = document.getElementById('pageLoader');
    if (pageLoader) {
      const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
      const alreadySeen = (() => {
        try {
          return sessionStorage.getItem('dekcom_seen_loader') === '1';
        } catch (_) {
          return false;
        }
      })();
      const hideLoader = () => {
        try {
          sessionStorage.setItem('dekcom_seen_loader', '1');
        } catch (_) {}
        if (pageLoader.classList.contains('is-hidden')) return;
        pageLoader.classList.add('is-hidden');
        setTimeout(() => {
          pageLoader.hidden = true;
        }, reducedMotion || alreadySeen ? 0 : 260);
      };
      if (reducedMotion || alreadySeen) {
        pageLoader.hidden = true;
        pageLoader.classList.add('is-hidden');
      } else {
        let readyFired = false;
        const scheduleHide = (delay) => {
          if (readyFired) return;
          readyFired = true;
          setTimeout(hideLoader, delay);
        };
        if (document.readyState === 'complete') {
          scheduleHide(120);
        } else {
          window.addEventListener('load', () => scheduleHide(120), { once: true });
          setTimeout(() => scheduleHide(0), 650);
        }
      }
    }

    // Show slim top route progress bar on internal navigation clicks
    const routeBar = document.getElementById('topRouteProgress');
    if (routeBar) {
      document.addEventListener('click', (e) => {
        const a = e.target.closest?.('a[href]');
        if (!a) return;
        const href = a.getAttribute('href') || '';
        if (
          href === '' ||
          href.startsWith('#') ||
          href.startsWith('javascript:') ||
          a.target === '_blank' ||
          a.hasAttribute('download') ||
          a.hasAttribute('data-nav-cart') ||
          e.ctrlKey || e.metaKey || e.shiftKey || e.altKey
        ) {
          return;
        }
        routeBar.classList.add('is-active');
      });
      window.addEventListener('pageshow', () => routeBar.classList.remove('is-active'));
    }

    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const targetId = btn.getAttribute('data-toggle-password');
        const input = targetId ? document.getElementById(targetId) : null;
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน');
        const icon = btn.querySelector('i');
        if (icon) {
          icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        }
      });
    });

    // Global Accessible Confirmation Modal helper (replaces native window.confirm on [data-confirm])
    const confirmModalEl = document.getElementById('dcConfirmModal');
    let confirmModalInst = null;
    let pendingConfirmResolve = null;

    if (confirmModalEl && window.bootstrap?.Modal) {
      confirmModalInst = new window.bootstrap.Modal(confirmModalEl);
      const okBtn = document.getElementById('dcConfirmOkBtn');
      okBtn?.addEventListener('click', () => {
        const cb = pendingConfirmResolve;
        pendingConfirmResolve = null;
        confirmModalInst.hide();
        cb?.(true);
      });
      confirmModalEl.addEventListener('hidden.bs.modal', () => {
        if (pendingConfirmResolve) {
          const cb = pendingConfirmResolve;
          pendingConfirmResolve = null;
          cb(false);
        }
      });
    }

    window.dcConfirmAction = function(message, opts = {}) {
      if (!confirmModalInst) {
        return Promise.resolve(window.confirm(message));
      }
      const titleEl = document.getElementById('dcConfirmTitle');
      const msgEl = document.getElementById('dcConfirmMessage');
      const okBtn = document.getElementById('dcConfirmOkBtn');
      const iconWrap = document.getElementById('dcConfirmIconWrap');
      const iconEl = document.getElementById('dcConfirmIcon');
      const tone = opts.tone || 'danger';

      if (titleEl) titleEl.textContent = opts.title || 'ยืนยันการดำเนินการ';
      if (msgEl) msgEl.textContent = message;
      if (okBtn) {
        okBtn.textContent = opts.confirmText || 'ยืนยัน';
        okBtn.className = tone === 'success' ? 'btn btn-success px-4' : (tone === 'danger' ? 'btn btn-danger px-4' : 'btn btn-o px-4');
      }
      if (iconWrap && iconEl) {
        if (tone === 'success') {
          iconWrap.style.background = 'var(--color-success-soft)';
          iconWrap.style.color = 'var(--color-success)';
          iconEl.className = 'bi bi-check-circle-fill';
        } else {
          iconWrap.style.background = 'var(--color-danger-soft)';
          iconWrap.style.color = 'var(--color-danger)';
          iconEl.className = 'bi bi-exclamation-triangle-fill';
        }
      }

      return new Promise((resolve) => {
        pendingConfirmResolve = resolve;
        confirmModalInst.show();
      });
    };

    // Intercept clicks on buttons/forms with data-confirm (preserves button name/value payload 100%)
    document.addEventListener('click', (e) => {
      const btn = e.target.closest?.('button[data-confirm], input[type="submit"][data-confirm]');
      if (!btn || btn.dataset.confirmedOnce === '1') return;
      const form = btn.form || btn.closest('form');
      if (!form) return;
      e.preventDefault();
      const msg = btn.getAttribute('data-confirm') || 'ยืนยันการดำเนินการนี้?';
      const tone = btn.getAttribute('data-confirm-tone') || 'danger';
      const title = btn.getAttribute('data-confirm-title') || 'ยืนยันการดำเนินการ';
      const confirmText = btn.getAttribute('data-confirm-ok') || 'ยืนยัน';
      window.dcConfirmAction(msg, { tone, title, confirmText }).then((ok) => {
        if (!ok) return;
        btn.dataset.confirmedOnce = '1';
        if (typeof form.requestSubmit === 'function') {
          form.requestSubmit(btn);
        } else {
          if (btn.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = btn.name;
            hidden.value = btn.value;
            form.appendChild(hidden);
          }
          form.submit();
        }
      });
    });

    // Global Non-Intrusive Form Submit Loading Feedback & Double-Submit Guard
    document.addEventListener('submit', (e) => {
      const form = e.target;
      if (!(form instanceof HTMLFormElement)) return;
      if ((form.method || 'get').toLowerCase() !== 'post') return;
      if (form.hasAttribute('data-no-loading') || form.id === 'sf') return;

      if (form.dataset.dcSubmitting === '1') {
        e.preventDefault();
        return;
      }
      form.dataset.dcSubmitting = '1';

      const submitter = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
      if (submitter && submitter instanceof HTMLButtonElement) {
        if (!submitter.dataset.origHtml) {
          submitter.dataset.origHtml = submitter.innerHTML;
        }
        setTimeout(() => {
          submitter.disabled = true;
          submitter.setAttribute('aria-busy', 'true');
          submitter.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>กำลังดำเนินการ...';
        }, 0);
      }
      window.addEventListener('pageshow', () => {
        delete form.dataset.dcSubmitting;
        if (submitter && submitter instanceof HTMLButtonElement && submitter.dataset.origHtml) {
          submitter.disabled = false;
          submitter.removeAttribute('aria-busy');
          submitter.innerHTML = submitter.dataset.origHtml;
        }
      }, { once: true });
    });
  });
})();
