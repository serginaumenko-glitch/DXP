<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\dhp_site\FieldReader;

/**
 * Field reading for DHP blocks: the shared helpers plus block conventions.
 *
 * Block types share field names (field_heading, field_caption*, ...); this
 * turns them into the props several components take.
 */
final class BlockFields extends FieldReader {

  /**
   * Heading props for blocks that render their own heading.
   *
   * @return array{eyebrow: ?string, heading: ?string, intro: ?string, link: ?array}
   *   Props.
   */
  public function heading(ContentEntityInterface $b, CacheableMetadata $cache): array {
    return [
      'eyebrow' => $this->str($b, 'field_eyebrow') ?: NULL,
      'heading' => $this->str($b, 'field_heading') ?: NULL,
      'intro' => $this->str($b, 'field_intro') ?: NULL,
      'link' => $this->link($b, 'field_link', $cache),
    ];
  }

  /**
   * Card from the field_caption* fields, or NULL without a caption.
   *
   * @return array{eyebrow: ?string, title: string, text: ?string, link_title: ?string, url: ?string}|null
   *   Card props.
   */
  public function captionCard(ContentEntityInterface $b, CacheableMetadata $cache): ?array {
    $title = $this->str($b, 'field_caption');
    if ($title === '') {
      return NULL;
    }
    $link = $this->link($b, 'field_caption_link', $cache);
    return [
      'eyebrow' => $this->str($b, 'field_label') ?: NULL,
      'title' => $title,
      'text' => $this->str($b, 'field_caption_text') ?: NULL,
      'link_title' => $link['title'] ?? NULL,
      'url' => $link['url'] ?? NULL,
    ];
  }

  /**
   * Stat items (stat_item paragraphs in field_stats or field_items).
   *
   * @return list<array{value: string, label: string, note: ?string}>
   *   Stats.
   */
  public function stats(ContentEntityInterface $b, CacheableMetadata $cache): array {
    $field = $b->hasField('field_stats') ? 'field_stats' : 'field_items';
    return array_map(fn($p) => [
      'value' => $this->str($p, 'field_value'),
      'label' => $this->str($p, 'field_label'),
      'note' => $this->str($p, 'field_note') ?: NULL,
    ], $this->paragraphs($b, $field, $cache));
  }

}
