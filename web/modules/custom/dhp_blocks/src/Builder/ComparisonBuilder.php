<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\node\NodeInterface;

/**
 * Model comparison («Яку обрати»): a table filled from equipment, a tip.
 */
final class ComparisonBuilder extends BlockBuilderBase {

  /**
   * Who gives the tip, under the quote.
   */
  public const TIP_SOURCE = 'Порада технолога ДХП';

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $f = $this->fields;
    $rows = [];
    foreach ($f->references($block, 'field_nodes', $cache) as $node) {
      if (!$node instanceof NodeInterface) {
        continue;
      }
      $image = $f->images($node, 'field_gallery', 'thumbnail', $cache)[0] ?? NULL;
      $rows[] = [
        'model' => (string) $node->label(),
        'url' => $f->entityUrl($node, $cache),
        'image' => $image['src'] ?? NULL,
        // The short label for the table, else the «Забір порошку» terms.
        'intake' => $f->str($node, 'field_choose_intake') ?: implode(', ', array_map(fn($t) => (string) $t->label(), $f->references($node, 'field_powder_intake', $cache))),
        'when' => $f->str($node, 'field_choose_when'),
      ];
    }
    if (!$rows) {
      return [];
    }
    return $this->component('dhp:comparison-table', [
      'rows' => $rows,
      'tip' => $f->str($block, 'field_tip') ?: NULL,
      'tip_source' => self::TIP_SOURCE,
    ]);
  }

}
