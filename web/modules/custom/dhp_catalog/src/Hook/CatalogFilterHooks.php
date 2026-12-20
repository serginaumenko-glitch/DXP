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
   * Exposed taxonomy filters of the views built in this request.
   *
   * @var array<string, string>
   *   Filter identifier => vocabulary.
   */
  private array $filters = [];

  public function __construct(
    private readonly TermSlug $termSlug,
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * Implements hook_views_pre_view(): readable, forgiving catalog filters.
   *
   * Links use readable URLs (?category=ruchni-ustanovki, ?metal=alyuminiy);
   * the exposed filters need term IDs. Applies to every exposed taxonomy
   * filter; term IDs still work.
   *
   * A value no filter or sort option matches (?metal=, ?sort_by=x, an old
   * or mistyped link) is dropped: the list shows unfiltered, in the default
   * order. Left in, it fails the exposed form's validation and Views aborts
   * with an empty list and an error.
   */
  #[Hook('views_pre_view')]
  public function viewsPreView(ViewExecutable $view, string $display_id, array &$args): void {
    $input = $view->getExposedInput();
    $drop = [];
    foreach ($view->getHandlers('filter', $display_id) as $filter) {
      $key = $filter['expose']['identifier'] ?? '';
      if (empty($filter['exposed']) || empty($filter['vid']) || $key === '') {
        continue;
      }
      // The filter chips of this view link with slugs too.
      $this->filters[$key] = $filter['vid'];
      // «All» is the filter's «any» value.
      if (!array_key_exists($key, $input) || $input[$key] === 'All') {
        continue;
      }
      $tid = $this->termId($filter['vid'], $input[$key]);
      if ($tid === NULL) {
        $drop[] = $key;
      }
      elseif ($input[$key] !== (string) $tid) {
        $input[$key] = (string) $tid;
      }
    }
    if (isset($input['sort_by']) && !in_array($input['sort_by'], $this->sortKeys($view, $display_id), TRUE)) {
      $drop[] = 'sort_by';
    }
    foreach ($drop as $key) {
      unset($input[$key]);
      $this->requestStack->getCurrentRequest()?->query->remove($key);
    }
    if ($input !== $view->getExposedInput()) {
      $view->setExposedInput($input);
    }
  }

  /**
   * Implements hook_preprocess_HOOK() for bef_links.
   *
   * Filter chips link to readable URLs: ?metal=alyuminiy instead of
   * ?metal=37, for every exposed taxonomy filter of the view (collected in
   * viewsPreView(), which turns the slugs back into IDs).
   */
  #[Hook('preprocess_bef_links', order: Order::Last)]
  public function preprocessBefLinks(array &$variables): void {
    if (!$this->filters) {
      return;
    }
    $slugs = array_map($this->termSlug->map(...), $this->filters);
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
   * The ?sort_by= values of the display's exposed sorts.
   *
   * @return list<string>
   *   Sort keys.
   */
  private function sortKeys(ViewExecutable $view, string $display_id): array {
    $keys = [];
    foreach ($view->getHandlers('sort', $display_id) as $id => $sort) {
      if (!empty($sort['exposed'])) {
        $keys[] = (string) ($sort['expose']['field_identifier'] ?? $id);
      }
    }
    return $keys;
  }

  /**
   * The term of a vocabulary a filter value names: its ID or its slug.
   *
   * @param string $vid
   *   The vocabulary.
   * @param mixed $value
   *   The filter value from the request.
   *
   * @return int|null
   *   The term ID, NULL when the value names no term of the vocabulary.
   */
  private function termId(string $vid, mixed $value): ?int {
    if (!is_string($value) || $value === '') {
      return NULL;
    }
    if (ctype_digit($value)) {
      return isset($this->termSlug->map($vid)[(int) $value]) ? (int) $value : NULL;
    }
    return $this->termSlug->find($vid, $value);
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
