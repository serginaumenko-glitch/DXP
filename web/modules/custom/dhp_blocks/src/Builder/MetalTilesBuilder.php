<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_blocks\BlockFields;
use Drupal\dhp_catalog\CatalogUrl;
use Drupal\dhp_catalog\ProductData;
use Drupal\dhp_catalog\TermSlug;
use Drupal\dhp_site\Plural;

/**
 * Metal tiles («Плитки металів»).
 *
 * Every metal with its number of chemicals, optionally beside picked
 * products.
 */
final class MetalTilesBuilder extends BlockBuilderBase {

  public function __construct(
    BlockFields $fields,
    private readonly ProductData $products,
    private readonly TermSlug $termSlug,
  ) {
    parent::__construct($fields);
  }

  /**
   * {@inheritdoc}
   *
   * With products beside the tiles, the intro labels the tiles instead.
   */
  public function section(BlockContentInterface $block, CacheableMetadata $cache): ?array {
    $props = parent::section($block, $cache);
    if ($this->fields->references($block, 'field_nodes', $cache)) {
      $props['intro'] = NULL;
    }
    return $props;
  }

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $f = $this->fields;
    $counts = $f->countByTerm('field_metals', $cache);
    $items = [];
    foreach ($f->topTerms('metal', $cache) as $term) {
      $count = $counts[(int) $term->id()] ?? 0;
      $items[] = [
        'symbol' => $f->str($term, 'field_symbol'),
        'name' => (string) $term->label(),
        'text' => $f->str($term, 'field_short_text') ?: NULL,
        'count' => $count ? Plural::count($count, ['препарат', 'препарати', 'препаратів']) : NULL,
        'url' => CatalogUrl::chemistry(['metal' => $this->termSlug->of($term)]),
      ];
    }
    $products = $this->productCards($f->references($block, 'field_nodes', $cache), $this->products, $cache);
    return $this->component('dhp:metal-tiles', [
      'items' => $items,
      'label' => $products ? ($f->str($block, 'field_intro') ?: NULL) : NULL,
    ], $products ? ['products' => $products] : []);
  }

}
