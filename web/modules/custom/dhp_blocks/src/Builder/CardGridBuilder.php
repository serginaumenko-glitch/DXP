<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\ContentEntityInterface;

/**
 * Cards («Картки»): card_item paragraphs in a grid.
 */
final class CardGridBuilder extends BlockBuilderBase {

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $f = $this->fields;
    $items = $f->paragraphs($block, 'field_items', $cache);
    if (!$items) {
      return [];
    }
    $has_image = fn(ContentEntityInterface $p): bool => $p->hasField('field_image') && !$p->get('field_image')->isEmpty();

    // Cards without any photo: a joined text panel, two per row.
    if (!array_filter($items, $has_image)) {
      $cards = [];
      foreach ($items as $p) {
        $cards[] = $this->component('dxp:direction-card', [
          'variant' => 'text',
          'url' => $f->link($p, 'field_link', $cache)['url'] ?? NULL,
          'title' => $f->str($p, 'field_title'),
          'text' => $f->str($p, 'field_text'),
        ]);
      }
      return $this->container([
        'grid',
        'gap-px',
        'overflow-hidden',
        'rounded-card',
        'border',
        'border-line',
        'bg-line',
        'md:grid-cols-2',
      ], $cards);
    }

    $cards = [];
    foreach ($items as $p) {
      $cards[] = $this->component('dxp:direction-card', [
        'url' => $f->link($p, 'field_link', $cache)['url'] ?? NULL,
        'title' => $f->str($p, 'field_title'),
        'text' => $f->str($p, 'field_text'),
        'footnote' => implode(' · ', $f->strs($p, 'field_tags')),
        'image' => $f->images($p, 'field_image', 'card', $cache)[0]['src'] ?? NULL,
        'image_fit' => $f->str($p, 'field_image_fit') ?: 'cover',
      ]);
    }
    return $this->grid($cards, (int) ($f->str($block, 'field_columns') ?: 3));
  }

}
