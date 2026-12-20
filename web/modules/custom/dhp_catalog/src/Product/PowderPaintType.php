<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Product;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_catalog\CatalogUrl;
use Drupal\node\NodeInterface;

/**
 * Powder paints: priced («featured») paints get a card, others a RAL chip.
 */
final class PowderPaintType extends ProductTypeBase {

  /**
   * {@inheritdoc}
   */
  public function hub(): array {
    return ['title' => 'Порошкові фарби', 'url' => CatalogUrl::PAINTS_HUB];
  }

  /**
   * {@inheritdoc}
   */
  public function card(NodeInterface $node, CacheableMetadata $cache, string $view_mode = 'card'): array {
    $cache->addCacheableDependency($node);
    return $this->fields->bool($node, 'field_featured')
      ? ['component' => 'dhp:paint-card', 'props' => $this->paintCard($node, $cache)]
      : ['component' => 'dhp:ral-chip', 'props' => $this->chip($node)];
  }

  /**
   * Props of dhp:paint-card (any paint, with or without a price).
   *
   * @return array<string, mixed>
   *   Props.
   */
  public function paintCard(NodeInterface $node, CacheableMetadata $cache): array {
    $cache->addCacheableDependency($node);
    return [
      'title' => (string) $node->label(),
      'ral' => $this->ral($node),
      'finish' => $this->fields->listLabel($node, 'field_finish'),
      'hex' => $this->fields->str($node, 'field_color', 'color') ?: NULL,
      'image' => $this->image($node, 'field_image', 'card', $cache),
      'image_alt' => (string) $node->label(),
      'summary' => $this->fields->str($node, 'field_subtitle') ?: NULL,
      'bullets' => array_map(fn($text) => ['text' => $text], $this->fields->strs($node, 'field_bullets')),
      'price' => $this->price($node),
      'unit' => 'грн/кг',
      'order_url' => $this->requestUrl($node),
    ];
  }

  /**
   * {@inheritdoc}
   *
   * Text first, photo on the right, the RAL code as the headline.
   */
  public function hero(NodeInterface $node, CacheableMetadata $cache): array {
    $paint = $this->paintCard($node, $cache);
    return [
      'variant' => 'paint',
      'eyebrow' => 'Порошкова фарба',
      'direction' => $paint['finish'],
      'code' => $paint['ral'],
      'hex' => $paint['hex'],
      'summary' => $paint['summary'] ?? '',
      'bullets' => array_column($paint['bullets'], 'text'),
      'price' => $paint['price'] ? $paint['price'] . ' ' . $paint['unit'] : '',
      'images' => $this->heroImages($node, 'field_image', $cache),
      'cta_title' => 'Замовити фарбу',
      'note' => 'Виробник: Дніпрохімпром, Україна. Ціна за 1 кг; для великих партій підготуємо окрему пропозицію.',
    ] + parent::hero($node, $cache);
  }

  /**
   * {@inheritdoc}
   *
   * Paint pages are not indexed: noindex, the paints page is canonical.
   */
  public function schema(NodeInterface $node, array $hero): ?array {
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function searchResult(NodeInterface $node, CacheableMetadata $cache): array {
    $paint = $this->paintCard($node, $cache);
    return [
      'kind' => 'Фарби',
      'text' => implode(' · ', array_filter([
        $paint['ral'],
        $paint['finish'],
        $paint['price'] ? $paint['price'] . ' ' . $paint['unit'] : '',
      ])),
      'image' => $paint['image'],
    ] + parent::searchResult($node, $cache);
  }

  /**
   * {@inheritdoc}
   */
  protected function moreProductsSection(NodeInterface $node, CacheableMetadata $cache): array {
    $chips = [];
    foreach ($this->others($node, 8, $cache) as $other) {
      $chips[] = [
        'component' => 'dhp:ral-chip',
        'props' => $this->chip($other) + ['url' => $this->fields->entityUrl($other, $cache)],
      ];
    }
    return $chips ? $this->component('dhp:product-section', [
      'id' => 'other-colours',
      'title' => 'Інші кольори',
      'band' => 'surface',
      'eyebrow' => 'Порошкові фарби',
      'link' => ['title' => 'Усі фарби', 'url' => CatalogUrl::PAINTS_HUB],
    ], ['content' => $this->grid($chips, ['grid', 'grid-cols-2', 'gap-3', 'sm:grid-cols-4', 'lg:grid-cols-8'])]) : [];
  }

  /**
   * {@inheritdoc}
   */
  protected function ctaSection(NodeInterface $node, CacheableMetadata $cache): array {
    $name = $this->ral($node) . ' ' . $node->label();
    return $this->leadSection(
      'Замовлення фарби',
      $node->label() . ' ' . $this->ral($node),
      'Вкажіть потрібний обсяг у кг — підтвердимо наявність, ціну та строки відвантаження.',
      'paint',
      $name,
    );
  }

  /**
   * Props of dhp:ral-chip.
   *
   * @return array{code: string, name: string, hex: string|null}
   *   Props.
   */
  private function chip(NodeInterface $node): array {
    return [
      'code' => $this->ral($node),
      'name' => (string) $node->label(),
      'hex' => $this->fields->str($node, 'field_color', 'color') ?: NULL,
    ];
  }

  /**
   * «RAL 9005».
   */
  private function ral(NodeInterface $node): string {
    return 'RAL ' . $this->fields->str($node, 'field_ral_code');
  }

  /**
   * Price per kg without trailing zeros («185», «92.5»), NULL without one.
   */
  private function price(NodeInterface $node): ?string {
    $price = $this->fields->str($node, 'field_price_per_kg');
    if ($price === '' || !(float) $price) {
      return NULL;
    }
    return str_contains($price, '.') ? rtrim(rtrim($price, '0'), '.') : $price;
  }

}
