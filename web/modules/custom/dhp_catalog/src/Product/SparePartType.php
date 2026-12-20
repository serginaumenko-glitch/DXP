<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Product;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_catalog\CatalogUrl;
use Drupal\node\NodeInterface;

/**
 * Gema spare parts: compact page, the specs beside one photo.
 *
 * No price request band: the hero button opens the contacts form.
 */
final class SparePartType extends ProductTypeBase {

  /**
   * «Which part do you need» by part type, for the hint under the buttons.
   */
  private const WHICH = [
    'Форсунки' => 'яка форсунка потрібна',
    'Шланги' => 'який шланг потрібен',
    'Втулки' => 'яка втулка потрібна',
    'Електроди' => 'який електрод потрібен',
  ];

  /**
   * At most this many parts under «Інші запчастини Gema».
   */
  private const OTHERS = 9;

  /**
   * {@inheritdoc}
   */
  public function hub(): array {
    return ['title' => 'Запчастини', 'url' => CatalogUrl::SPARE_PARTS];
  }

  /**
   * {@inheritdoc}
   *
   * In the catalog grid parts are tiles like the equipment cards.
   */
  public function card(NodeInterface $node, CacheableMetadata $cache, string $view_mode = 'card'): array {
    $cache->addCacheableDependency($node);
    $props = [
      'url' => $this->fields->entityUrl($node, $cache),
      'title' => (string) $node->label(),
      'article' => $this->fields->str($node, 'field_article'),
      'type' => $this->fields->termLabel($node, 'field_part_type', $cache),
      'compatibility' => $this->fields->str($node, 'field_compatibility_text'),
      'image' => $this->image($node, 'field_image', 'medium', $cache),
      'request_url' => $this->requestUrl($node),
    ];
    if ($view_mode === 'catalog') {
      $props['variant'] = 'tile';
    }
    return ['component' => 'dxp:part-card', 'props' => $props];
  }

  /**
   * {@inheritdoc}
   *
   * Compact layout: one square photo, the spec table beside it.
   */
  public function hero(NodeInterface $node, CacheableMetadata $cache): array {
    return [
      'variant' => 'part',
      'eyebrow' => $this->fields->termLabel($node, 'field_part_type', $cache),
      'article' => $this->fields->str($node, 'field_article'),
      'images' => $this->heroImages($node, 'field_image', $cache),
      'origin' => 'Gema',
      'cta_title' => 'Перевірити наявність і ціну',
      'cta_url' => $this->requestUrl($node),
      'note' => sprintf('Не впевнені, %s? Надішліть фото або артикул старої — підберемо відповідну.', self::WHICH[$this->fields->termLabel($node, 'field_part_type', $cache)] ?? 'яка деталь потрібна'),
      'spec_rows' => $this->filledRows([
        ['label' => 'Виробник', 'value' => 'Gema Switzerland GmbH'],
        ['label' => 'Артикул', 'value' => $this->fields->str($node, 'field_article')],
        ['label' => 'Сумісність', 'value' => $this->fields->str($node, 'field_compatibility_text')],
        ['label' => 'Тип', 'value' => $this->fields->termLabel($node, 'field_part_type', $cache)],
      ]),
    ] + parent::hero($node, $cache);
  }

  /**
   * {@inheritdoc}
   */
  public function searchResult(NodeInterface $node, CacheableMetadata $cache): array {
    $article = $this->fields->str($node, 'field_article');
    return [
      'kind' => 'Запчастини',
      'text' => implode(' · ', array_filter([
        $article !== '' ? 'арт. ' . $article : '',
        $this->fields->str($node, 'field_compatibility_text'),
      ])),
      'image' => $this->image($node, 'field_image', 'thumbnail', $cache),
    ] + parent::searchResult($node, $cache);
  }

  /**
   * {@inheritdoc}
   *
   * Parts sit under the equipment hub.
   */
  protected function breadcrumb(NodeInterface $node, CacheableMetadata $cache): array {
    return [
      $this->homeCrumb($cache),
      ['title' => 'Обладнання Gema', 'url' => CatalogUrl::EQUIPMENT_HUB],
      $this->hub(),
    ];
  }

  /**
   * {@inheritdoc}
   */
  protected function relatedFields(): array {
    return ['field_compatible_equipment' => ['compatible-equipment', 'Для якого обладнання']];
  }

  /**
   * {@inheritdoc}
   */
  protected function relatedBand(bool $inline): string {
    return 'plain';
  }

  /**
   * {@inheritdoc}
   */
  protected function relatedEyebrow(NodeInterface $node, bool $inline, CacheableMetadata $cache): string {
    return 'Сумісне обладнання';
  }

  /**
   * {@inheritdoc}
   */
  protected function moreProductsSection(NodeInterface $node, CacheableMetadata $cache): array {
    // Catalog order (creation order), as in the prototype.
    $cards = $this->products->cards($this->others($node, self::OTHERS, $cache, 'nid'), $cache);
    return $cards ? $this->component('dxp:product-section', [
      'id' => 'other-parts',
      'title' => 'Інші запчастини Gema',
      'band' => 'surface',
      'eyebrow' => 'Запчастини',
      'link' => ['title' => 'Усі запчастини', 'url' => CatalogUrl::SPARE_PARTS],
    ], ['content' => $this->grid($cards, ['grid', 'gap-3', 'sm:grid-cols-2', 'lg:grid-cols-3'])]) : [];
  }

  /**
   * {@inheritdoc}
   */
  protected function ctaSection(NodeInterface $node, CacheableMetadata $cache): array {
    return [];
  }

}
