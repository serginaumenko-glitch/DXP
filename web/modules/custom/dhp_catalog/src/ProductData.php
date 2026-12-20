<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_catalog\Product\PowderPaintType;
use Drupal\dhp_catalog\Product\ProductTypeInterface;
use Drupal\node\NodeInterface;

/**
 * The product types, by node bundle: cards, heroes, page sections.
 *
 * Types are services tagged dhp_catalog.product_type (see
 * dhp_catalog.services.yml). Every method adds its cache dependencies to the
 * given CacheableMetadata.
 */
final class ProductData {

  /**
   * Product types by bundle.
   *
   * @var array<string, \Drupal\dhp_catalog\Product\ProductTypeInterface>
   */
  private array $types = [];

  /**
   * Registers a product type (service collector).
   */
  public function addType(ProductTypeInterface $type, string $bundle = ''): void {
    if ($bundle === '') {
      throw new \LogicException(sprintf('Product type %s has no bundle in its dhp_catalog.product_type tag.', $type::class));
    }
    $type->setProducts($this);
    $this->types[$bundle] = $type;
  }

  /**
   * The product bundles.
   *
   * @return list<string>
   *   Node types.
   */
  public function bundles(): array {
    return array_keys($this->types);
  }

  /**
   * The type of a product node or bundle, NULL for other content.
   */
  public function type(NodeInterface|string $node): ?ProductTypeInterface {
    return $this->types[$node instanceof NodeInterface ? $node->bundle() : $node] ?? NULL;
  }

  /**
   * Whether the node is a product.
   */
  public function isProduct(NodeInterface $node): bool {
    return isset($this->types[$node->bundle()]);
  }

  /**
   * The card of a product, NULL for other content.
   *
   * @return array{component: string, props: array<string, mixed>}|null
   *   Component ID and props.
   */
  public function card(NodeInterface $node, CacheableMetadata $cache, string $view_mode = 'card'): ?array {
    return $this->type($node)?->card($node, $cache, $view_mode);
  }

  /**
   * Cards of the products among $entities, in order.
   *
   * @param array<\Drupal\Core\Entity\EntityInterface> $entities
   *   Entities the current user may view.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects cacheability.
   *
   * @return list<array{component: string, props: array<string, mixed>}>
   *   Cards.
   */
  public function cards(array $entities, CacheableMetadata $cache): array {
    $cards = [];
    foreach ($entities as $entity) {
      if ($entity instanceof NodeInterface && ($card = $this->card($entity, $cache))) {
        $cards[] = $card;
      }
    }
    return $cards;
  }

  /**
   * Props of dhp:paint-card for a powder paint.
   *
   * @return array<string, mixed>
   *   Props.
   */
  public function paintCard(NodeInterface $node, CacheableMetadata $cache): array {
    $type = $this->type($node);
    if (!$type instanceof PowderPaintType) {
      throw new \InvalidArgumentException(sprintf('Node %s is not a powder paint.', $node->id()));
    }
    return $type->paintCard($node, $cache);
  }

  /**
   * Props of dhp:product-hero, NULL for other content.
   *
   * @return array<string, mixed>|null
   *   Props.
   */
  public function hero(NodeInterface $node, CacheableMetadata $cache): ?array {
    return $this->type($node)?->hero($node, $cache);
  }

  /**
   * Props of dhp:search-result, NULL for other content.
   *
   * @return array<string, mixed>|null
   *   Props.
   */
  public function searchResult(NodeInterface $node, CacheableMetadata $cache): ?array {
    return $this->type($node)?->searchResult($node, $cache);
  }

  /**
   * One section of a product page; [] for other content.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  public function section(string $section, NodeInterface $node, CacheableMetadata $cache): array {
    return $this->type($node)?->section($section, $node, $cache) ?? [];
  }

}
