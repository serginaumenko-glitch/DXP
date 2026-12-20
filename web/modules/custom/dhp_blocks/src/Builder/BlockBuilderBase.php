<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_blocks\BlockFields;
use Drupal\dhp_catalog\ProductData;
use Drupal\node\NodeInterface;

/**
 * Base for block builders: the section frame and render helpers.
 */
abstract class BlockBuilderBase implements BlockBuilderInterface {

  public function __construct(
    protected readonly BlockFields $fields,
  ) {}

  /**
   * {@inheritdoc}
   *
   * The section shows the block's heading fields unless the block renders
   * its heading itself (ownsHeading()).
   */
  public function section(BlockContentInterface $block, CacheableMetadata $cache): ?array {
    $own = $this->ownsHeading($block);
    return [
      'background' => $this->fields->str($block, 'field_background') ?: 'none',
      'id' => $this->fields->str($block, 'field_anchor') ?: NULL,
      'eyebrow' => $own ? NULL : ($this->fields->str($block, 'field_eyebrow') ?: NULL),
      'heading' => $own ? NULL : ($this->fields->str($block, 'field_heading') ?: NULL),
      'intro' => $own ? NULL : ($this->fields->str($block, 'field_intro') ?: NULL),
      'link' => $own ? NULL : $this->fields->link($block, 'field_link', $cache),
      'subsection' => $this->fields->bool($block, 'field_subsection'),
      'compact' => FALSE,
    ];
  }

  /**
   * Whether the block renders its heading itself (e.g. beside its media).
   */
  protected function ownsHeading(BlockContentInterface $block): bool {
    return FALSE;
  }

  /**
   * Component render array.
   *
   * @param string $id
   *   Component ID, e.g. dhp:faq.
   * @param array<string, mixed> $props
   *   Props.
   * @param array<string, mixed> $slots
   *   Slots.
   *
   * @return array<string, mixed>
   *   Render array.
   */
  protected function component(string $id, array $props, array $slots = []): array {
    return ['#type' => 'component', '#component' => $id, '#props' => $props, '#slots' => $slots];
  }

  /**
   * A div with classes around render arrays.
   *
   * @param list<string> $classes
   *   Classes.
   * @param array<string|int, mixed> $children
   *   Render arrays.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  protected function container(array $classes, array $children): array {
    return ['#type' => 'container', '#attributes' => ['class' => $classes]] + $children;
  }

  /**
   * Responsive grid of cards; empty without items.
   *
   * @param list<array<string, mixed>> $items
   *   Card render arrays.
   * @param int $columns
   *   Columns on large screens: 2, 3, 4 or 5.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  protected function grid(array $items, int $columns): array {
    if (!$items) {
      return [];
    }
    $classes = match ($columns) {
      2 => ['md:grid-cols-2'],
      4 => ['sm:grid-cols-2', 'lg:grid-cols-4'],
      5 => ['sm:grid-cols-2', 'lg:grid-cols-5'],
      default => ['sm:grid-cols-2', 'lg:grid-cols-3'],
    };
    return $this->container(array_merge(['grid', 'gap-4'], $classes), $items);
  }

  /**
   * Product card render arrays for viewable product nodes.
   *
   * @param array<\Drupal\Core\Entity\EntityInterface> $nodes
   *   Nodes the current user may view.
   * @param \Drupal\dhp_catalog\ProductData $products
   *   Product props.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects cacheability.
   *
   * @return list<array<string, mixed>>
   *   Card render arrays.
   */
  protected function productCards(array $nodes, ProductData $products, CacheableMetadata $cache): array {
    $cards = [];
    foreach ($nodes as $node) {
      if ($node instanceof NodeInterface && ($card = $products->card($node, $cache))) {
        $cards[] = $this->component($card['component'], $card['props']);
      }
    }
    return $cards;
  }

}
