<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\dhp_catalog\ProductData;
use Drupal\node\NodeInterface;

/**
 * Products in lists: cards and search rows; spare parts' category.
 */
final class ProductViewHooks {

  public function __construct(
    private readonly ProductData $products,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Implements hook_node_view().
   *
   * View modes card (rails), catalog (catalog grids) and search_result
   * render the product's dhp component.
   */
  #[Hook('node_view')]
  public function nodeView(array &$build, NodeInterface $node, EntityViewDisplayInterface $display, string $view_mode): void {
    $type = $this->products->type($node);
    if (!$type || !in_array($view_mode, ['card', 'catalog', 'search_result'], TRUE)) {
      return;
    }
    $cache = new CacheableMetadata();
    if ($view_mode === 'search_result') {
      $card = ['component' => 'dhp:search-result', 'props' => $type->searchResult($node, $cache)];
    }
    else {
      $card = $type->card($node, $cache, $view_mode);
    }
    $build['dhp_card'] = ['#type' => 'component', '#component' => $card['component'], '#props' => $card['props']];
    $cache->applyTo($build['dhp_card']);
  }

  /**
   * Implements hook_node_presave(): spare parts always sit in «Запчастини».
   *
   * Lets the equipment catalog filter (CatalogUrl::SPARE_PARTS) find them.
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

}
