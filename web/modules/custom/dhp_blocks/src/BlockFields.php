<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Url;
use Drupal\file\FileInterface;
use Drupal\image\ImageStyleInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\link\LinkItemInterface;
use Drupal\media\MediaInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Reads the plain fields of DHP blocks into template-ready values.
 *
 * Every method that touches other entities, URLs or access adds its cache
 * dependencies to the given CacheableMetadata.
 */
final class BlockFields {

  /**
   * Link text when the editor leaves the link title empty.
   */
  public const LINK_TITLE = 'Детальніше';

  /**
   * Loaded image styles by ID (NULL: no such style).
   *
   * @var array<string, \Drupal\image\ImageStyleInterface|null>
   */
  private array $imageStyles = [];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly EntityFieldManagerInterface $entityFieldManager,
  ) {}

  /**
   * Plain string, trimmed; '' when the field is missing or empty.
   */
  public function str(ContentEntityInterface $e, string $field): string {
    return $e->hasField($field) ? trim((string) $e->get($field)->value) : '';
  }

  /**
   * Multi-value strings, trimmed, empty values dropped.
   *
   * @return list<string>
   *   Values.
   */
  public function strs(ContentEntityInterface $e, string $field): array {
    return $e->hasField($field) ? array_values(array_filter(array_map('trim', array_column($e->get($field)->getValue(), 'value')))) : [];
  }

  /**
   * Boolean field.
   */
  public function bool(ContentEntityInterface $e, string $field): bool {
    return $e->hasField($field) && (bool) $e->get($field)->value;
  }

  /**
   * Link field as {title, url}.
   *
   * @return array{title: string, url: string}|null
   *   NULL when empty or when the current user may not open the link.
   */
  public function link(ContentEntityInterface $e, string $field, CacheableMetadata $cache): ?array {
    if (!$e->hasField($field) || $e->get($field)->isEmpty()) {
      return NULL;
    }
    $item = $e->get($field)->first();
    if (!$item instanceof LinkItemInterface) {
      return NULL;
    }
    $url = $this->url($item->getUrl(), $cache);
    return $url === NULL ? NULL : [
      'title' => (string) ($item->get('title')->getValue() ?: self::LINK_TITLE),
      'url' => $url,
    ];
  }

  /**
   * URL string, or NULL when the current user may not open it.
   */
  public function url(Url $url, CacheableMetadata $cache): ?string {
    $access = $url->access(NULL, TRUE);
    $cache->addCacheableDependency($access);
    if (!$access->isAllowed()) {
      return NULL;
    }
    $generated = $url->toString(TRUE);
    $cache->addCacheableDependency($generated);
    return $generated->getGeneratedUrl();
  }

  /**
   * Canonical URL string of an entity the caller has checked access for.
   */
  public function entityUrl(EntityInterface $entity, CacheableMetadata $cache): string {
    $generated = $entity->toUrl()->toString(TRUE);
    $cache->addCacheableDependency($generated);
    return $generated->getGeneratedUrl();
  }

  /**
   * The entities among $entities the current user may view, in order.
   *
   * @param array<\Drupal\Core\Entity\EntityInterface> $entities
   *   Entities.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects the access results and the entities.
   *
   * @return list<\Drupal\Core\Entity\EntityInterface>
   *   Viewable entities.
   */
  public function viewable(array $entities, CacheableMetadata $cache): array {
    $viewable = [];
    foreach ($entities as $entity) {
      $access = $entity->access('view', NULL, TRUE);
      $cache->addCacheableDependency($access)->addCacheableDependency($entity);
      if ($access->isAllowed()) {
        $viewable[] = $entity;
      }
    }
    return $viewable;
  }

  /**
   * Viewable entities referenced by a field, in order.
   *
   * @return list<\Drupal\Core\Entity\EntityInterface>
   *   Entities.
   */
  public function references(ContentEntityInterface $e, string $field, CacheableMetadata $cache): array {
    return $e->hasField($field) ? $this->viewable($e->get($field)->referencedEntities(), $cache) : [];
  }

  /**
   * Referenced paragraphs (their access follows the host block).
   *
   * @return list<\Drupal\Core\Entity\ContentEntityInterface>
   *   Paragraphs.
   */
  public function paragraphs(ContentEntityInterface $e, string $field, CacheableMetadata $cache): array {
    if (!$e->hasField($field)) {
      return [];
    }
    $items = [];
    foreach ($e->get($field)->referencedEntities() as $paragraph) {
      if ($paragraph instanceof ContentEntityInterface) {
        $cache->addCacheableDependency($paragraph);
        $items[] = $paragraph;
      }
    }
    return $items;
  }

  /**
   * Published top-level terms of a vocabulary the current user may view.
   *
   * @return list<\Drupal\taxonomy\TermInterface>
   *   Terms in vocabulary order.
   */
  public function topTerms(string $vid, CacheableMetadata $cache): array {
    $cache->addCacheTags(['taxonomy_term_list:' . $vid]);
    $terms = $this->entityTypeManager->getStorage('taxonomy_term')->loadTree($vid, 0, 1, TRUE);
    return array_values(array_filter($this->viewable($terms, $cache), fn($t) => $t instanceof TermInterface));
  }

  /**
   * Published nodes per referenced term, in one grouped query.
   *
   * @param string $field
   *   A node term reference field, e.g. field_category.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Cacheability: the list tags of the bundles with the field.
   *
   * @return array<int, int>
   *   Term ID => number of nodes.
   */
  public function countByTerm(string $field, CacheableMetadata $cache): array {
    $bundles = array_keys($this->entityFieldManager->getFieldMap()['node'][$field]['bundles'] ?? []);
    if (!$bundles) {
      return [];
    }
    $cache->addCacheTags(array_map(fn($bundle) => 'node_list:' . $bundle, $bundles));
    $cache->addCacheContexts(['user.node_grants:view']);
    $rows = $this->entityTypeManager->getStorage('node')->getAggregateQuery()
      ->accessCheck(TRUE)
      ->condition('status', 1)
      ->condition('type', $bundles, 'IN')
      ->groupBy($field)
      ->aggregate('nid', 'COUNT')
      ->execute();
    $counts = [];
    foreach ($rows as $row) {
      $tid = $row[$field . '_target_id'] ?? NULL;
      if ($tid !== NULL) {
        $counts[(int) $tid] = (int) $row['nid_count'];
      }
    }
    return $counts;
  }

  /**
   * Images of a media reference field.
   *
   * @return list<array{src: string, alt: string, width: int|null, height: int|null}>
   *   Images the current user may view; width and height after the style.
   */
  public function images(ContentEntityInterface $e, string $field, string $style, CacheableMetadata $cache): array {
    if (!$e->hasField($field)) {
      return [];
    }
    $image_style = $this->imageStyle($style, $cache);
    $images = [];
    foreach ($this->viewable($e->get($field)->referencedEntities(), $cache) as $media) {
      if (!$media instanceof MediaInterface || !$media->hasField('field_media_image')) {
        continue;
      }
      $item = $media->get('field_media_image')->first();
      $file = $item instanceof ImageItem ? $item->entity : NULL;
      if (!$file instanceof FileInterface) {
        continue;
      }
      $cache->addCacheableDependency($file);
      $dimensions = ['width' => $item->width, 'height' => $item->height];
      $image_style?->transformDimensions($dimensions, $file->getFileUri());
      $images[] = [
        'src' => $image_style?->buildUrl($file->getFileUri()) ?? $file->createFileUrl(),
        'alt' => (string) $item->alt,
        'width' => $dimensions['width'] ? (int) $dimensions['width'] : NULL,
        'height' => $dimensions['height'] ? (int) $dimensions['height'] : NULL,
      ];
    }
    return $images;
  }

  /**
   * Heading props for blocks that render their own heading.
   *
   * @return array{eyebrow: ?string, heading: ?string, intro: ?string, link: ?array}
   *   Props.
   */
  public function heading(ContentEntityInterface $b, CacheableMetadata $cache): array {
    return [
      'eyebrow' => $this->str($b, 'field_eyebrow') ?: NULL,
      'heading' => $this->str($b, 'field_heading') ?: NULL,
      'intro' => $this->str($b, 'field_intro') ?: NULL,
      'link' => $this->link($b, 'field_link', $cache),
    ];
  }

  /**
   * Card from the field_caption* fields, or NULL without a caption.
   *
   * @return array{eyebrow: ?string, title: string, text: ?string, link_title: ?string, url: ?string}|null
   *   Card props.
   */
  public function captionCard(ContentEntityInterface $b, CacheableMetadata $cache): ?array {
    $title = $this->str($b, 'field_caption');
    if ($title === '') {
      return NULL;
    }
    $link = $this->link($b, 'field_caption_link', $cache);
    return [
      'eyebrow' => $this->str($b, 'field_label') ?: NULL,
      'title' => $title,
      'text' => $this->str($b, 'field_caption_text') ?: NULL,
      'link_title' => $link['title'] ?? NULL,
      'url' => $link['url'] ?? NULL,
    ];
  }

  /**
   * Stat items (stat_item paragraphs in field_stats or field_items).
   *
   * @return list<array{value: string, label: string, note: ?string}>
   *   Stats.
   */
  public function stats(ContentEntityInterface $b, CacheableMetadata $cache): array {
    $field = $b->hasField('field_stats') ? 'field_stats' : 'field_items';
    return array_map(fn($p) => [
      'value' => $this->str($p, 'field_value'),
      'label' => $this->str($p, 'field_label'),
      'note' => $this->str($p, 'field_note') ?: NULL,
    ], $this->paragraphs($b, $field, $cache));
  }

  /**
   * An image style, loaded once per request.
   */
  private function imageStyle(string $id, CacheableMetadata $cache): ?ImageStyleInterface {
    if (!array_key_exists($id, $this->imageStyles)) {
      $style = $this->entityTypeManager->getStorage('image_style')->load($id);
      $this->imageStyles[$id] = $style instanceof ImageStyleInterface ? $style : NULL;
    }
    if ($this->imageStyles[$id]) {
      $cache->addCacheableDependency($this->imageStyles[$id]);
    }
    return $this->imageStyles[$id];
  }

}
