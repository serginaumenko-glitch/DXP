<?php

declare(strict_types=1);

namespace Drupal\Tests\dhp_catalog\ExistingSite;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_blocks\BlockData;
use Drupal\dhp_catalog\CatalogUrl;
use Drupal\dhp_catalog\TermSlug;
use PHPUnit\Framework\Attributes\Group;
use weitzman\DrupalTestTraits\ExistingSiteBase;

/**
 * Tests the catalog filters: slugs, and values that match no option.
 *
 * Read-only: requests the catalog pages, creates nothing.
 */
#[Group('dhp_catalog')]
final class CatalogFiltersTest extends ExistingSiteBase {

  /**
   * Tests that filter chips link with term slugs, not IDs.
   */
  public function testChipsLinkWithSlugs(): void {
    $this->drupalGet(CatalogUrl::CHEMISTRY);
    $html = $this->getSession()->getPage()->getContent();
    foreach (['direction', 'metal', 'process'] as $key) {
      $this->assertMatchesRegularExpression('/data-url="[^"]*[?&]' . $key . '=[a-z][a-z0-9-]*"/', $html, "No slug link for $key.");
      $this->assertDoesNotMatchRegularExpression('/data-url="[^"]*[?&]' . $key . '=\d+"/', $html, "ID link for $key.");
    }
  }

  /**
   * Tests that slugs and term IDs filter alike.
   */
  public function testSlugAndIdFilterAlike(): void {
    $all = $this->products(CatalogUrl::CHEMISTRY);
    $slug = $this->products(CatalogUrl::CHEMISTRY, ['metal' => 'alyuminiy']);
    $this->assertNotEmpty($slug);
    $this->assertLessThan(count($all), count($slug));
    $id = array_search('alyuminiy', $this->container->get(TermSlug::class)->map('metal'), TRUE);
    $this->assertSame($slug, $this->products(CatalogUrl::CHEMISTRY, ['metal' => (string) $id]));
  }

  /**
   * Tests that values matching no option show the full list, without error.
   *
   * Left to the exposed form, they fail validation: Views aborts with an
   * empty list and an error message.
   */
  public function testUnknownValuesShowFullList(): void {
    $all = $this->products(CatalogUrl::CHEMISTRY);
    $this->assertNotEmpty($all);
    $queries = [
      ['metal' => ''],
      ['metal' => '99999'],
      ['metal' => 'no-such-metal'],
      ['sort_by' => 'bogus'],
      ['metal' => '', 'sort_by' => ''],
    ];
    foreach ($queries as $query) {
      $label = http_build_query($query);
      $this->assertSame($all, $this->products(CatalogUrl::CHEMISTRY, $query), $label);
      $this->assertStringNotContainsString('aria-invalid="true"', $this->getSession()->getPage()->getContent(), $label);
    }
  }

  /**
   * Tests that the catalog block keeps its view's cache contexts.
   *
   * Without url.query_args one filtered list would be cached for every URL.
   */
  public function testCatalogBlockVariesByQuery(): void {
    $blocks = $this->container->get('entity_type.manager')->getStorage('block_content')->loadByProperties(['type' => 'catalog']);
    $block = reset($blocks);
    $this->assertInstanceOf(BlockContentInterface::class, $block);
    $build = $this->container->get(BlockData::class)->build($block);
    $this->assertContains('url.query_args', CacheableMetadata::createFromRenderArray($build)->getCacheContexts());
  }

  /**
   * Products listed on a catalog page.
   *
   * @param string $path
   *   The catalog path.
   * @param array<string, string> $query
   *   Filters.
   *
   * @return list<string>
   *   Product paths, sorted.
   */
  private function products(string $path, array $query = []): array {
    $this->drupalGet($path, ['query' => $query]);
    $this->assertSession()->statusCodeEquals(200);
    preg_match_all('#href="(/(?:chemistry|equipment|spare-parts)/[a-z0-9-]+)"#', $this->getSession()->getPage()->getContent(), $m);
    $paths = array_values(array_unique($m[1]));
    sort($paths);
    return $paths;
  }

}
