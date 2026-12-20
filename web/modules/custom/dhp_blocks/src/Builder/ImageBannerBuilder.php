<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;

/**
 * Image banner («Банер-зображення»): full-bleed image with a caption.
 */
final class ImageBannerBuilder extends BlockBuilderBase {

  /**
   * {@inheritdoc}
   */
  public function section(BlockContentInterface $block, CacheableMetadata $cache): ?array {
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $image = $this->fields->images($block, 'field_image', 'wide', $cache)[0] ?? NULL;
    return $image ? $this->component('dhp:image-banner', [
      'image' => $image['src'],
      'alt' => $image['alt'],
      'caption' => $this->fields->str($block, 'field_caption'),
    ]) : [];
  }

}
