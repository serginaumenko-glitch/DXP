<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\dhp_catalog\ProductData;
use Drupal\dhp_site\JsonLd;
use Drupal\node\NodeInterface;

/**
 * Product pages as schema.org Product and BreadcrumbList.
 */
final class StructuredDataHooks {

  public function __construct(
    private readonly RouteMatchInterface $routeMatch,
    private readonly ProductData $products,
    private readonly JsonLd $jsonLd,
  ) {}

  /**
   * Implements hook_page_attachments().
   */
  #[Hook('page_attachments')]
  public function pageAttachments(array &$attachments): void {
    $cache = (new CacheableMetadata())->addCacheContexts(['route']);
    $node = $this->routeMatch->getRouteName() === 'entity.node.canonical' ? $this->routeMatch->getParameter('node') : NULL;
    $type = $node instanceof NodeInterface ? $this->products->type($node) : NULL;
    if ($type) {
      $hero = $type->hero($node, $cache);
      if ($schema = $type->schema($node, $hero)) {
        $url = $this->jsonLd->absolute($this->url($node, $cache), $cache);
        $schema['url'] = $url;
        if (isset($schema['image'])) {
          $schema['image'] = $this->jsonLd->absolute($schema['image'], $cache);
        }
        $this->jsonLd->attach($attachments, 'product', $schema);
        $crumbs = [...$hero['breadcrumb'], ['title' => (string) $node->label(), 'url' => $url]];
        $this->jsonLd->attach($attachments, 'breadcrumb', $this->jsonLd->breadcrumbList($crumbs, $cache));
      }
    }
    CacheableMetadata::createFromRenderArray($attachments)->merge($cache)->applyTo($attachments);
  }

  /**
   * The node's path; its cacheability goes to $cache.
   */
  private function url(NodeInterface $node, CacheableMetadata $cache): string {
    $url = $node->toUrl()->toString(TRUE);
    $cache->addCacheableDependency($url);
    return $url->getGeneratedUrl();
  }

}
