<?php

declare(strict_types=1);

namespace Drupal\dhp_site;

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
 * Reads plain fields of DHP entities into template-ready values.
 *
 * Shared by the block builders (dhp_blocks) and the product types
 * (dhp_catalog). Every method that touches other entities, URLs or access
 * adds its cache dependencies to the given CacheableMetadata.
 */
class FieldReader {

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
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $e
   *   The entity.
   * @param string $field
   *   The field name.
   * @param string $property
   *   The property to read: «color» of a colour field, for example.
   */
  public function str(ContentEntityInterface $e, string $field, string $property = 'value'): string {
    return $e->hasField($field) ? trim((string) $e->get($field)->{$property}) : '';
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
   * All links of a multi-value link field the current user may open.
   *
   * @return list<array{title: string, url: string}>
   *   Links: title (or «Детальніше») and URL.
   */
  public function links(ContentEntityInterface $e, string $field, CacheableMetadata $cache): array {
    if (!$e->hasField($field)) {
      return [];
    }
    $links = [];
    foreach ($e->get($field) as $item) {
      $url = $item instanceof LinkItemInterface ? $this->url($item->getUrl(), $cache) : NULL;
      if ($url !== NULL) {
        $links[] = ['title' => (string) ($item->get('title')->getValue() ?: self::LINK_TITLE), 'url' => $url];
      }
    }
    return $links;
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
   * @param \Drupal\Core\Entity\ContentEntityInterface $e
   *   The entity.
   * @param string $field
   *   A media reference field.
   * @param string $style
   *   Image style of «src».
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects the media, files and image styles.
   * @param string|null $thumb_style
   *   Image style of «thumb»; NULL: no thumbnail.
   * @param string $alt
   *   Alternative text for images without one.
   *
   * @return list<array{src: string, alt: string, width: int|null, height: int|null, fit: 'contain'|'cover', thumb?: string}>
   *   Images the current user may view; width and height after the style.
   *   fit: «contain» for product shots on white (media field_cutout).
   */
  public function images(ContentEntityInterface $e, string $field, string $style, CacheableMetadata $cache, ?string $thumb_style = NULL, string $alt = ''): array {
    if (!$e->hasField($field)) {
      return [];
    }
    $image_style = $this->imageStyle($style, $cache);
    $thumb_image_style = $thumb_style !== NULL ? $this->imageStyle($thumb_style, $cache) : NULL;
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
      $uri = $file->getFileUri();
      $dimensions = ['width' => $item->width, 'height' => $item->height];
      $image_style?->transformDimensions($dimensions, $uri);
      $image = [
        'src' => $image_style?->buildUrl($uri) ?? $file->createFileUrl(),
        'alt' => (string) $item->alt ?: $alt,
        'width' => $dimensions['width'] ? (int) $dimensions['width'] : NULL,
        'height' => $dimensions['height'] ? (int) $dimensions['height'] : NULL,
        // A product shot on white is shown whole; a photo fills its frame.
        'fit' => $media->hasField('field_cutout') && $media->get('field_cutout')->value ? 'contain' : 'cover',
      ];
      if ($thumb_style !== NULL) {
        $image['thumb'] = $thumb_image_style?->buildUrl($uri) ?? $file->createFileUrl();
      }
      $images[] = $image;
    }
    return $images;
  }

  /**
   * Label of a list field's value (list_string, list_integer).
   */
  public function listLabel(ContentEntityInterface $e, string $field): string {
    if (!$e->hasField($field) || $e->get($field)->isEmpty()) {
      return '';
    }
    $allowed = $e->get($field)->getFieldDefinition()->getSetting('allowed_values');
    return (string) ($allowed[$e->get($field)->value] ?? '');
  }

  /**
   * Viewable terms referenced by a field.
   *
   * @return list<\Drupal\taxonomy\TermInterface>
   *   Terms, in order.
   */
  public function terms(ContentEntityInterface $e, string $field, CacheableMetadata $cache): array {
    return array_values(array_filter($this->references($e, $field, $cache), fn($t) => $t instanceof TermInterface));
  }

  /**
   * The first viewable term referenced by a field.
   */
  public function term(ContentEntityInterface $e, string $field, CacheableMetadata $cache): ?TermInterface {
    return $this->terms($e, $field, $cache)[0] ?? NULL;
  }

  /**
   * Label of the first viewable term referenced by a field ('' without one).
   */
  public function termLabel(ContentEntityInterface $e, string $field, CacheableMetadata $cache): string {
    return (string) ($this->term($e, $field, $cache)?->label() ?? '');
  }

  /**
   * Labels of the viewable terms referenced by a field.
   *
   * @return list<string>
   *   Labels.
   */
  public function termLabels(ContentEntityInterface $e, string $field, CacheableMetadata $cache): array {
    return array_map(fn(TermInterface $t) => (string) $t->label(), $this->terms($e, $field, $cache));
  }

  /**
   * Paragraphs of a plain multi-line text field, split on blank lines.
   *
   * @return list<string>
   *   Paragraphs.
   */
  public function textParagraphs(ContentEntityInterface $e, string $field): array {
    return array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', $this->str($e, $field)) ?: [])));
  }

  /**
   * An image style, loaded once per request.
   */
  protected function imageStyle(string $id, CacheableMetadata $cache): ?ImageStyleInterface {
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
