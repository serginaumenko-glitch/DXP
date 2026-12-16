<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\Order;
use Drupal\dhp_catalog\TermSlug;
use Drupal\search_api\Query\QueryInterface;
use Drupal\views\ViewExecutable;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Readable catalog filters (term slugs) and search query tweaks.
 */
final class CatalogFilterHooks {

  /**
   * Filter chips that link with slugs: query key => vocabulary.
   */
  private const SLUG_FILTERS = ['category' => 'equipment_category', 'direction' => 'chem_direction'];

  public function __construct(
    private readonly TermSlug $termSlug,
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * Implements hook_views_pre_view(): catalog filters accept term slugs.
   *
   * Menu links use readable URLs (?category=ruchni-ustanovki,
   * ?direction=galvanika); the exposed filters need term IDs. Applies to
   * every exposed taxonomy filter.
   */
  #[Hook('views_pre_view')]
  public function viewsPreView(ViewExecutable $view, string $display_id, array &$args): void {
    // Exposed taxonomy filters of the display: identifier => vocabulary.
    $map = [];
    foreach ($view->getHandlers('filter', $display_id) as $filter) {
      if (!empty($filter['exposed']) && !empty($filter['vid']) && !empty($filter['expose']['identifier'])) {
        $map[$filter['expose']['identifier']] = $filter['vid'];
      }
    }
    if (!$map) {
      return;
    }
    $input = $view->getExposedInput();
    $changed = FALSE;
    foreach ($map as $key => $vid) {
      if (empty($input[$key]) || ctype_digit($input[$key])) {
        continue;
      }
      $changed = TRUE;
      $tid = $this->termSlug->find($vid, $input[$key]);
      if ($tid) {
        $input[$key] = (string) $tid;
      }
      else {
        // Unknown slug (old or mistyped link): show the unfiltered list.
        unset($input[$key]);
        $this->requestStack->getCurrentRequest()?->query->remove($key);
      }
    }
    if ($changed) {
      $view->setExposedInput($input);
    }
  }

  /**
   * Implements hook_preprocess_HOOK() for bef_links.
   *
   * Filter chips link to readable URLs: ?category=ruchni-ustanovki instead
   * of ?category=1 (slugs are turned back into IDs in viewsPreView()).
   */
  #[Hook('preprocess_bef_links', order: Order::Last)]
  public function preprocessBefLinks(array &$variables): void {
    $slugs = array_map($this->termSlug->map(...), self::SLUG_FILTERS);
    foreach ($variables['links'] ?? [] as $value => $link) {
      $url = $link['#attributes']['data-url'] ?? NULL;
      if (!is_string($url) || !str_contains($url, '?')) {
        continue;
      }
      [$path, $query_string] = explode('?', $url, 2);
      parse_str(html_entity_decode($query_string), $query);
      foreach ($slugs as $key => $map) {
        if (isset($query[$key]) && is_scalar($query[$key]) && isset($map[(int) $query[$key]])) {
          $query[$key] = $map[(int) $query[$key]];
        }
      }
      $new = $path . '?' . http_build_query($query);
      $variables['links'][$value]['#attributes']['data-url'] = $new;
      // BEF copies the links into the element before this runs.
      if (isset($variables['element'][$value]['#attributes'])) {
        $variables['element'][$value]['#attributes']['data-url'] = $new;
      }
    }
  }

  /**
   * Implements hook_search_api_query_alter().
   *
   * Paints store the RAL code as digits only: «RAL 9005» or «RAL9005» in a
   * query searches for «9005».
   */
  #[Hook('search_api_query_alter')]
  public function searchApiQueryAlter(QueryInterface $query): void {
    $keys = $query->getOriginalKeys();
    if (is_string($keys) && preg_match('/\bral\s*\d{4}\b/iu', $keys)) {
      $query->keys(preg_replace('/\bral\s*(\d{4})\b/iu', '$1', $keys));
    }
  }

}
