<?php

declare(strict_types=1);

namespace Drupal\Tests\dhp_site\ExistingSite;

use PHPUnit\Framework\Attributes\Group;
use weitzman\DrupalTestTraits\ExistingSiteBase;

/**
 * Tests the sitemap and the structured data of the site's pages.
 *
 * Read-only: requests pages, creates nothing.
 */
#[Group('dhp_site')]
final class SeoTest extends ExistingSiteBase {

  /**
   * Tests that the sitemap (Simple XML Sitemap) lists indexed pages only.
   */
  public function testSitemap(): void {
    $this->drupalGet('/sitemap.xml');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseHeaderContains('Content-Type', 'application/xml');
    $xml = simplexml_load_string($this->getSession()->getPage()->getContent());
    $this->assertNotFalse($xml);
    $paths = [];
    foreach ($xml->url as $url) {
      $paths[] = parse_url((string) $url->loc, PHP_URL_PATH);
    }
    $this->assertCount(count(array_unique($paths)), $paths, 'A page twice: the front page node is listed as «/» only.');
    foreach (['/', '/equipment-catalog', '/contacts'] as $path) {
      $this->assertContains($path, $paths);
    }
    foreach (['equipment', 'chemistry', 'spare-parts'] as $section) {
      $this->assertNotEmpty(preg_grep('#^/' . $section . '/#', $paths), "No $section pages.");
    }
    $this->assertEmpty(preg_grep('#^/powder-paints/#', $paths), 'Paint pages are noindex.');
  }

  /**
   * Tests the Organization on the front page only.
   */
  public function testOrganization(): void {
    $this->assertSame(['Organization'], $this->types('/'));
    $this->assertSame([], $this->types('/contacts'));
  }

  /**
   * Tests Product and BreadcrumbList on product pages, none on paint pages.
   */
  public function testProducts(): void {
    $items = $this->items('/chemistry/flutec-2100');
    $this->assertSame(['Product', 'BreadcrumbList'], array_column($items, '@type'));
    $this->assertSame('Дніпрохімпром', $items[0]['brand']['name']);
    $this->assertStringStartsWith('http', $items[0]['image']);
    $crumbs = $items[1]['itemListElement'];
    $this->assertSame('Головна', $crumbs[0]['name']);
    $this->assertSame($items[0]['url'], end($crumbs)['item']);
    $this->assertSame('Gema', $this->items('/equipment/optiflex-pro-b')[0]['brand']['name']);
    $this->assertSame([], $this->types('/powder-paints/ral-9005'));
  }

  /**
   * The schema.org items of a page.
   *
   * @return list<array<string, mixed>>
   *   Items.
   */
  private function items(string $path): array {
    $this->drupalGet($path);
    $this->assertSession()->statusCodeEquals(200);
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $this->getSession()->getPage()->getContent(), $m);
    return array_map(fn($json) => json_decode($json, TRUE, 512, JSON_THROW_ON_ERROR), $m[1]);
  }

  /**
   * The schema.org types of a page.
   *
   * @return list<string>
   *   Types.
   */
  private function types(string $path): array {
    return array_column($this->items($path), '@type');
  }

}
