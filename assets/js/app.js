document.addEventListener('DOMContentLoaded', () => {
  // 1. Search Filter pada Materi
  const search = document.getElementById('courseSearch');
  if (search) {
    search.addEventListener('input', () => {
      const term = search.value.toLowerCase();
      document.querySelectorAll('.searchable').forEach(card => {
        card.style.display = card.innerText.toLowerCase().includes(term) ? '' : 'none';
      });
    });
  }

  // 2. Quiz Type Toggle (Esai vs Pilihan Ganda)
  const initQuizType = () => {
    const typeSelects = document.querySelectorAll('#quizType, select[name="tipe"]');
    typeSelects.forEach(type => {
      const form = type.closest('form');
      const pg = form ? form.querySelector('#pgFields, .pg-fields') : document.getElementById('pgFields');
      if (pg) {
        const update = () => {
          pg.hidden = type.value !== 'pg';
        };
        type.addEventListener('change', update);
        update();
      }
    });
  };
  initQuizType();

  // 4. Dark Mode Switch (Global Scope across all pages)
  const isDark = localStorage.getItem('lumora-dark') === '1';
  document.body.classList.toggle('dark-mode', isDark);
  document.documentElement.classList.toggle('dark-mode', isDark);

  const dark = document.getElementById('darkMode');
  if (dark) {
    dark.checked = isDark;
    dark.addEventListener('change', () => {
      const active = dark.checked;
      document.body.classList.toggle('dark-mode', active);
      document.documentElement.classList.toggle('dark-mode', active);
      localStorage.setItem('lumora-dark', active ? '1' : '0');
    });
  }

  // 5. Modal Overlay System (Open, Close, Esc, Click-Outside)
  const openModal = (modalId) => {
    const modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.add('is-open');
      document.body.style.overflow = 'hidden';
      const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
      if (firstInput) setTimeout(() => firstInput.focus(), 100);
    }
  };

  const closeModal = (modal) => {
    if (modal) {
      modal.classList.remove('is-open');
      document.body.style.overflow = '';
    }
  };

  // Trigger tombol open
  document.addEventListener('click', (e) => {
    const openBtn = e.target.closest('[data-open]');
    if (openBtn) {
      e.preventDefault();
      const targetId = openBtn.getAttribute('data-open');
      openModal(targetId);
      return;
    }

    // Trigger tombol close
    const closeBtn = e.target.closest('[data-close]');
    if (closeBtn) {
      e.preventDefault();
      const modal = closeBtn.closest('.modal-overlay');
      closeModal(modal);
      return;
    }

    // Klik di luar kartu modal (pada backdrop)
    if (e.target.classList.contains('modal-overlay')) {
      closeModal(e.target);
    }
  });

  // Tombol Escape keyboard
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const openModalEl = document.querySelector('.modal-overlay.is-open');
      if (openModalEl) closeModal(openModalEl);
    }
  });

  // Cek parameter URL untuk auto-open modal (?action=create)
  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.get('action') === 'create') {
    const defaultModal = document.querySelector('.modal-overlay');
    if (defaultModal) {
      openModal(defaultModal.id);
    }
  }

  // 6. Anti-Fatigue: AJAX Inline Grading for Teacher (No Page Reload)
  const initAjaxGrading = () => {
    document.addEventListener('submit', async (e) => {
      const form = e.target.closest('.grade-form, .inline-grade-form');
      if (!form) return;

      e.preventDefault();

      const btn = form.querySelector('button[type="submit"]');
      const input = form.querySelector('input[name="score"]');
      const originalBtnText = btn ? btn.textContent : 'Simpan';

      if (!input || input.value.trim() === '') return;

      // Prevent double submit
      if (btn) {
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';
      }

      const formData = new FormData(form);
      formData.append('is_ajax', '1');

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: formData
        });

        const data = await response.json();

        if (data.success) {
          if (btn) {
            btn.textContent = '✓ Tersimpan';
            btn.style.backgroundColor = 'var(--success, #15803d)';
            btn.style.borderColor = 'var(--success, #15803d)';
          }

          // Jika berada di tabel evaluasi (umum/kuis.php)
          const row = form.closest('tr');
          if (row) {
            const statusCell = row.children[4]; // Kolom STATUS NILAI
            if (statusCell) {
              statusCell.innerHTML = `<strong style="font-size: 15px; color: var(--ink);">${data.score}</strong> <small class="muted">/ 100</small>`;
            }
          }

          // Jika berada di dashboard guru (guru/guru.php)
          const pendingCard = form.closest('.pending-card');
          if (pendingCard) {
            pendingCard.style.transition = 'all 0.4s ease';
            pendingCard.style.borderColor = 'var(--success-border, #bbf7d0)';
            pendingCard.style.backgroundColor = 'var(--success-bg, #ecfdf5)';
            setTimeout(() => {
              pendingCard.style.opacity = '0';
              pendingCard.style.transform = 'translateY(-10px)';
              setTimeout(() => {
                const list = pendingCard.parentElement;
                pendingCard.remove();
                if (list && list.querySelectorAll('.pending-card').length === 0) {
                  list.innerHTML = '<div class="empty-state" style="padding: 24px; text-align: center; color: var(--muted);"><p>✓ Semua tugas esai telah dinilai. Kerja bagus!</p></div>';
                }
              }, 400);
            }, 1000);
          }

          setTimeout(() => {
            if (btn) {
              btn.disabled = false;
              btn.textContent = 'Simpan';
              btn.style.backgroundColor = '';
              btn.style.borderColor = '';
            }
          }, 2000);
        } else {
          alert(data.message || 'Gagal menyimpan nilai.');
          if (btn) {
            btn.disabled = false;
            btn.textContent = originalBtnText;
          }
        }
      } catch (err) {
        console.error('AJAX Grading Error, fallback to form submit:', err);
        form.submit();
      }
    });
  };
  initAjaxGrading();

  // 7. Lucide Icons Initialization
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }

  // 8. Smooth Scroll Engine with Lenis
  let lenisInstance = null;
  if (typeof window.Lenis !== 'undefined') {
    lenisInstance = new Lenis({
      duration: 1.1,
      easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
      orientation: 'vertical',
      smoothWheel: true,
      wheelMultiplier: 0.9,
      touchMultiplier: 1.5,
    });

    function raf(time) {
      lenisInstance.raf(time);
      requestAnimationFrame(raf);
    }
    requestAnimationFrame(raf);
  }

  // 9. GSAP & ScrollTrigger Animations & Motion Design
  if (window.gsap) {
    if (window.ScrollTrigger) {
      gsap.registerPlugin(ScrollTrigger);

      // Integrate Lenis with GSAP ScrollTrigger
      if (lenisInstance) {
        lenisInstance.on('scroll', ScrollTrigger.update);
        gsap.ticker.add((time) => {
          lenisInstance.raf(time * 1000);
        });
        gsap.ticker.lagSmoothing(0);
      }
    }

    // Hero / Welcome row entrance animation
    const welcomeRow = document.querySelector('.welcome-row, .student-hero');
    if (welcomeRow) {
      gsap.from(welcomeRow, {
        opacity: 0,
        y: 24,
        duration: 0.65,
        ease: 'power3.out'
      });
    }

    // Staggered Cards Animation (Stats, Course Grid, Quiz Cards, Action Cards)
    const cardSelectors = [
      '.stats-grid .stat-card',
      '.course-grid .course-card',
      '.quiz-list .quiz-card',
      '.teacher-actions .action-card',
      '.pending-eval-list .pending-card',
      '.progress-streak-grid .panel'
    ];

    cardSelectors.forEach(selector => {
      const cards = document.querySelectorAll(selector);
      if (cards.length > 0) {
        if (window.ScrollTrigger) {
          gsap.from(cards, {
            scrollTrigger: {
              trigger: cards[0].parentElement,
              start: 'top 88%',
              toggleActions: 'play none none none'
            },
            opacity: 0,
            y: 20,
            stagger: 0.08,
            duration: 0.55,
            ease: 'power2.out',
            clearProps: 'opacity,transform'
          });
        } else {
          gsap.from(cards, {
            opacity: 0,
            y: 20,
            stagger: 0.08,
            duration: 0.55,
            ease: 'power2.out',
            clearProps: 'opacity,transform'
          });
        }
      }
    });

    // Interactive Hover Motion for Cards & Buttons
    const interactiveCards = document.querySelectorAll('.course-card, .action-card, .stat-card');
    interactiveCards.forEach(card => {
      card.addEventListener('mouseenter', () => {
        gsap.to(card, { y: -3, duration: 0.22, ease: 'power2.out', overwrite: 'auto' });
      });
      card.addEventListener('mouseleave', () => {
        gsap.to(card, { y: 0, duration: 0.25, ease: 'power2.out', overwrite: 'auto' });
      });
    });

    // Login Shell Entrance
    const loginShell = document.querySelector('.login-shell');
    if (loginShell) {
      gsap.from('.login-intro', { opacity: 0, x: -30, duration: 0.7, ease: 'power3.out' });
      gsap.from('.login-card', { opacity: 0, x: 30, duration: 0.7, delay: 0.1, ease: 'power3.out' });
    }
  }
});
