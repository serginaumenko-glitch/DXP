<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;

/**
 * Callout («Порада»): a highlighted tip.
 */
final class CalloutBuilder extends BlockBuilderBase {

  /**
   * Label when the editor sets none.
   */
  public const LABEL = 'Порада технолога';

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $text = $this->fields->str($block, 'field_text');
    return $text === '' ? [] : $this->container(['max-w-[68ch]'], [
      'callout' => $this->component('dxp:callout', [
        'label' => $this->fields->str($block, 'field_label') ?: self::LABEL,
        'text' => $text,
      ]),
    ]);
  }

}
