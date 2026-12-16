<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_blocks\BlockFields;
use Drupal\dhp_site\SiteData;

/**
 * Call to action («Заклик до дії»): a band with a button and the phone.
 */
final class CtaBandBuilder extends BlockBuilderBase {

  public function __construct(
    BlockFields $fields,
    private readonly SiteData $siteData,
  ) {
    parent::__construct($fields);
  }

  /**
   * {@inheritdoc}
   *
   * Framed by its own wrapper, also in a full-width section.
   */
  public function section(BlockContentInterface $block, CacheableMetadata $cache): ?array {
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $f = $this->fields;
    $button = $f->link($block, 'field_link', $cache) ?? ['title' => 'Залишити заявку', 'url' => SiteData::requestUrl()];
    return $this->container(['wrap', 'w-full', 'py-12', 'lg:py-16'], [
      'band' => $this->component('dxp:cta-band', [
        'title' => $f->str($block, 'field_heading'),
        'text' => $f->str($block, 'field_text'),
        'button_title' => $button['title'],
        'button_url' => $button['url'],
        'phone' => $f->bool($block, 'field_show_phone') ? $this->siteData->contacts($cache)['main_phone'] : NULL,
      ]),
    ]);
  }

}
