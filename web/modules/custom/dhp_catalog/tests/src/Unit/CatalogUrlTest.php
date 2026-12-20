<?php

declare(strict_types=1);

namespace Drupal\Tests\dhp_catalog\Unit;

use Drupal\dhp_catalog\CatalogUrl;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the catalog links.
 */
#[CoversClass(CatalogUrl::class)]
#[Group('dhp_catalog')]
final class CatalogUrlTest extends UnitTestCase {

  /**
   * Tests catalog paths with and without filters.
   */
  public function testUrls(): void {
    $this->assertSame('/equipment-catalog', CatalogUrl::equipment());
    $this->assertSame('/equipment-catalog?category=zapchastini', CatalogUrl::equipment(['category' => 'zapchastini']));
    $this->assertSame(CatalogUrl::SPARE_PARTS, CatalogUrl::equipment(['category' => 'zapchastini']));
    $this->assertSame('/chemistry-catalog?metal=zn', CatalogUrl::chemistry(['metal' => 'zn']));
  }

  /**
   * Tests that filter values are encoded.
   */
  public function testEncoding(): void {
    $this->assertSame('/chemistry-catalog?direction=a%20b%26c', CatalogUrl::chemistry(['direction' => 'a b&c']));
  }

}
