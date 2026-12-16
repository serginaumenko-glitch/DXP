<?php

declare(strict_types=1);

namespace Drupal\dhp_seo\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Routing\AdminContext;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Url;
use Drupal\dhp_catalog\ProductData;
use Drupal\dhp_site\SiteData;
use Drupal\node\NodeInterface;

/**
 * JSON-LD structured data.
 */
final class DhpSeoHooks {

  public function __construct(
    private readonly RouteMatchInterface $routeMatch,
    private readonly SiteData $siteData,
    private readonly ProductData $products,
    private readonly AdminContext $adminContext,
    private readonly PathMatcherInterface $pathMatcher,
    private readonly FileUrlGeneratorInterface $fileUrlGenerator,
  ) {}

  /**
   * Implements hook_page_attachments().
   */
  #[Hook('page_attachments')]
  public function pageAttachments(array &$attachments): void {
    if ($this->adminContext->isAdminRoute()) {
      return;
    }
    $cache = new CacheableMetadata();
    $site_url = Url::fromRoute('<front>', [], ['absolute' => TRUE])->toString();
    $data = [];
    if ($this->pathMatcher->isFrontPage()) {
      $c = $this->siteData->contacts($cache);
      $b = $this->siteData->branding($cache);
      $data[] = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $b['name'],
        'alternateName' => 'ДХП',
        'url' => $site_url,
        'email' => $c['email'],
        'telephone' => array_column(array_merge([$c['main_phone']], $c['extra_phones']), 'label'),
        'address' => array_map(fn($l) => [
          '@type' => 'PostalAddress',
          'streetAddress' => $l['label'] ?? '',
          'addressCountry' => 'UA',
        ], $c['locations']),
      ]);
      $cache->addCacheContexts(['url.path.is_front']);
    }
    $node = $this->routeMatch->getParameter('node');
    if ($node instanceof NodeInterface && $this->routeMatch->getRouteName() === 'entity.node.canonical' && isset(ProductData::HUBS[$node->bundle()]) && $node->bundle() !== 'powder_paint') {
      $hero = $this->products->hero($node, $cache);
      $url = $node->toUrl('canonical', ['absolute' => TRUE])->toString();
      $image = $hero['images'][0]['src'] ?? NULL;
      $data[] = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $node->label(),
        'description' => $hero['subtitle'] ?: NULL,
        'image' => $image ? $this->fileUrlGenerator->generateAbsoluteString($image) : NULL,
        'sku' => $hero['article'] ?: NULL,
        'category' => $hero['eyebrow'] ?: NULL,
        'brand' => ['@type' => 'Brand', 'name' => $node->bundle() === 'chemical' ? 'Дніпрохімпром' : 'Gema'],
        'url' => $url,
      ]);
      $items = [];
      foreach (array_merge($hero['breadcrumb'], [['title' => $node->label(), 'url' => $url]]) as $i => $crumb) {
        $items[] = [
          '@type' => 'ListItem',
          'position' => $i + 1,
          'name' => $crumb['title'],
          'item' => str_starts_with($crumb['url'], 'http') ? $crumb['url'] : rtrim($site_url, '/') . $crumb['url'],
        ];
      }
      $data[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
      $cache->addCacheableDependency($node);
      $cache->addCacheContexts(['route']);
    }
    foreach ($data as $i => $item) {
      $attachments['#attached']['html_head'][] = [[
        '#type' => 'html_tag',
        '#tag' => 'script',
        '#attributes' => ['type' => 'application/ld+json'],
        '#value' => json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG),
      ], 'dhp_seo_jsonld_' . $i,
      ];
    }
    $cache->applyTo($attachments);
  }

}
