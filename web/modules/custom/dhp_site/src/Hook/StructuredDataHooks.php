<?php

declare(strict_types=1);

namespace Drupal\dhp_site\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\dhp_site\JsonLd;
use Drupal\dhp_site\SiteData;

/**
 * The company as schema.org Organization, on the front page.
 *
 * Products add their own structured data (dhp_catalog).
 */
final class StructuredDataHooks {

  public function __construct(
    private readonly PathMatcherInterface $pathMatcher,
    private readonly SiteData $siteData,
    private readonly JsonLd $jsonLd,
  ) {}

  /**
   * Implements hook_page_attachments().
   */
  #[Hook('page_attachments')]
  public function pageAttachments(array &$attachments): void {
    $cache = (new CacheableMetadata())->addCacheContexts(['url.path.is_front']);
    if ($this->pathMatcher->isFrontPage()) {
      $contacts = $this->siteData->contacts($cache);
      $this->jsonLd->attach($attachments, 'organization', [
        '@type' => 'Organization',
        'name' => $this->siteData->branding($cache)['name'],
        'alternateName' => 'ДХП',
        'url' => $this->jsonLd->siteUrl($cache),
        'email' => $contacts['email'],
        'telephone' => array_column(array_merge([$contacts['main_phone']], $contacts['extra_phones']), 'label'),
        'address' => array_map(fn($location) => [
          '@type' => 'PostalAddress',
          'streetAddress' => $location['label'] ?? '',
          'addressCountry' => 'UA',
        ], $contacts['locations']),
      ]);
    }
    CacheableMetadata::createFromRenderArray($attachments)->merge($cache)->applyTo($attachments);
  }

}
