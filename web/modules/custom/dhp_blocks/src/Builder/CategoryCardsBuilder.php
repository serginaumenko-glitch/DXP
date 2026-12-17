<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_catalog\CatalogUrl;
use Drupal\dhp_blocks\BlockFields;
use Drupal\dhp_catalog\TermSlug;
use Drupal\dhp_site\Plural;
use Drupal\taxonomy\TermInterface;

/**
 * Catalog sections («Розділи каталогу»).
 *
 * Equipment categories or chemistry directions, with product counts and
 * links to the filtered catalog.
 */
final class CategoryCardsBuilder extends BlockBuilderBase {

  /**
   * Per vocabulary: node field, catalog filter, catalog URL, count words.
   */
  private const VOCABULARIES = [
    'equipment_category' => [
      'field' => 'field_category',
      'filter' => 'category',
      'url' => [CatalogUrl::class, 'equipment'],
      'forms' => ['позиція', 'позиції', 'позицій'],
    ],
    'chem_direction' => [
      'field' => 'field_direction',
      'filter' => 'direction',
      'url' => [CatalogUrl::class, 'chemistry'],
      'forms' => ['препарат', 'препарати', 'препаратів'],
    ],
  ];

  public function __construct(
    BlockFields $fields,
    private readonly TermSlug $termSlug,
  ) {
    parent::__construct($fields);
  }

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $f = $this->fields;
    $vid = $f->str($block, 'field_vocabulary') === 'chem_direction' ? 'chem_direction' : 'equipment_category';
    $vocabulary = self::VOCABULARIES[$vid];

    // The picked terms of this vocabulary, else all its top-level terms.
    $picked = array_filter($f->references($block, 'field_terms', $cache), fn($t) => $t instanceof TermInterface && $t->bundle() === $vid);
    $terms = $picked ?: $f->topTerms($vid, $cache);
    $counts = $f->countByTerm($vocabulary['field'], $cache);

    // Five cards fit one row as narrow (compact) cards.
    $columns = count($terms) === 5 ? 5 : (count($terms) >= 4 ? 4 : 3);
    $cards = [];
    foreach ($terms as $term) {
      $count = $counts[(int) $term->id()] ?? 0;
      $image = $f->images($term, 'field_image', 'large', $cache)[0] ?? NULL;
      $cards[] = $this->component('dxp:direction-card', [
        'url' => ($vocabulary['url'])([$vocabulary['filter'] => $this->termSlug->of($term)]),
        'title' => (string) $term->label(),
        'text' => $f->str($term, 'field_short_text'),
        'image' => $image['src'] ?? NULL,
        'count' => $count ? Plural::count($count, $vocabulary['forms']) : NULL,
        'image_fit' => $image['fit'] ?? 'cover',
        'compact' => $columns === 5,
      ]);
    }
    return $this->grid($cards, $columns);
  }

}
