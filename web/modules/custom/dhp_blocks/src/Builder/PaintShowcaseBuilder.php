<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\dhp_blocks\BlockFields;
use Drupal\dhp_catalog\ProductData;
use Drupal\node\NodeInterface;

/**
 * Powder paints («Порошкові фарби»): featured paints and RAL chips.
 *
 * With both parts on, one featured paint stands beside the heading and the
 * chips; otherwise the parts follow each other under the section heading.
 */
final class PaintShowcaseBuilder extends BlockBuilderBase {

  public function __construct(
    BlockFields $fields,
    private readonly ProductData $products,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($fields);
  }

  /**
   * {@inheritdoc}
   */
  protected function ownsHeading(BlockContentInterface $block): bool {
    return $this->fields->bool($block, 'field_show_featured') && $this->fields->bool($block, 'field_show_ral');
  }

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    return $this->ownsHeading($block) ? $this->showcase($block, $cache) : $this->parts($block, $cache);
  }

  /**
   * Heading, RAL chips and link beside one featured paint.
   *
   * @return array<string, mixed>
   *   Render array.
   */
  private function showcase(BlockContentInterface $block, CacheableMetadata $cache): array {
    $paints = $this->publishedPaints($cache);
    // The picked paint, else the first featured (priced) one.
    $featured = array_values(array_filter($paints, fn(NodeInterface $n) => $this->fields->bool($n, 'field_featured')));
    $paint = $this->pickedPaints($block, $cache)[0] ?? $featured[0] ?? NULL;
    $paint_ral = $paint ? $this->fields->str($paint, 'field_ral_code') : NULL;

    $chips = [];
    foreach ($paints as $node) {
      $ral = $this->fields->str($node, 'field_ral_code');
      if ($this->fields->bool($node, 'field_featured') || $ral === $paint_ral) {
        continue;
      }
      $chips[] = ['code' => 'RAL ' . $ral, 'hex' => $this->fields->str($node, 'field_color', 'color') ?: '#cccccc'];
    }
    $slots = $paint ? ['featured' => $this->component('dxp:paint-card', ['variant' => 'teaser'] + $this->products->paintCard($paint, $cache))] : [];
    return $this->component('dxp:paint-showcase', $this->fields->heading($block, $cache) + ['chips' => $chips], $slots);
  }

  /**
   * Featured paint cards and/or the RAL chip grid.
   *
   * Picked paints in their order; none picked: every published paint.
   *
   * @return array<string, mixed>
   *   Render array.
   */
  private function parts(BlockContentInterface $block, CacheableMetadata $cache): array {
    $featured = $colours = [];
    foreach ($this->pickedPaints($block, $cache) ?: $this->publishedPaints($cache) as $node) {
      if ($this->fields->bool($node, 'field_featured')) {
        $featured[] = $this->component('dxp:paint-card', $this->products->paintCard($node, $cache));
      }
      elseif ($card = $this->products->card($node, $cache)) {
        $colours[] = $this->component($card['component'], $card['props']);
      }
    }
    $build = [];
    if ($this->fields->bool($block, 'field_show_featured')) {
      // Priced paints, then the «other colour» card.
      if ($card = $this->fields->captionCard($block, $cache)) {
        $featured[] = $this->component('dxp:request-card', $card);
      }
      $build['featured'] = $this->grid($featured, 2);
    }
    if ($this->fields->bool($block, 'field_show_ral') && $colours) {
      $build['ral'] = ['#type' => 'html_tag', '#tag' => 'ul', '#attributes' => ['class' => ['dxp-grid', 'dxp-grid--8']]];
      foreach ($colours as $i => $chip) {
        $build['ral'][$i] = ['#type' => 'html_tag', '#tag' => 'li', 'chip' => $chip];
      }
    }
    return $build;
  }

  /**
   * Viewable paints picked in the block, in their order.
   *
   * @return list<\Drupal\node\NodeInterface>
   *   Paints.
   */
  private function pickedPaints(BlockContentInterface $block, CacheableMetadata $cache): array {
    return array_values(array_filter(
      $this->fields->references($block, 'field_nodes', $cache),
      fn($n) => $n instanceof NodeInterface && $n->bundle() === 'powder_paint',
    ));
  }

  /**
   * Every published paint, by ID.
   *
   * The list tag covers any paint being added, changed or removed, so the
   * paints are not added one by one as cache dependencies.
   *
   * @return list<\Drupal\node\NodeInterface>
   *   Paints.
   */
  private function publishedPaints(CacheableMetadata $cache): array {
    $cache->addCacheTags(['node_list:powder_paint']);
    $storage = $this->entityTypeManager->getStorage('node');
    $ids = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'powder_paint')
      ->condition('status', 1)
      ->sort('nid')
      ->execute();
    return array_values($storage->loadMultiple($ids));
  }

}
