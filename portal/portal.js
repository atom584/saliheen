(() => {
  const body = document.body;
  const menuBtn = document.getElementById('menuBtn');
  const closeBtn = document.getElementById('sbClose');
  const scrim = document.getElementById('scrim');
  const sidebar = document.getElementById('sidebar');

  const openNav = () => {
    body.classList.add('nav-open');
    if (menuBtn) menuBtn.setAttribute('aria-expanded', 'true');
  };

  const closeNav = () => {
    body.classList.remove('nav-open');
    if (menuBtn) menuBtn.setAttribute('aria-expanded', 'false');
  };

  if (menuBtn) menuBtn.addEventListener('click', () => {
    body.classList.contains('nav-open') ? closeNav() : openNav();
  });
  if (closeBtn) closeBtn.addEventListener('click', closeNav);
  if (scrim) scrim.addEventListener('click', closeNav);

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && body.classList.contains('nav-open')) {
      closeNav();
      if (menuBtn) menuBtn.focus();
    }
  });

  if (sidebar) {
    sidebar.querySelectorAll('.sb-link').forEach((link) => {
      link.addEventListener('click', (event) => {
        if (link.getAttribute('href') === '#') event.preventDefault();
        sidebar.querySelectorAll('.sb-link').forEach((item) => {
          item.classList.remove('active');
          item.removeAttribute('aria-current');
        });
        link.classList.add('active');
        link.setAttribute('aria-current', 'page');
        closeNav();
      });
    });
  }
})();

(() => {
  const openEditor = () => document.querySelector('details.row-editor[open]');

  document.addEventListener('toggle', (event) => {
    const details = event.target;
    if (!(details instanceof HTMLDetailsElement) || !details.classList.contains('row-editor') || !details.open) return;
    document.querySelectorAll('details.row-editor[open]').forEach((other) => {
      if (other !== details) other.open = false;
    });
  }, true);

  document.addEventListener('click', (event) => {
    const open = openEditor();
    if (!open) return;
    if (event.target.closest('[data-close-details]')) {
      open.open = false;
      return;
    }
    if (event.target.closest('summary') || event.target.closest('.admin-request-form')) return;
    open.open = false;
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const open = openEditor();
    if (open) open.open = false;
  });
})();

(() => {
  const form = document.querySelector('[data-issue-form]');
  if (!form) return;
  const pkg = form.querySelector('select[name="package_id"]');
  const amount = form.querySelector('input[name="amount"]');
  if (!pkg || !amount) return;

  let autoFilled = false;

  pkg.addEventListener('change', () => {
    const price = pkg.selectedOptions[0]?.dataset.price || '';
    if (price === '') {
      if (autoFilled) {
        amount.value = '';
        autoFilled = false;
      }
      return;
    }
    if (amount.value.trim() === '' || autoFilled) {
      amount.value = price;
      autoFilled = true;
    }
  });

  amount.addEventListener('input', () => {
    autoFilled = false;
  });
})();

(() => {
  document.querySelectorAll('[data-section]').forEach((section) => {
    const body = section.querySelector('[data-section-body]');
    const toggle = section.querySelector('[data-section-toggle]');
    if (!body || !toggle) return;

    const key = 'saliheen.section.' + (section.dataset.sectionScope || 'client') + '.' + (section.dataset.sectionId || 'section');

    const setCollapsed = (collapsed, persist = true) => {
      body.hidden = collapsed;
      section.classList.toggle('is-collapsed', collapsed);
      toggle.setAttribute('aria-expanded', String(!collapsed));
      toggle.textContent = collapsed ? 'Open' : 'Hide';
      if (persist) {
        try {
          localStorage.setItem(key, collapsed ? '1' : '0');
        } catch {}
      }
    };

    let saved = null;
    try {
      saved = localStorage.getItem(key);
    } catch {}
    setCollapsed(saved === '1', false);

    toggle.addEventListener('click', () => setCollapsed(!body.hidden));
  });
})();

(() => {
  const storageKey = (card) => 'saliheen.convo.' + (card.dataset.convoScope ? card.dataset.convoScope + '.' : '') + (card.dataset.convoId || 'default');

  document.querySelectorAll('[data-convo]').forEach((card) => {
    const body = card.querySelector('[data-convo-body]');
    const toggle = card.querySelector('[data-convo-toggle]');
    if (!body || !toggle) return;

    const thread = card.querySelector('[data-convo-thread]');
    const jump = card.querySelector('[data-convo-jump]');
    const key = storageKey(card);

    const scrollLatest = (behavior = 'smooth') => {
      if (thread) thread.scrollTo({ top: thread.scrollHeight, behavior });
    };

    const syncJump = () => {
      if (!jump || !thread) return;
      const away = thread.scrollHeight - thread.scrollTop - thread.clientHeight > 48;
      jump.hidden = !away;
    };

    const setCollapsed = (collapsed, persist = true) => {
      body.hidden = collapsed;
      card.classList.toggle('is-collapsed', collapsed);
      toggle.setAttribute('aria-expanded', String(!collapsed));
      toggle.textContent = collapsed ? 'Show conversation' : 'Hide';
      if (persist) {
        try {
          localStorage.setItem(key, collapsed ? '1' : '0');
        } catch {}
      }
      if (!collapsed) {
        requestAnimationFrame(() => {
          scrollLatest('instant');
          syncJump();
        });
      }
    };

    let saved = null;
    try {
      saved = localStorage.getItem(key);
    } catch {}
    setCollapsed(saved === '1', false);

    if (thread) {
      thread.addEventListener('scroll', syncJump, { passive: true });
      requestAnimationFrame(() => {
        if (!body.hidden) scrollLatest('instant');
        syncJump();
      });
    }

    toggle.addEventListener('click', () => setCollapsed(!body.hidden));

    if (jump) {
      jump.addEventListener('click', () => {
        scrollLatest();
        window.setTimeout(syncJump, 420);
      });
    }
  });
})();

(() => {
  const bar = document.querySelector('.doc-filter');
  if (!bar) return;
  const buttons = Array.from(bar.querySelectorAll('button[data-doc-filter]'));
  const rows = Array.from(document.querySelectorAll('[data-doc-row]'));
  const apply = (filter) => {
    rows.forEach((row) => {
      row.hidden = filter !== 'all' && row.dataset.source !== filter;
    });
    buttons.forEach((button) => {
      const active = button.dataset.docFilter === filter;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  };
  buttons.forEach((button) => {
    button.addEventListener('click', () => apply(button.dataset.docFilter));
  });
})();
