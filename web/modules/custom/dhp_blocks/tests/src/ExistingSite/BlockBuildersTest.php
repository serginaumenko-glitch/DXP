<?php

declare(strict_types=1);

namespace Drupal\Tests\dhp_blocks\ExistingSite;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\dhp_blocks\BlockData;
use Drupal\dhp_blocks\Builder\CatalogBuilder;
use Drupal\views\Views;
use PHPUnit\Framework\Attributes\Group;
use weitzman\DrupalTestTraits\ExistingSiteBase;

/**
 * Tests the DHP block builders against the site's block types and content.
 *
 * Read-only: renders the existing blocks, creates nothing.
 */
#[Group('dhp_blocks')]
final class BlockBuildersTest extends ExistingSiteBase {

  /**
   * Block types left to Drupal's field rendering on purpose.
   */
  private const NOT_DHP = ['basic'];

  /**
   * Tests that every block type but the plain ones has a builder.
   */
  public function testEveryBlockTypeHasBuilder(): void {
    $types = array_keys($this->container->get('entity_type.bundle.info')->getBundleInfo('block_content'));
    $missing = array_diff($types, $this->blockData()->bundles(), self::NOT_DHP);
    $this->assertSame([], array_values($missing), 'Block types without a dhp_blocks.builder service.');
    $this->assertSame([], array_values(array_diff($this->blockData()->bundles(), $types)), 'Builders for block types that do not exist.');
  }

  /**
   * Tests that every block type with content renders at least one block.
   *
   * Catches a builder that silently returns nothing, as product_rail once
   * did.
   */
  public function testEveryBlockTypeRenders(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('block_content');
    $renderer = $this->container->get('renderer');
    $checked = 0;
    foreach ($this->blockData()->bundles() as $bundle) {
      $ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', $bundle)->execute();
      if (!$ids) {
        continue;
      }
      $rendered = FALSE;
      foreach ($storage->loadMultiple($ids) as $block) {
        $build = $this->blockData()->build($block);
        if ($build && trim((string) $renderer->renderInIsolation($build)) !== '') {
          $rendered = TRUE;
          break;
        }
      }
      $this->assertTrue($rendered, sprintf('No «%s» block renders anything.', $bundle));
      $checked++;
    }
    $this->assertGreaterThan(0, $checked, 'The site has no DHP blocks to check.');
  }

  /**
   * Tests that a product rail of picked products renders their cards.
   */
  public function testSelectedProductRailRendersPickedProducts(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('block_content');
    $ids = $storage->getQuery()->accessCheck(FALSE)
      ->condition('type', 'product_rail')
      ->condition('field_source', 'selected')
      ->exists('field_nodes')
      ->range(0, 1)
      ->execute();
    if (!$ids) {
      $this->markTestSkipped('No product rail with picked products.');
    }
    $block = $storage->load(reset($ids));
    $this->assertInstanceOf(BlockContentInterface::class, $block);
    $build = $this->blockData()->build($block);
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $first = $block->get('field_nodes')->entity;
    $this->assertNotNull($first);
    $this->assertStringContainsString((string) $first->label(), html_entity_decode($html));
  }

  /**
   * Tests the catalog texts on AJAX requests (block ID from the request).
   *
   * Only a viewable catalog block of the very view counts.
   */
  public function testCatalogSettingsFromArguments(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('block_content');
    $ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', 'catalog')->execute();
    $blocks = array_filter($storage->loadMultiple($ids), fn($b) => $b->access('view', new AnonymousUserSession()));
    if (!$blocks) {
      $this->markTestSkipped('No published catalog block.');
    }
    $switcher = $this->container->get('account_switcher');
    $switcher->switchTo(new AnonymousUserSession());
    try {
      foreach ($blocks as $block) {
        $view_id = (string) $block->get('field_catalog')->value;
        $this->assertNotNull($this->catalogSettings($view_id, (string) $block->id()), "Catalog block {$block->id()} gives its view texts.");
        $this->assertNull($this->catalogSettings($view_id, 'abc'), 'A non-numeric argument gives no texts.');
        $this->assertNull($this->catalogSettings($view_id, '999999999'), 'A missing block gives no texts.');
        foreach ($blocks as $other) {
          if ($other->get('field_catalog')->value !== $view_id) {
            $this->assertNull($this->catalogSettings($view_id, (string) $other->id()), 'A block of another view gives no texts.');
          }
        }
      }
    }
    finally {
      $switcher->switchBack();
    }
  }

  /**
   * Runs a catalog view's pre-execute with one argument; returns its texts.
   *
   * @return array<string, mixed>|null
   *   The #dhp_catalog texts, if set.
   */
  private function catalogSettings(string $view_id, string $argument): ?array {
    $view = Views::getView($view_id);
    $this->assertNotNull($view);
    $this->assertTrue($view->setDisplay(CatalogBuilder::DISPLAY));
    $view->setArguments([$argument]);
    $view->preExecute();
    return $view->element['#dhp_catalog'] ?? NULL;
  }

  /**
   * The block data service.
   */
  private function blockData(): BlockData {
    return $this->container->get(BlockData::class);
  }

}
