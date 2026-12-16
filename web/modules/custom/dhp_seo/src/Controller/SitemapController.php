<?php

declare(strict_types=1);

namespace Drupal\dhp_seo\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Url;

/**
 * Serves /sitemap.xml: front page, landing pages, catalogs and product pages.
 *
 * Powder paints have no own page in the design (lists only): excluded.
 */
final class SitemapController implements ContainerInjectionInterface {

  use AutowireTrait;

  public const BUNDLES = ['landing_page', 'equipment', 'chemical', 'spare_part'];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Builds the sitemap.
   */
  public function __invoke(): CacheableResponse {
    $front = (string) $this->configFactory->get('system.site')->get('page.front');
    $urls = [Url::fromRoute('<front>', [], ['absolute' => TRUE])->toString() => NULL];
    // Catalogs are landing pages too (/equipment-catalog, /chemistry-catalog).
    $storage = $this->entityTypeManager->getStorage('node');
    $ids = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('status', 1)
      ->condition('type', self::BUNDLES, 'IN')
      ->sort('type')
      ->sort('title')
      ->execute();
    foreach ($storage->loadMultiple($ids) as $node) {
      if ('/node/' . $node->id() === $front) {
        continue;
      }
      $urls[$node->toUrl('canonical', ['absolute' => TRUE])->toString()] = date('Y-m-d', (int) $node->getChangedTime());
    }
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $loc => $lastmod) {
      $xml .= '  <url><loc>' . htmlspecialchars($loc, ENT_XML1) . '</loc>' . ($lastmod ? "<lastmod>$lastmod</lastmod>" : '') . "</url>\n";
    }
    $xml .= "</urlset>\n";
    $response = new CacheableResponse($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    $response->addCacheableDependency((new CacheableMetadata())->setCacheTags(['node_list', 'config:system.site'])->setCacheContexts(['url.site']));
    return $response;
  }

}
