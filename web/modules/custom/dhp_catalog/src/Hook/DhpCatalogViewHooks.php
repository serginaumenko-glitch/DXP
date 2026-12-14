<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\Order;
use Drupal\dhp_catalog\ProductData;
use Drupal\node\NodeInterface;
use Drupal\views\ViewExecutable;

/**
 * Renders products in the "card" view mode with the dxp card components.
 */
final class DhpCatalogViewHooks {

  public function __construct(
    private readonly ProductData $products,
  ) {}

  /**
   * Implements hook_node_view().
   */
  #[Hook('node_view')]
  public function nodeView(array &$build, NodeInterface $node, EntityViewDisplayInterface $display, string $view_mode): void {
    if ($view_mode !== 'card' || !isset(ProductData::HUBS[$node->bundle()])) {
      return;
    }
    $cache = new CacheableMetadata();
    $card = $this->products->card($node, $cache);
    $build['dhp_card'] = ['#type' => 'component', '#component' => $card['component'], '#props' => $card['props']];
    $cache->applyTo($build['dhp_card']);
  }


  /**
   * Implements hook_node_presave(): spare parts always sit in «Запчастини».
   *
   * Lets the equipment catalog filter ?category=zapchastyny find them.
   */
  #[Hook('node_presave')]
  public function nodePresave(NodeInterface $node): void {
    if ($node->bundle() !== 'spare_part' || !$node->hasField('field_category') || !$node->get('field_category')->isEmpty()) {
      return;
    }
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => 'equipment_category', 'field_slug' => 'zapchastyny']);
    if ($terms) {
      $node->set('field_category', reset($terms));
    }
  }


  /**
   * Implements hook_views_pre_view(): catalog filters accept term slugs.
   *
   * Menu links use readable URLs (?category=ruchni-ustanovky,
   * ?direction=galvanika); the exposed filters need term IDs.
   */
  #[Hook('views_pre_view')]
  public function viewsPreView(ViewExecutable $view, string $display_id, array &$args): void {
    $map = ['catalog_equipment' => ['category' => 'equipment_category'], 'catalog_chemistry' => ['direction' => 'chem_direction']][$view->id()] ?? NULL;
    if (!$map) {
      return;
    }
    $input = $view->getExposedInput();
    foreach ($map as $key => $vid) {
      if (!empty($input[$key]) && is_string($input[$key]) && !ctype_digit($input[$key])) {
        $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => $vid, 'field_slug' => $input[$key]]);
        if ($terms) {
          $input[$key] = (string) reset($terms)->id();
        }
        else {
          // Unknown slug (old or mistyped link): show the unfiltered list.
          unset($input[$key]);
          \Drupal::request()->query->remove($key);
        }
      }
    }
    $view->setExposedInput($input);
  }


  /**
   * Implements hook_preprocess_HOOK() for bef_links.
   *
   * Filter chips link to readable URLs: ?category=ruchni-ustanovky instead
   * of ?category=1 (slugs are turned back into IDs in viewsPreView()).
   */
  #[Hook('preprocess_bef_links', order: Order::Last)]
  public function preprocessBefLinks(array &$variables): void {
    static $slugs = NULL;
    if ($slugs === NULL) {
      $slugs = [];
      foreach (['category' => 'equipment_category', 'direction' => 'chem_direction'] as $key => $vid) {
        foreach (\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => $vid]) as $term) {
          if ($slug = $term->get('field_slug')->value) {
            $slugs[$key][$term->id()] = $slug;
          }
        }
      }
    }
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

}
