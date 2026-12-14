<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\dhp_catalog\ProductData;
use Drupal\node\NodeInterface;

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

}
