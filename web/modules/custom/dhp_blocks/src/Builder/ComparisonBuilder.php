<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\node\NodeInterface;

/**
 * Model comparison («Порівняння моделей»): a table filled from equipment.
 */
final class ComparisonBuilder extends BlockBuilderBase {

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
      $rows[] = [
        'model' => (string) $node->label(),
        'url' => $f->entityUrl($node, $cache),
        'intake' => implode(', ', array_map(fn($t) => (string) $t->label(), $f->references($node, 'field_powder_intake', $cache))),
        'when' => $f->str($node, 'field_choose_when'),
      ];
    }
    if (!$rows) {
      return [];
    }
    $build = ['table' => $this->component('dxp:comparison-table', ['rows' => $rows])];
    if ($tip = $f->str($block, 'field_tip')) {
      $build['tip'] = $this->container(['mt-6', 'max-w-[68ch]'], [
        'callout' => $this->component('dxp:callout', ['label' => CalloutBuilder::LABEL, 'text' => $tip]),
      ]);
    }
    return $build;
  }

}
