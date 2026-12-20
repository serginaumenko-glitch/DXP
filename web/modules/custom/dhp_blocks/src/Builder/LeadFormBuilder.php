<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_blocks\BlockFields;
use Drupal\dhp_site\LeadForms;
use Drupal\dhp_site\SiteData;

/**
 * Request form («Форма заявки»): the lead form beside the phone.
 */
final class LeadFormBuilder extends BlockBuilderBase {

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
    return $this->component('dhp:lead-section', [
      'eyebrow' => $f->str($block, 'field_eyebrow') ?: NULL,
      'heading' => $f->str($block, 'field_heading') ?: NULL,
      'text' => $f->str($block, 'field_text'),
      // The phone only, as in the prototype: the email is on Contacts.
      'phone' => $c['main_phone'],
    ], [
      'form' => $this->leadForms->build(
        $f->str($block, 'field_anchor') ?: SiteData::REQUEST_ANCHOR,
        $f->str($block, 'field_need') ?: NULL,
      ),
    ]);
  }

}
