<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_blocks\BlockFields;
use Drupal\dhp_leads\LeadForms;
use Drupal\dhp_site\SiteData;

/**
 * Contacts («Контакти»): the contacts panel from the global settings.
 *
 * With a heading, the request form stands beside the contacts.
 */
final class ContactsBuilder extends BlockBuilderBase {

  public function __construct(
    BlockFields $fields,
    private readonly SiteData $siteData,
    private readonly LeadForms $leadForms,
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
    $f = $this->fields;
    $c = $this->siteData->contacts($cache);
    $heading = $f->str($block, 'field_heading');
    $anchor = $f->str($block, 'field_anchor') ?: SiteData::REQUEST_ANCHOR;
    return $this->component('dxp:contacts-panel', [
      'main_phone' => $c['main_phone'],
      'phones' => $c['extra_phones'],
      'email' => $c['email'],
      'viber' => $c['viber'],
      'telegram' => $c['telegram'],
      'locations' => $c['locations'],
      'form_id' => $heading !== '' ? $anchor : NULL,
      'eyebrow' => $f->str($block, 'field_eyebrow') ?: NULL,
      'heading' => $heading ?: NULL,
      'text' => $f->str($block, 'field_text') ?: NULL,
    ], $heading !== '' ? ['form' => $this->leadForms->build($anchor)] : []);
  }

}
