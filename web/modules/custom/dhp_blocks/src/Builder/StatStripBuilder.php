<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;

/**
 * Stat strip («Смуга показників»): a row of figures.
 */
final class StatStripBuilder extends BlockBuilderBase {

  /**
   * {@inheritdoc}
   *
   * A strip of figures needs less air than a titled section.
   */
  public function section(BlockContentInterface $block, CacheableMetadata $cache): array {
    return ['compact' => TRUE] + parent::section($block, $cache);
  }

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $items = $this->fields->stats($block, $cache);
    return $items ? $this->component('dhp:stat-strip', ['items' => $items]) : [];
  }

}
