<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\dhp_blocks\BlockFields;
use Drupal\dhp_catalog\ProductData;
use Drupal\views\ViewEntityInterface;

/**
 * Product rail («Добірка товарів»).
 *
 * A product_rails view display, or the products picked in the block (source
 * «Вибрані товари»).
 */
final class ProductRailBuilder extends BlockBuilderBase {

  /**
   * The view with one block display per source (field_source value).
   */
  private const VIEW = 'product_rails';

  /**
   * The source that shows the picked products instead of a view display.
   */
  private const SELECTED = 'selected';

  public function __construct(
    BlockFields $fields,
    private readonly ProductData $products,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($fields);
  }

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $source = $this->fields->str($block, 'field_source') ?: 'popular_equipment';
    if ($source === self::SELECTED) {
      return $this->grid($this->productCards($this->fields->references($block, 'field_nodes', $cache), $this->products, $cache), 4);
    }
    $view = $this->entityTypeManager->getStorage('view')->load(self::VIEW);
    if (!$view instanceof ViewEntityInterface || !isset($view->get('display')[$source])) {
      return [];
    }
    $cache->addCacheableDependency($view);
    return ['#type' => 'view', '#name' => self::VIEW, '#display_id' => $source];
  }

}
