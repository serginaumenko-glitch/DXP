<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_blocks\Builder\BlockBuilderInterface;
use Drupal\dhp_blocks\Builder\CatalogBuilder;

/**
 * Turns DHP block_content entities into dhp component render arrays.
 *
 * Editors fill plain fields; all markup comes from the components. Each
 * block type has a builder: a service tagged dhp_blocks.builder with its
 * bundle (see dhp_blocks.services.yml). A block type without a builder is
 * left to Drupal's own field rendering.
 */
final class BlockData {

  /**
   * Builders by block type.
   *
   * @var array<string, \Drupal\dhp_blocks\Builder\BlockBuilderInterface>
   */
  private array $builders = [];

  /**
   * Registers a builder (service collector).
   *
   * @param \Drupal\dhp_blocks\Builder\BlockBuilderInterface $builder
   *   The builder.
   * @param string $bundle
   *   Its block type: the «bundle» attribute of the service tag.
   */
  public function addBuilder(BlockBuilderInterface $builder, string $bundle = ''): void {
    if ($bundle === '') {
      throw new \LogicException(sprintf('The dhp_blocks.builder tag of %s needs a "bundle" attribute.', $builder::class));
    }
    $this->builders[$bundle] = $builder;
  }

  /**
   * Whether a block type is rendered by DHP.
   */
  public function handles(string $bundle): bool {
    return isset($this->builders[$bundle]);
  }

  /**
   * Block types rendered by DHP.
   *
   * @return list<string>
   *   Bundles.
   */
  public function bundles(): array {
    return array_keys($this->builders);
  }

  /**
   * Render array for a block: its content, framed by a section.
   *
   * @return array<string|int, mixed>
   *   Render array with the block's cacheability; no content without a
   *   builder or when the block has nothing to show.
   */
  public function build(BlockContentInterface $block, string $view_mode = 'full'): array {
    $builder = $this->builders[$block->bundle()] ?? NULL;
    $cache = CacheableMetadata::createFromObject($block);
    $content = $builder ? $builder->build($block, $cache, $view_mode) : [];
    if ($content && ($section = $builder->section($block, $cache)) !== NULL) {
      $content = [
        '#type' => 'component',
        '#component' => 'dhp:block-section',
        '#props' => $section,
        '#slots' => ['content' => $content],
      ];
    }
    // Add to the cacheability the builder's output carries (e.g. a view's
    // cache contexts), never replace it.
    CacheableMetadata::createFromRenderArray($content)->merge($cache)->applyTo($content);
    return $content;
  }

  /**
   * Allowed values of field_catalog: views with a «catalog» display.
   *
   * The allowed_values_function of field.storage.block_content.field_catalog.
   *
   * @return array<string, string>
   *   View ID => label.
   */
  public static function catalogOptions(): array {
    return \Drupal::service(CatalogBuilder::class)->options();
  }

}
