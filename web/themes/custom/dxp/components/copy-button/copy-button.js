/**
 * @file
 * Copy-to-clipboard buttons (phone, email, article), from the prototype.
 */
((Drupal, once) => {
  Drupal.behaviors.dxpCopyButton = {
    attach(context) {
      once('dxp-copy', '[data-copy]', context).forEach((button) => {
        button.addEventListener('click', () => {
          if (!navigator.clipboard?.writeText) {
            return;
          }
          const label = button.dataset.copyLabel || button.textContent;
          navigator.clipboard.writeText(button.dataset.copy).then(() => {
            button.textContent = button.dataset.copyDone;
            setTimeout(() => { button.textContent = label; }, 1400);
          }, () => {});
        });
      });
    },
  };
})(Drupal, once);
