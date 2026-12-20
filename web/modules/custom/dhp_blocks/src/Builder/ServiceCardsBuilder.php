<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;

/**
 * Service cards («Картки послуг»): icon cards, three per row.
 */
final class ServiceCardsBuilder extends BlockBuilderBase {

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $f = $this->fields;
    $cards = [];
    foreach ($f->paragraphs($block, 'field_items', $cache) as $p) {
      $cards[] = $this->component('dhp:icon-card', [
        'icon' => $f->str($p, 'field_icon') ?: 'check',
        'title' => $f->str($p, 'field_title'),
        'text' => $f->str($p, 'field_text'),
      ]);
    }
    return $this->grid($cards, 3);
  }

}
