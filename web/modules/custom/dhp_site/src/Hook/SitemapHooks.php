<?php

declare(strict_types=1);

namespace Drupal\dhp_site\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\simple_sitemap\Entity\SimpleSitemapInterface;

/**
 * The XML sitemap (Simple XML Sitemap).
 *
 * Which pages are listed is set per content type in the module's settings
 * (config): landing pages and products; powder paints are left out, their
 * pages are noindex with the paints page as canonical (metatag).
 */
final class SitemapHooks {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Implements hook_simple_sitemap_links_alter().
   *
   * The front page is listed as «/» (a custom link). The front page node
   * is a landing page too: drops its own alias, which would list the same
   * page twice.
   */
  #[Hook('simple_sitemap_links_alter')]
  public function linksAlter(array &$links, SimpleSitemapInterface $sitemap): void {
    $front = (string) $this->configFactory->get('system.site')->get('page.front');
    foreach ($links as $key => $link) {
      $entity = $link['meta']['entity_info'] ?? [];
      $is_front_node = ($entity['entity_type'] ?? '') === 'node' && '/node/' . ($entity['id'] ?? '') === $front;
      // The custom link resolves to the same node: keep it, it is «/».
      $url = $link['url'] ?? '';
      if ($is_front_node && is_string($url) && (parse_url($url, PHP_URL_PATH) ?: '/') !== '/') {
        unset($links[$key]);
      }
    }
  }

}
