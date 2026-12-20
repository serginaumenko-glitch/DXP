/**
 * @file
 * Site header behaviour, ported from the prototype (assets/js/app.js):
 * mobile drawer and click/keyboard support for the desktop mega-menu.
 */
((Drupal, once) => {
  function initDrawer(drawer) {
    const backdrop = document.getElementById('drawer-backdrop');
    const openers = document.querySelectorAll('[data-drawer-open]');
    const setOpen = (open) => {
      drawer.classList.toggle('is-open', open);
      if (backdrop) {
        backdrop.hidden = !open;
      }
      openers.forEach((b) => b.setAttribute('aria-expanded', String(open)));
      document.body.style.overflow = open ? 'hidden' : '';
      if (open) {
        drawer.querySelector('[data-drawer-close]')?.focus();
      }
    };
    openers.forEach((b) => b.addEventListener('click', () => setOpen(true)));
    drawer.querySelectorAll('[data-drawer-close]').forEach((b) => b.addEventListener('click', () => setOpen(false)));
    backdrop?.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
        setOpen(false);
        openers[0]?.focus();
      }
    });
  }

  function initMega(items) {
    const closeAll = (except) => {
      items.forEach((li) => {
        if (li !== except) {
          li.classList.remove('is-open');
          li.querySelector(':scope > button')?.setAttribute('aria-expanded', 'false');
        }
      });
    };
    items.forEach((li) => {
      const btn = li.querySelector(':scope > button');
      btn?.addEventListener('click', () => {
        const open = li.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', String(open));
        closeAll(li);
      });
    });
    document.addEventListener('click', (e) => {
      if (!e.target.closest('.has-mega')) {
        closeAll(null);
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeAll(null);
      }
    });
  }

  Drupal.behaviors.dhpSiteHeader = {
    attach(context) {
      once('dhp-drawer', '#drawer', context).forEach(initDrawer);
      const mega = once('dhp-mega', '.has-mega', context);
      if (mega.length) {
        initMega(mega);
      }
    },
  };
})(Drupal, once);
