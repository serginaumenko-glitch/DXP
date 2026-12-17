<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;

/**
 * Text with images («Текст і фото»): paragraphs, bullets, features, a card.
 */
final class TextMediaBuilder extends BlockBuilderBase {

  /**
   * {@inheritdoc}
   *
   * With images or a card, the heading stands in the text column.
   */
  protected function ownsHeading(BlockContentInterface $block): bool {
    return ($block->hasField('field_images') && !$block->get('field_images')->isEmpty()) || $this->fields->str($block, 'field_caption') !== '';
  }

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $f = $this->fields;
    $features = [];
    foreach ($f->paragraphs($block, 'field_features', $cache) as $p) {
      $features[] = ['lead' => $f->str($p, 'field_feature_lead'), 'text' => $f->str($p, 'field_text')];
    }
    return $this->component('dxp:text-media', ($this->ownsHeading($block) ? $f->heading($block, $cache) : []) + [
      'tone' => $f->str($block, 'field_background') === 'dark' ? 'dark' : 'light',
      'paragraphs' => $f->textParagraphs($block, 'field_text'),
      'bullets' => $f->strs($block, 'field_bullets'),
      'features' => $features,
      'images' => $f->images($block, 'field_images', 'large', $cache),
      'side' => $f->str($block, 'field_image_side') === 'left' ? 'left' : 'right',
      'button' => $f->link($block, 'field_button', $cache),
      'links' => $f->links($block, 'field_links', $cache),
      'card' => $f->captionCard($block, $cache),
    ]);
  }

}
