/* Shared UI behaviour: theme toggle, mobile menu, nav border on scroll. */
(() => {
  'use strict';

  const root = document.documentElement;
  const header = document.getElementById('site-header');
  const themeBtn = document.querySelector('.theme-toggle');
  const menuBtn = document.querySelector('.nav-toggle');
  const KEY = 'app-theme';

  const applyTheme = (theme) => {
    root.dataset.theme = theme;
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.content = theme === 'dark' ? '#000000' : '#fafafa';
    if (themeBtn) themeBtn.setAttribute('aria-pressed', String(theme === 'dark'));
  };

  applyTheme(root.dataset.theme === 'dark' ? 'dark' : 'light');

  themeBtn?.addEventListener('click', () => {
    const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
    applyTheme(next);
    try { localStorage.setItem(KEY, next); } catch (e) {}
  });

  const setMenu = (open) => {
    if (!header || !menuBtn) return;
    header.classList.toggle('menu-open', open);
    menuBtn.setAttribute('aria-expanded', String(open));
    const label = open ? menuBtn.dataset.labelClose : menuBtn.dataset.labelOpen;
    if (label) menuBtn.setAttribute('aria-label', label);
  };

  menuBtn?.addEventListener('click', () => setMenu(!header.classList.contains('menu-open')));
  header?.querySelectorAll('.primary-nav a').forEach((a) => a.addEventListener('click', () => setMenu(false)));
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setMenu(false); });
  matchMedia('(min-width: 1381px)').addEventListener('change', () => setMenu(false));

  // Copy buttons on Wi-Fi cards (name / password). The clipboard API needs
  // HTTPS or localhost, so fall back to a hidden textarea on plain http.
  const copyText = async (text) => {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(text);
      return;
    }
    const area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    document.execCommand('copy');
    area.remove();
  };

  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('.copy-btn[data-copy]');
    if (!btn) return;
    const label = btn.textContent;
    try {
      await copyText(btn.dataset.copy);
      btn.textContent = btn.dataset.done || '✓';
      btn.classList.add('is-done');
      setTimeout(() => { btn.textContent = label; btn.classList.remove('is-done'); }, 1500);
    } catch (err) { /* leave the text visible so it can be copied by hand */ }
  });

  // Account menu (<details>): close on outside click or Escape.
  const userMenu = document.querySelector('.user-menu');
  document.addEventListener('click', (e) => {
    if (userMenu?.open && !userMenu.contains(e.target)) userMenu.open = false;
  });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && userMenu) userMenu.open = false; });

  // Live filter: <input data-filter> hides every [data-filter-item] whose text
  // does not contain the query, and hides a [data-filter-group] left empty.
  document.querySelectorAll('input[data-filter]').forEach((input) => {
    const items = [...document.querySelectorAll('[data-filter-item]')];
    const groups = [...document.querySelectorAll('[data-filter-group]')];
    const none = document.getElementById(input.dataset.filter || '');
    const run = () => {
      const q = input.value.trim().toLowerCase();
      let shown = 0;
      items.forEach((el) => {
        const text = (el.dataset.filterItem || el.textContent).toLowerCase();
        const ok = q === '' || text.includes(q);
        el.hidden = !ok;
        if (ok) shown++;
      });
      groups.forEach((g) => {
        const own = g.querySelectorAll('[data-filter-item]');
        if (own.length) g.hidden = q !== '' && ![...own].some((el) => !el.hidden);
      });
      if (none) none.hidden = q === '' || shown > 0;
    };
    input.addEventListener('input', run);
    run();
  });

  const syncScroll = () => header?.classList.toggle('is-scrolled', scrollY > 4);
  syncScroll();
  addEventListener('scroll', syncScroll, { passive: true });
})();
