<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Product;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_catalog\ProductData;
use Drupal\node\NodeInterface;

/**
 * One product type (node bundle): its cards, page sections and search row.
 *
 * Register an implementation as a service tagged
 * { name: dhp_catalog.product_type, bundle: NODE_TYPE }; ProductData
 * collects them (see dhp_catalog.services.yml).
 */
interface ProductTypeInterface {

  /**
   * Sets the registry, for cards of related products of other types.
   */
  public function setProducts(ProductData $products): void;

  /**
   * The section hub of the type, the breadcrumb above its pages.
   *
   * @return array{title: string, url: string}
   *   Hub link.
   */
  public function hub(): array;

  /**
   * The card of a product: which component, with which props.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The product.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects cacheability.
   * @param string $view_mode
   *   Where the card shows: card (rails, related) or catalog (catalog grid).
   *
   * @return array{component: string, props: array<string, mixed>}
   *   Component ID and props.
   */
  public function card(NodeInterface $node, CacheableMetadata $cache, string $view_mode = 'card'): array;

  /**
   * Props of dxp:product-hero; also the source of the product's JSON-LD.
   *
   * @return array<string, mixed>
   *   Props.
   */
  public function hero(NodeInterface $node, CacheableMetadata $cache): array;

  /**
   * The product as schema.org Product (JSON-LD), NULL when not indexed.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The product.
   * @param array<string, mixed> $hero
   *   The product's hero props (hero()).
   *
   * @return array<string, mixed>|null
   *   The item, without @context and url.
   */
  public function schema(NodeInterface $node, array $hero): ?array;

  /**
   * Props of dxp:search-result.
   *
   * @return array<string, mixed>
   *   Props.
   */
  public function searchResult(NodeInterface $node, CacheableMetadata $cache): array;

  /**
   * One section of the product page (ProductSectionBlock).
   *
   * @param string $section
   *   One of ProductSectionBlock::SECTIONS.
   * @param \Drupal\node\NodeInterface $node
   *   The product.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects cacheability.
   *
   * @return array<string|int, mixed>
   *   Render array; empty when the type shows nothing there.
   */
  public function section(string $section, NodeInterface $node, CacheableMetadata $cache): array;

}
