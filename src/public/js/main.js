/* Dashboard — 1 Theme · 2 Navigation & Scroll-Spy · 3 Reveal · 4 Page Transitions */
(() => {
  'use strict';

  const root = document.documentElement;
  const $ = (selector, context = document) => context.querySelector(selector);
  const $$ = (selector, context = document) => [...context.querySelectorAll(selector)];
  const prefersReducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---- 1. Theme: toggle, persistence (localStorage "theme"), live OS changes ---- */
  const THEME_KEY = 'theme';
  const themeToggle = $('#theme-toggle');
  const osDarkQuery = matchMedia('(prefers-color-scheme: dark)');

  function readSavedTheme() {
    try {
      const value = localStorage.getItem(THEME_KEY);
      return value === 'light' || value === 'dark' ? value : null;
    } catch {
      return null;
    }
  }

  function applyTheme(theme) {
    const resolved = theme === 'dark' ? 'dark' : 'light';
    root.dataset.theme = resolved;
    root.dataset.bsTheme = resolved;
    root.style.colorScheme = resolved;

    if (themeToggle) {
      themeToggle.setAttribute('aria-pressed', String(resolved === 'dark'));
      themeToggle.setAttribute(
        'aria-label',
        resolved === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'
      );
    }

    const themeColorMeta = $('meta[name="theme-color"]');
    if (themeColorMeta) {
      themeColorMeta.content = resolved === 'dark' ? '#000000' : '#fbfbfd';
    }
  }

  applyTheme(root.dataset.theme || readSavedTheme() || (osDarkQuery.matches ? 'dark' : 'light'));

  if (themeToggle) {
    themeToggle.addEventListener('click', () => {
      const nextTheme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      root.classList.add('theme-transition');
      applyTheme(nextTheme);
      try {
        localStorage.setItem(THEME_KEY, nextTheme);
      } catch {}
      setTimeout(() => root.classList.remove('theme-transition'), 500);
    });
  }

  osDarkQuery.addEventListener('change', (event) => {
    if (!readSavedTheme()) {
      applyTheme(event.matches ? 'dark' : 'light');
    }
  });

  /* ---- 2. Navigation & Scroll-Spy: sticky header, mobile drawer, active section highlight ---- */
  const nav = $('.nav');
  const menuBtn = $('#menu-toggle');
  const navLinks = $$('.nav__links a');

  function setMenuOpen(isOpen) {
    if (!nav || !menuBtn) return;
    nav.classList.toggle('is-open', isOpen);
    menuBtn.setAttribute('aria-expanded', String(isOpen));
    menuBtn.setAttribute('aria-label', isOpen ? 'Close menu' : 'Open menu');
  }

  if (menuBtn && nav) {
    menuBtn.addEventListener('click', () => {
      setMenuOpen(!nav.classList.contains('is-open'));
    });
  }

  navLinks.forEach((link) => {
    link.addEventListener('click', () => setMenuOpen(false));
  });

  document.addEventListener('click', (event) => {
    if (nav && !nav.contains(event.target)) {
      setMenuOpen(false);
    }
  });

  addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      setMenuOpen(false);
    }
  });

  matchMedia('(min-width: 981px)').addEventListener('change', () => setMenuOpen(false));

  if (nav) {
    const syncScrollBorder = () => nav.classList.toggle('is-scrolled', scrollY > 8);
    syncScrollBorder();
    addEventListener('scroll', syncScrollBorder, { passive: true });
  }

  const sectionLinksById = new Map(
    navLinks
      .filter((a) => a.hash && a.hash.length > 1)
      .map((a) => [a.hash.slice(1), a])
  );
  const sections = $$('.sec');

  if (sectionLinksById.size && sections.length && 'IntersectionObserver' in window) {
    const spyObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          sectionLinksById.forEach((a) => a.removeAttribute('aria-current'));
          sectionLinksById.get(entry.target.id)?.setAttribute('aria-current', 'true');
        });
      },
      { rootMargin: '-40% 0px -55% 0px' }
    );
    sections.forEach((sec) => spyObserver.observe(sec));
  }

  /* ---- 3. Reveal Motion: fade up sections once on entry ---- */
  const revealEls = $$('.reveal');
  if (revealEls.length) {
    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
      revealEls.forEach((el) => el.classList.add('is-visible'));
    } else {
      const revealObserver = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-visible');
              revealObserver.unobserve(entry.target);
            }
          });
        },
        { rootMargin: '0px 0px -8% 0px' }
      );
      revealEls.forEach((el) => revealObserver.observe(el));
    }
  }

  /* ---- 4. Page Transitions: fade out on internal same-site navigation ---- */
  document.addEventListener('click', (event) => {
    const anchor = event.target.closest('a[href]');
    if (
      !anchor ||
      prefersReducedMotion ||
      event.defaultPrevented ||
      event.button !== 0 ||
      event.metaKey ||
      event.ctrlKey ||
      event.shiftKey ||
      event.altKey ||
      anchor.target === '_blank' ||
      anchor.hasAttribute('download')
    ) {
      return;
    }

    const rawHref = anchor.getAttribute('href');
    if (!rawHref || rawHref.startsWith('#') || /^(mailto|tel|javascript):/i.test(rawHref)) {
      return;
    }

    let targetUrl;
    try {
      targetUrl = new URL(anchor.href, location.href);
    } catch {
      return;
    }

    if (
      targetUrl.origin !== location.origin ||
      (targetUrl.pathname === location.pathname && targetUrl.hash)
    ) {
      return;
    }

    event.preventDefault();
    root.classList.add('is-leaving');
    setTimeout(() => {
      location.href = anchor.href;
    }, 180);
  });

  addEventListener('pageshow', (event) => {
    if (event.persisted) {
      root.classList.remove('is-leaving');
    }
  });
})();
