<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\dhp_blocks\BlockFields;
use Drupal\node\NodeInterface;

/**
 * Hero («Перший екран»): full-bleed, with breadcrumbs off the front page.
 */
final class HeroBuilder extends BlockBuilderBase {

  public function __construct(
    BlockFields $fields,
    private readonly PathMatcherInterface $pathMatcher,
    private readonly RouteMatchInterface $routeMatch,
  ) {
    parent::__construct($fields);
  }

  /**
   * {@inheritdoc}
   */
  public function section(BlockContentInterface $block, CacheableMetadata $cache): ?array {
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $f = $this->fields;
    $image = $f->images($block, 'field_image', 'wide', $cache)[0] ?? NULL;
    $caption = $f->captionCard($block, $cache);
    return $this->component('dhp:hero', [
      'tone' => in_array($f->str($block, 'field_background'), ['none', 'surface'], TRUE) ? 'light' : 'dark',
      'crumbs' => $this->crumbs($block, $cache),
      'eyebrow' => $f->str($block, 'field_eyebrow'),
      'title' => $f->str($block, 'field_heading'),
      'lead' => $f->str($block, 'field_text'),
      'primary' => $f->link($block, 'field_link', $cache),
      'secondary' => $f->link($block, 'field_link_secondary', $cache),
      'stats' => $f->stats($block, $cache),
      'image' => $image['src'] ?? NULL,
      'image_alt' => $image['alt'] ?? '',
      'image_width' => $image['width'] ?? NULL,
      'image_height' => $image['height'] ?? NULL,
      'mosaic' => array_slice($f->images($block, 'field_images', 'card', $cache), 0, 3),
      'image_position' => $f->str($block, 'field_image_position') === 'background' ? 'background' : 'side',
      // The hero caption has no eyebrow.
      'caption' => $caption ? array_diff_key($caption, ['eyebrow' => TRUE]) : NULL,
    ]);
  }

  /**
   * Breadcrumbs: none on the front page, else «Головна» › page title.
   *
   * @return list<array{title: string, url: ?string}>
   *   Crumbs.
   */
  private function crumbs(BlockContentInterface $block, CacheableMetadata $cache): array {
    $cache->addCacheContexts(['url.path.is_front', 'route']);
    if ($this->pathMatcher->isFrontPage()) {
      return [];
    }
    $node = $this->routeMatch->getParameter('node');
    if ($node instanceof NodeInterface) {
      $cache->addCacheableDependency($node);
    }
    $title = $node instanceof NodeInterface ? (string) $node->label() : $this->fields->str($block, 'field_heading');
    return [
      ['title' => 'Головна', 'url' => '/'],
      ['title' => $title, 'url' => NULL],
    ];
  }

}
