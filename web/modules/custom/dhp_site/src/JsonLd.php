<?php

declare(strict_types=1);

namespace Drupal\dhp_site;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Url;

/**
 * Schema.org structured data (JSON-LD) in the page head.
 */
final class JsonLd {

  /**
   * Adds a schema.org item to the page head.
   *
   * @param array<string, mixed> $attachments
   *   The page attachments (hook_page_attachments()).
   * @param string $key
   *   Unique key of the item on the page.
   * @param array<string, mixed> $item
   *   The item, without @context; empty values are left out.
   */
  public function attach(array &$attachments, string $key, array $item): void {
    $item = ['@context' => 'https://schema.org'] + array_filter($item, fn($value) => $value !== NULL && $value !== '' && $value !== []);
    $attachments['#attached']['html_head'][] = [
      [
        '#type' => 'html_tag',
        '#tag' => 'script',
        '#attributes' => ['type' => 'application/ld+json'],
        '#value' => json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG),
      ],
      'dhp_jsonld_' . $key,
    ];
  }

  /**
   * An absolute URL; absolute URLs are returned as they are.
   */
  public function absolute(string $url, CacheableMetadata $cache): string {
    if (preg_match('#^https?://#', $url)) {
      return $url;
    }
    return rtrim($this->siteUrl($cache), '/') . '/' . ltrim($url, '/');
  }

  /**
   * The front page URL, absolute.
   */
  public function siteUrl(CacheableMetadata $cache): string {
    $url = Url::fromRoute('<front>', [], ['absolute' => TRUE])->toString(TRUE);
    $cache->addCacheableDependency($url);
    return $url->getGeneratedUrl();
  }

  /**
   * A BreadcrumbList item.
   *
   * @param list<array{title: string, url: string}> $crumbs
   *   Crumbs, the current page last.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects the URL cacheability.
   *
   * @return array<string, mixed>
   *   The item.
   */
  public function breadcrumbList(array $crumbs, CacheableMetadata $cache): array {
    $items = [];
    foreach ($crumbs as $i => $crumb) {
      $items[] = [
        '@type' => 'ListItem',
        'position' => $i + 1,
        'name' => $crumb['title'],
        'item' => $this->absolute($crumb['url'], $cache),
      ];
    }
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
  }

}
