/**
 * @file
 * Layout Builder UI.
 *
 * - Wider sidebar: core opens the off-canvas dialog at
 *   OpenOffCanvasDialogCommand's default 300px; use 500px instead. Dialogs
 *   that ask for another width keep it.
 * - Media library dialog: start at the top (upload box), not scrolled down.
 */
((Drupal, once) => {
  const DEFAULT_WIDTH = 300;
  const WIDTH = 500;

  Drupal.behaviors.dxpLayoutBuilderSidebar = {
    attach() {
      if (!once('dxp-lb-sidebar', 'html').length) {
        return;
      }
      window.addEventListener('dialog:beforecreate', (e) => {
        const dialog = e.target;
        if (
          dialog?.id === 'drupal-off-canvas' &&
          e.settings?.drupalOffCanvasPosition !== 'top' &&
          Number.parseInt(e.settings.width, 10) === DEFAULT_WIDTH
        ) {
          // Never wider than the window on small screens.
          e.settings.width = Math.min(WIDTH, window.innerWidth);
        }
      });
      window.addEventListener('dialog:aftercreate', (e) => {
        const content = e.target;
        if (content?.closest?.('.media-library-widget-modal')) {
          // Media library focuses its content after opening, which scrolls it.
          setTimeout(() => { content.scrollTop = 0; }, 100);
        }
      });
    },
  };
})(Drupal, once);
