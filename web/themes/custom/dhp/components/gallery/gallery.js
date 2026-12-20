/**
 * @file
 * Product gallery: thumbnails switch the main image (from the prototype).
 */
((Drupal, once) => {
  Drupal.behaviors.dhpGallery = {
    attach(context) {
      once('dhp-gallery', '[data-gallery]', context).forEach((gallery) => {
        const main = gallery.querySelector('[data-gallery-main]');
        const thumbs = gallery.querySelectorAll('[data-gallery-thumb]');
        thumbs.forEach((thumb) => {
          thumb.addEventListener('click', () => {
            main.src = thumb.dataset.src;
            main.alt = thumb.dataset.alt || '';
            thumbs.forEach((t) => t.setAttribute('aria-current', String(t === thumb)));
          });
        });
      });
    },
  };
})(Drupal, once);
