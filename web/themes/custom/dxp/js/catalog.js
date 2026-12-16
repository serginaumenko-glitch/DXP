/**
 * @file
 * Catalog views: filter panel, AJAX loading state and scrolling.
 *
 * - The <details> filter panel collapses on phones only.
 * - AJAX (filters, sort, pager): the results fade under a spinner instead of
 *   core's throbber next to the clicked chip.
 * - Views scrolls to the top of the view after every AJAX response, so the
 *   page jumped to the title band on each filter click. Now the page stays
 *   put, unless the first results are above the screen (scrolled down, or
 *   fewer results made the page shorter): then they scroll into view, just
 *   under the sticky header.
 */
((Drupal, once) => {
  Drupal.behaviors.dxpCatalogFilters = {
    attach(context) {
      const desktop = window.matchMedia('(min-width: 1024px)');
      once('dxp-filters', '[data-dxp-filters]', context).forEach((details) => {
        const sync = () => { if (desktop.matches) { details.open = true; } };
        sync();
        desktop.addEventListener('change', sync);
        // Desktop: the summary is hidden, so the panel cannot be closed.
      });
    },
  };

  if (!Drupal.Ajax || Drupal.Ajax.prototype.dxpCatalog) {
    return;
  }
  const catalogOf = (ajax) => ajax.element?.closest?.('[data-dxp-catalog]') || null;

  // Loading state: on the catalog, not beside the clicked element.
  const beforeSend = Drupal.Ajax.prototype.beforeSend;
  Drupal.Ajax.prototype.beforeSend = function (xhr, settings) {
    const catalog = catalogOf(this);
    if (catalog) {
      this.progress = { type: 'none' };
      catalog.classList.add('is-loading');
      catalog.setAttribute('aria-busy', 'true');
    }
    return beforeSend.call(this, xhr, settings);
  };
  // A successful response replaces the whole view; an error leaves it.
  const error = Drupal.Ajax.prototype.error;
  Drupal.Ajax.prototype.error = function (...args) {
    const catalog = catalogOf(this);
    if (catalog) {
      catalog.classList.remove('is-loading');
      catalog.removeAttribute('aria-busy');
    }
    return error.apply(this, args);
  };
  Drupal.Ajax.prototype.dxpCatalog = true;

  const scrollTop = Drupal.AjaxCommands.prototype.scrollTop;
  Drupal.AjaxCommands.prototype.scrollTop = function (ajax, response) {
    const view = document.querySelector(response.selector);
    if (!view || !view.matches('[data-dxp-catalog]')) {
      return scrollTop.call(this, ajax, response);
    }
    const results = view.querySelector('[data-dxp-results]');
    // Show the first results when they are above the screen.
    if (results && results.getBoundingClientRect().top < 0) {
      const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      results.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto', block: 'start' });
    }
  };
})(Drupal, once);
