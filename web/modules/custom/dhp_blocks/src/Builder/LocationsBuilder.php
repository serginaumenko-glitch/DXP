<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_blocks\BlockFields;
use Drupal\dhp_site\SiteData;

/**
 * Addresses («Адреси»): location cards from the global contacts settings.
 */
final class LocationsBuilder extends BlockBuilderBase {

  public function __construct(
    BlockFields $fields,
    private readonly SiteData $siteData,
  ) {
    parent::__construct($fields);
  }

  /**
   * {@inheritdoc}
   */
  protected function ownsHeading(BlockContentInterface $block): bool {
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $cards = array_map(fn($l) => $this->component('dhp:location-card', $l), $this->siteData->contacts($cache)['locations']);
    if (!$cards) {
      return [];
    }
    // Heading on the left, cards on the right.
    return $this->component('dhp:split-section', [
      'eyebrow' => $this->fields->str($block, 'field_eyebrow') ?: NULL,
      'heading' => $this->fields->str($block, 'field_heading') ?: NULL,
    ], [
      'content' => $this->container(['grid', 'gap-4', 'sm:grid-cols-2'], $cards),
    ]);
  }

}
