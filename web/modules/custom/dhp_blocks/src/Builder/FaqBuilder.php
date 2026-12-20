<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;

/**
 * Questions and answers («Питання і відповіді»).
 */
final class FaqBuilder extends BlockBuilderBase {

  /**
   * {@inheritdoc}
   */
  protected function ownsHeading(BlockContentInterface $block): bool {
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $f = $this->fields;
    $items = [];
    foreach ($f->paragraphs($block, 'field_items', $cache) as $p) {
      $items[] = ['question' => $f->str($p, 'field_question'), 'answer' => $f->str($p, 'field_answer')];
    }
    return $items ? $this->component('dhp:faq', $f->heading($block, $cache) + ['items' => $items]) : [];
  }

}
