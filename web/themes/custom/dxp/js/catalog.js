/**
 * @file
 * Catalog filters: the <details> panel collapses on phones only.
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
})(Drupal, once);
