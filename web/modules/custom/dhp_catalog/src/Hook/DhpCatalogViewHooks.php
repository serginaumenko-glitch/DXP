<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\Order;
use Drupal\dhp_catalog\ProductData;
use Drupal\dhp_catalog\TermSlug;
use Drupal\node\NodeInterface;
use Drupal\search_api\Query\QueryInterface;
use Drupal\views\ViewExecutable;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Renders products in the "card" view mode with the dxp card components.
 */
final class DhpCatalogViewHooks {

  public function __construct(
    private readonly ProductData $products,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * Implements hook_node_view().
   */
  #[Hook('node_view')]
  public function nodeView(array &$build, NodeInterface $node, EntityViewDisplayInterface $display, string $view_mode): void {
    if (!in_array($view_mode, ['card', 'catalog', 'search_result'], TRUE) || !isset(ProductData::HUBS[$node->bundle()])) {
      return;
    }
    $cache = new CacheableMetadata();
    if ($view_mode === 'search_result') {
      $build['dhp_card'] = [
        '#type' => 'component',
        '#component' => 'dxp:search-result',
        '#props' => $this->products->searchResult($node, $cache),
      ];
      $cache->applyTo($build['dhp_card']);
      return;
    }
    $card = $this->products->card($node, $cache);
    // In the catalog grid spare parts are tiles like the equipment cards.
    if ($view_mode === 'catalog' && $node->bundle() === 'spare_part') {
      $card['props']['variant'] = 'tile';
    }
    $build['dhp_card'] = ['#type' => 'component', '#component' => $card['component'], '#props' => $card['props']];
    $cache->applyTo($build['dhp_card']);
  }

  /**
   * Implements hook_node_presave(): spare parts always sit in «Запчастини».
   *
   * Lets the equipment catalog filter ?category=zapchastini find them.
   */
  #[Hook('node_presave')]
  public function nodePresave(NodeInterface $node): void {
    if ($node->bundle() !== 'spare_part' || !$node->hasField('field_category') || !$node->get('field_category')->isEmpty()) {
      return;
    }
    $terms = $this->entityTypeManager->getStorage('taxonomy_term')->loadByProperties([
      'vid' => 'equipment_category',
      'name' => 'Запчастини',
    ]);
    if ($terms) {
      $node->set('field_category', reset($terms));
    }
  }

  /**
   * Implements hook_views_pre_view(): catalog filters accept term slugs.
   *
   * The slug is the transliterated term name (TermSlug).
   *
   * Menu links use readable URLs (?category=ruchni-ustanovki,
   * ?direction=galvanika); the exposed filters need term IDs.
   */
  #[Hook('views_pre_view')]
  public function viewsPreView(ViewExecutable $view, string $display_id, array &$args): void {
    // Every exposed taxonomy filter of the display: identifier => vocabulary.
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
      if (!empty($input[$key]) && !ctype_digit($input[$key])) {
        $changed = TRUE;
        $tid = TermSlug::find($vid, $input[$key]);
        if ($tid) {
          $input[$key] = (string) $tid;
        }
        else {
          // Unknown slug (old or mistyped link): show the unfiltered list.
          unset($input[$key]);
          $this->requestStack->getCurrentRequest()->query->remove($key);
        }
      }
    }
    if (!$changed) {
      return;
    }
    $view->setExposedInput($input);
  }

  /**
   * Implements hook_preprocess_HOOK() for bef_links.
   *
   * Filter chips link to readable URLs: ?category=ruchni-ustanovki instead
   * of ?category=1 (slugs are turned back into IDs in viewsPreView()).
   */
  #[Hook('preprocess_bef_links', order: Order::Last)]
  public function preprocessBefLinks(array &$variables): void {
    $slugs = ['category' => TermSlug::map('equipment_category'), 'direction' => TermSlug::map('chem_direction')];
    foreach ($variables['links'] ?? [] as $value => $link) {
      $url = $link['#attributes']['data-url'] ?? NULL;
      if (!$url || !str_contains($url, '?')) {
        continue;
      }
      [$path, $query_string] = explode('?', $url, 2);
      parse_str(html_entity_decode($query_string), $query);
      foreach ($slugs as $key => $map) {
        if (isset($query[$key]) && is_scalar($query[$key]) && isset($map[$query[$key]])) {
          $query[$key] = $map[$query[$key]];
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
