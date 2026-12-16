<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;

/**
 * Renders one DHP block type with the dxp components.
 *
 * Register an implementation as a service tagged
 * { name: dhp_blocks.builder, bundle: BLOCK_TYPE }; that is all it takes to
 * add a block type (see dhp_blocks.services.yml).
 */
interface BlockBuilderInterface {

  /**
   * The block's content, without the section frame.
   *
   * @param \Drupal\block_content\BlockContentInterface $block
   *   The block.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects the cacheability of everything the content depends on.
   * @param string $view_mode
   *   The view mode the block is rendered in.
   *
   * @return array<string|int, mixed>
   *   Render array; empty when there is nothing to show.
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array;

  /**
   * Props of the dxp:block-section frame around the content.
   *
   * @param \Drupal\block_content\BlockContentInterface $block
   *   The block.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects cacheability.
   *
   * @return array<string, mixed>|null
   *   Props, or NULL for full-bleed blocks that bring their own frame.
   */
  public function section(BlockContentInterface $block, CacheableMetadata $cache): ?array;

}
