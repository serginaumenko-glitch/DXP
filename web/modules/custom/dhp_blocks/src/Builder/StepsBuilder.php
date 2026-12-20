<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;

/**
 * Numbered steps («Кроки»).
 */
final class StepsBuilder extends BlockBuilderBase {

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $f = $this->fields;
    $items = [];
    foreach ($f->paragraphs($block, 'field_items', $cache) as $p) {
      $items[] = ['title' => $f->str($p, 'field_title'), 'text' => $f->str($p, 'field_text')];
    }
    return $items ? $this->component('dhp:step-list', ['items' => $items]) : [];
  }

}
