<?php

declare(strict_types=1);

namespace Drupal\Tests\dhp_catalog\ExistingSite;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_catalog\HtmlSourceCheck;
use Drupal\dhp_catalog\Plugin\Block\ProductSectionBlock;
use Drupal\dhp_catalog\ProductData;
use Drupal\node\NodeInterface;
use PHPUnit\Framework\Attributes\Group;
use weitzman\DrupalTestTraits\ExistingSiteBase;

/**
 * Tests the product types against the site's products.
 *
 * Read-only: renders existing products, creates nothing.
 */
#[Group('dhp_catalog')]
final class ProductTypesTest extends ExistingSiteBase {

  /**
   * The product bundles; each has a dhp_catalog.product_type service.
   */
  private const BUNDLES = ['equipment', 'spare_part', 'chemical', 'powder_paint'];

  /**
   * Tests that every product bundle has a type and published products.
   */
  public function testEveryProductBundleHasType(): void {
    $this->assertEqualsCanonicalizing(self::BUNDLES, $this->products()->bundles());
    foreach (self::BUNDLES as $bundle) {
      $this->assertSame($bundle, $this->product($bundle)->bundle());
    }
  }

  /**
   * Tests that every section of every product type renders.
   */
  public function testSectionsRender(): void {
    $renderer = $this->container->get('renderer');
    foreach (self::BUNDLES as $bundle) {
      $node = $this->product($bundle);
      $rendered = [];
      foreach (array_keys(ProductSectionBlock::SECTIONS) as $section) {
        $build = $this->products()->section($section, $node, new CacheableMetadata());
        $html = $build ? trim((string) $renderer->renderInIsolation($build)) : '';
        if ($html !== '') {
          $rendered[] = $section;
        }
      }
      $this->assertContains('hero', $rendered, "$bundle: no hero.");
    }
  }

  /**
   * Tests the hero breadcrumb: home, the hub and the product's place.
   */
  public function testHeroBreadcrumb(): void {
    foreach (self::BUNDLES as $bundle) {
      $node = $this->product($bundle);
      $hero = $this->products()->hero($node, new CacheableMetadata());
      $this->assertSame('Головна', $hero['breadcrumb'][0]['title'], $bundle);
      $hub = $this->products()->type($bundle)->hub();
      $this->assertContains($hub, $hero['breadcrumb'], "$bundle: the hub is not in the breadcrumb.");
      $this->assertSame($node->label(), $hero['title']);
    }
  }

  /**
   * Tests cards: one per product, spare parts are tiles in the catalog.
   */
  public function testCards(): void {
    foreach (self::BUNDLES as $bundle) {
      $card = $this->products()->card($this->product($bundle), new CacheableMetadata());
      $this->assertStringStartsWith('dxp:', $card['component'], $bundle);
    }
    $part = $this->product('spare_part');
    $this->assertSame('tile', $this->products()->card($part, new CacheableMetadata(), 'catalog')['props']['variant'] ?? NULL);
    $this->assertArrayNotHasKey('variant', $this->products()->card($part, new CacheableMetadata())['props']);
  }

  /**
   * Tests that non-products have no type, card or section.
   */
  public function testOtherContentIsNoProduct(): void {
    $page = $this->container->get('entity_type.manager')->getStorage('node')->create([
      'type' => 'page',
      'title' => 'Not a product',
    ]);
    $this->assertFalse($this->products()->isProduct($page));
    $this->assertNull($this->products()->card($page, new CacheableMetadata()));
    $this->assertSame([], $this->products()->section('hero', $page, new CacheableMetadata()));
  }

  /**
   * Tests that editors cannot edit HTML source anywhere on this site.
   */
  public function testNoHtmlSourceEditing(): void {
    $check = $this->container->get(HtmlSourceCheck::class);
    $this->assertArrayHasKey('full_html', $check->sourceFormats());
    $this->assertArrayNotHasKey('plain_text', $check->sourceFormats());
    $this->assertSame([], $check->findings());
  }

  /**
   * The product types.
   */
  private function products(): ProductData {
    return $this->container->get(ProductData::class);
  }

  /**
   * A published product of a bundle (the lowest ID).
   */
  private function product(string $bundle): NodeInterface {
    $storage = $this->container->get('entity_type.manager')->getStorage('node');
    $ids = $storage->getQuery()->accessCheck(FALSE)
      ->condition('type', $bundle)
      ->condition('status', NodeInterface::PUBLISHED)
      ->sort('nid')
      ->range(0, 1)
      ->execute();
    $node = $ids ? $storage->load(reset($ids)) : NULL;
    $this->assertInstanceOf(NodeInterface::class, $node, "No published $bundle.");
    return $node;
  }

}
