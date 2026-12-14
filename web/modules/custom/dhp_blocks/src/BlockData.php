<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\dhp_catalog\ProductData;
use Drupal\dhp_catalog\TermSlug;
use Drupal\dhp_leads\Form\LeadForm;
use Drupal\dhp_site\SiteData;
use Drupal\media\MediaInterface;
use Drupal\node\NodeInterface;

/**
 * Turns DHP block_content entities into dxp component render arrays.
 *
 * Editors fill plain fields; all markup comes from the components.
 */
final class BlockData {

  /**
   * DHP block types: machine name => label.
   */
  public const TYPES = [
    'hero' => 'Перший екран',
    'image_banner' => 'Банер-зображення',
    'card_grid' => 'Картки',
    'category_cards' => 'Розділи каталогу',
    'process_line' => 'Лінія підготовки',
    'product_rail' => 'Добірка товарів',
    'metal_tiles' => 'Плитки металів',
    'text_media' => 'Текст і фото',
    'stat_strip' => 'Смуга показників',
    'comparison' => 'Порівняння моделей',
    'callout' => 'Порада',
    'faq' => 'Питання і відповіді',
    'service_cards' => 'Картки послуг',
    'steps' => 'Кроки',
    'paint_showcase' => 'Порошкові фарби',
    'cta_band' => 'Заклик до дії',
    'locations' => 'Адреси',
    'contacts' => 'Контакти',
    'lead_form' => 'Форма заявки',
  ];

  /**
   * Product rail sources => product_rails view display.
   */
  public const RAILS = [
    'popular_equipment' => 'Популярне обладнання',
    'spare_parts' => 'Запчастини',
    'chemistry' => 'Хімія',
    'selected' => 'Вибрані товари',
  ];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly ProductData $products,
    private readonly SiteData $siteData,
  ) {}

  /**
   * Render array for a block.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  public function build(BlockContentInterface $block): array {
    $cache = CacheableMetadata::createFromObject($block);
    $method = lcfirst(str_replace('_', '', ucwords($block->bundle(), '_')));
    $content = method_exists($this, $method) ? $this->$method($block, $cache) : [];
    // Full-bleed blocks bring their own frame.
    if (!in_array($block->bundle(), ['hero', 'image_banner', 'cta_band'], TRUE) && $content) {
      $content = $this->c('dxp:block-section', [
        'background' => $this->str($block, 'field_background') ?: 'none',
        'id' => $this->str($block, 'field_anchor') ?: NULL,
        'heading' => $this->str($block, 'field_heading') ?: NULL,
        'intro' => $this->str($block, 'field_intro') ?: NULL,
        'link' => $this->link($block, 'field_link'),
      ], ['content' => $content]);
    }
    $cache->applyTo($content);
    return $content;
  }

  /**
   * Hero.
   */
  private function hero(BlockContentInterface $b, CacheableMetadata $cache): array {
    $image = $this->images($b, 'field_image', 'wide', $cache)[0] ?? NULL;
    return $this->c('dxp:hero', [
      'eyebrow' => $this->str($b, 'field_eyebrow'),
      'title' => $this->str($b, 'field_heading'),
      'lead' => $this->str($b, 'field_text'),
      'primary' => $this->link($b, 'field_link'),
      'secondary' => $this->link($b, 'field_link_secondary'),
      'stats' => $this->stats($b, $cache),
      'image' => $image['src'] ?? NULL,
      'image_alt' => $image['alt'] ?? '',
      'caption' => NULL,
    ]);
  }

  /**
   * Image banner.
   */
  private function imageBanner(BlockContentInterface $b, CacheableMetadata $cache): array {
    $image = $this->images($b, 'field_image', 'wide', $cache)[0] ?? NULL;
    return $image ? $this->c('dxp:image-banner', ['image' => $image['src'], 'alt' => $image['alt'], 'caption' => $this->str($b, 'field_caption')]) : [];
  }

  /**
   * Card grid (card_item paragraphs).
   */
  private function cardGrid(BlockContentInterface $b, CacheableMetadata $cache): array {
    $cards = [];
    foreach ($this->paragraphs($b, 'field_items', $cache) as $p) {
      $link = $this->link($p, 'field_link');
      $cards[] = $this->c('dxp:direction-card', [
        'url' => $link['url'] ?? NULL,
        'title' => $this->str($p, 'field_title'),
        'text' => $this->str($p, 'field_text'),
        'footnote' => implode(' · ', $this->strs($p, 'field_tags')),
        'image' => $this->images($p, 'field_image', 'large', $cache)[0]['src'] ?? NULL,
      ]);
    }
    return $this->grid($cards, (int) ($this->str($b, 'field_columns') ?: 3));
  }

  /**
   * Category cards from equipment categories or chemistry directions.
   */
  private function categoryCards(BlockContentInterface $b, CacheableMetadata $cache): array {
    $vid = $this->str($b, 'field_vocabulary') === 'chem_direction' ? 'chem_direction' : 'equipment_category';
    $terms = array_filter($b->get('field_terms')->referencedEntities(), fn($t) => $t->bundle() === $vid);
    if (!$terms) {
      $terms = $this->entityTypeManager->getStorage('taxonomy_term')->loadTree($vid, 0, 1, TRUE);
    }
    $cache->addCacheTags(['taxonomy_term_list:' . $vid, 'node_list']);
    [$path, $key, $field] = $vid === 'chem_direction' ? ['/chemistry-catalog', 'direction', 'field_direction'] : ['/equipment-catalog', 'category', 'field_category'];
    $cards = [];
    foreach ($terms as $term) {
      $cache->addCacheableDependency($term);
      $count = (int) $this->entityTypeManager->getStorage('node')->getQuery()->accessCheck(TRUE)
        ->condition('status', 1)->condition($field, $term->id())->count()->execute();
      $cards[] = $this->c('dxp:direction-card', [
        'url' => $path . '?' . $key . '=' . TermSlug::of($term),
        'title' => $term->label(),
        'text' => (string) $term->get('field_short_text')->value,
        'image' => $this->images($term, 'field_image', 'large', $cache)[0]['src'] ?? NULL,
        'count' => $count ? (string) $count : NULL,
      ]);
    }
    return $this->grid($cards, count($cards) >= 4 ? 4 : 3);
  }

  /**
   * The 5-step preparation line, optionally with products per step.
   */
  private function processLine(BlockContentInterface $b, CacheableMetadata $cache): array {
    $steps = [];
    $by_step = [];
    if ($this->bool($b, 'field_show_products')) {
      $cache->addCacheTags(['node_list:chemical', 'taxonomy_term_list:chem_process']);
      $storage = $this->entityTypeManager->getStorage('node');
      $ids = $storage->getQuery()->accessCheck(TRUE)->condition('type', 'chemical')->condition('status', 1)->condition('field_process.entity.field_line_step', 0, '>')->sort('title')->execute();
      foreach ($storage->loadMultiple($ids) as $node) {
        $step = (int) $node->get('field_process')->entity?->get('field_line_step')->value;
        $by_step[$step][] = $node;
      }
    }
    foreach (ProductData::LINE_STEPS as $i => $title) {
      $nodes = $by_step[$i + 1] ?? [];
      $steps[] = [
        'number' => sprintf('%02d', $i + 1),
        'title' => $title,
        'product' => implode(', ', array_map(fn($n) => $n->label(), array_slice($nodes, 0, 3))),
        'url' => $nodes ? $nodes[0]->toUrl()->toString() : NULL,
      ];
    }
    return $this->c('dxp:process-stepper', ['steps' => $steps, 'variant' => 'links']);
  }

  /**
   * Product rail: a product_rails view display or selected products.
   */
  private function productRail(BlockContentInterface $b, CacheableMetadata $cache): array {
    $source = $this->str($b, 'field_source') ?: 'popular_equipment';
    if ($source !== 'selected') {
      return ['#type' => 'view', '#name' => 'product_rails', '#display_id' => $source];
    }
    $cards = [];
    foreach ($b->get('field_nodes')->referencedEntities() as $node) {
      if ($node instanceof NodeInterface && $node->access('view')) {
        $card = $this->products->card($node, $cache);
        $cards[] = $this->c($card['component'], $card['props']);
      }
    }
    return $this->grid($cards, 4);
  }

  /**
   * Metal tiles with automatic counts.
   */
  private function metalTiles(BlockContentInterface $b, CacheableMetadata $cache): array {
    $cache->addCacheTags(['taxonomy_term_list:metal', 'node_list:chemical']);
    $items = [];
    foreach ($this->entityTypeManager->getStorage('taxonomy_term')->loadTree('metal', 0, 1, TRUE) as $term) {
      $count = (int) $this->entityTypeManager->getStorage('node')->getQuery()->accessCheck(TRUE)
        ->condition('type', 'chemical')->condition('status', 1)->condition('field_metals', $term->id())->count()->execute();
      $items[] = ['symbol' => (string) $term->get('field_symbol')->value, 'name' => $term->label(), 'count' => $count, 'url' => '/chemistry-catalog?metal=' . $term->id()];
    }
    return $this->c('dxp:metal-tiles', ['items' => $items]);
  }

  /**
   * Text with images.
   */
  private function textMedia(BlockContentInterface $b, CacheableMetadata $cache): array {
    $features = [];
    foreach ($this->paragraphs($b, 'field_features', $cache) as $p) {
      $features[] = ['lead' => $this->str($p, 'field_feature_lead'), 'text' => $this->str($p, 'field_text')];
    }
    return $this->c('dxp:text-media', [
      'paragraphs' => ProductData::splitParagraphs($this->str($b, 'field_text')),
      'bullets' => $this->strs($b, 'field_bullets'),
      'features' => $features,
      'images' => $this->images($b, 'field_images', 'large', $cache),
      'side' => $this->str($b, 'field_image_side') ?: 'right',
      'button' => $this->link($b, 'field_button'),
    ]);
  }

  /**
   * Stat strip.
   */
  private function statStrip(BlockContentInterface $b, CacheableMetadata $cache): array {
    $items = $this->stats($b, $cache);
    return $items ? $this->c('dxp:spec-strip', ['items' => $items]) : [];
  }

  /**
   * Model comparison filled from equipment nodes.
   */
  private function comparison(BlockContentInterface $b, CacheableMetadata $cache): array {
    $rows = [];
    foreach ($b->get('field_nodes')->referencedEntities() as $node) {
      if (!$node instanceof NodeInterface || !$node->access('view')) {
        continue;
      }
      $cache->addCacheableDependency($node);
      $rows[] = [
        'model' => $node->label(),
        'url' => $node->toUrl()->toString(),
        'intake' => implode(', ', array_map(fn($t) => $t->label(), $node->get('field_powder_intake')->referencedEntities())),
        'when' => (string) $node->get('field_choose_when')->value,
      ];
    }
    if (!$rows) {
      return [];
    }
    $build = ['table' => $this->c('dxp:comparison-table', ['rows' => $rows])];
    if ($tip = $this->str($b, 'field_tip')) {
      $build['tip'] = ['#type' => 'container', '#attributes' => ['class' => ['mt-6', 'max-w-[68ch]']], 'callout' => $this->c('dxp:callout', ['label' => 'Порада технолога', 'text' => $tip])];
    }
    return $build;
  }

  /**
   * Callout.
   */
  private function callout(BlockContentInterface $b, CacheableMetadata $cache): array {
    $text = $this->str($b, 'field_text');
    return $text ? ['#type' => 'container', '#attributes' => ['class' => ['max-w-[68ch]']], 'callout' => $this->c('dxp:callout', ['label' => $this->str($b, 'field_label') ?: 'Порада технолога', 'text' => $text])] : [];
  }

  /**
   * FAQ.
   */
  private function faq(BlockContentInterface $b, CacheableMetadata $cache): array {
    $items = [];
    foreach ($this->paragraphs($b, 'field_items', $cache) as $p) {
      $items[] = ['question' => $this->str($p, 'field_question'), 'answer' => $this->str($p, 'field_answer')];
    }
    return $items ? $this->c('dxp:faq', ['items' => $items]) : [];
  }

  /**
   * Service cards.
   */
  private function serviceCards(BlockContentInterface $b, CacheableMetadata $cache): array {
    $cards = [];
    foreach ($this->paragraphs($b, 'field_items', $cache) as $p) {
      $cards[] = $this->c('dxp:icon-card', ['icon' => $this->str($p, 'field_icon') ?: 'check', 'title' => $this->str($p, 'field_title'), 'text' => $this->str($p, 'field_text')]);
    }
    return $this->grid($cards, 3);
  }

  /**
   * Numbered steps.
   */
  private function steps(BlockContentInterface $b, CacheableMetadata $cache): array {
    $items = [];
    foreach ($this->paragraphs($b, 'field_items', $cache) as $p) {
      $items[] = ['title' => $this->str($p, 'field_title'), 'text' => $this->str($p, 'field_text')];
    }
    return $items ? $this->c('dxp:step-list', ['items' => $items]) : [];
  }

  /**
   * Paint showcase: featured paints and RAL chips.
   */
  private function paintShowcase(BlockContentInterface $b, CacheableMetadata $cache): array {
    $build = [];
    if ($this->bool($b, 'field_show_featured')) {
      $build['featured'] = ['#type' => 'view', '#name' => 'product_rails', '#display_id' => 'paints_featured'];
    }
    if ($this->bool($b, 'field_show_ral')) {
      $build['ral'] = ['#type' => 'container', '#attributes' => ['class' => ['mt-8']], 'view' => ['#type' => 'view', '#name' => 'product_rails', '#display_id' => 'ral_colors']];
    }
    return $build;
  }

  /**
   * CTA band.
   */
  private function ctaBand(BlockContentInterface $b, CacheableMetadata $cache): array {
    $button = $this->link($b, 'field_link') ?? ['title' => 'Залишити заявку', 'url' => '/contacts#request'];
    return $this->c('dxp:cta-band', [
      'title' => $this->str($b, 'field_heading'),
      'text' => $this->str($b, 'field_text'),
      'button_title' => $button['title'],
      'button_url' => $button['url'],
      'phone' => $this->bool($b, 'field_show_phone') ? $this->siteData->contacts($cache)['main_phone'] : NULL,
    ]);
  }

  /**
   * Locations from the global contacts settings.
   */
  private function locations(BlockContentInterface $b, CacheableMetadata $cache): array {
    $cards = array_map(fn($l) => $this->c('dxp:location-card', $l), $this->siteData->contacts($cache)['locations']);
    return $this->grid($cards, 2);
  }

  /**
   * Contacts panel from the global contacts settings.
   */
  private function contacts(BlockContentInterface $b, CacheableMetadata $cache): array {
    $c = $this->siteData->contacts($cache);
    return $this->c('dxp:contacts-panel', [
      'phones' => array_merge([$c['main_phone']], $c['extra_phones']),
      'email' => $c['email'],
      'viber' => $c['viber'],
      'telegram' => $c['telegram'],
    ]);
  }

  /**
   * Lead form placeholder (the form itself comes in Phase 7).
   */
  private function leadForm(BlockContentInterface $b, CacheableMetadata $cache): array {
    $c = $this->siteData->contacts($cache);
    $anchor = $this->str($b, 'field_anchor') ?: 'request';
    return $this->c('dxp:lead-section', [
      'text' => $this->str($b, 'field_text'),
      'phone' => $c['main_phone'],
      'email' => $c['email'],
    ], [
      'form' => \Drupal::formBuilder()->getForm(LeadForm::class, $anchor, $this->str($b, 'field_need') ?: NULL),
    ]);
  }

  /**
   * Component render array.
   */
  private function c(string $id, array $props, array $slots = []): array {
    return ['#type' => 'component', '#component' => $id, '#props' => $props, '#slots' => $slots];
  }

  /**
   * Grid wrapper for card components.
   */
  private function grid(array $items, int $columns): array {
    if (!$items) {
      return [];
    }
    $classes = [2 => ['md:grid-cols-2'], 3 => ['sm:grid-cols-2', 'lg:grid-cols-3'], 4 => ['sm:grid-cols-2', 'lg:grid-cols-4']][$columns] ?? ['sm:grid-cols-2', 'lg:grid-cols-3'];
    return ['#type' => 'container', '#attributes' => ['class' => array_merge(['grid', 'gap-4'], $classes)]] + $items;
  }

  /**
   * Stat items (stat_item paragraphs in field_stats or field_items).
   */
  private function stats(BlockContentInterface $b, CacheableMetadata $cache): array {
    $field = $b->hasField('field_stats') ? 'field_stats' : 'field_items';
    return array_map(fn($p) => ['value' => $this->str($p, 'field_value'), 'label' => $this->str($p, 'field_label')], $this->paragraphs($b, $field, $cache));
  }

  /**
   * Referenced paragraphs.
   */
  private function paragraphs(ContentEntityInterface $e, string $field, CacheableMetadata $cache): array {
    if (!$e->hasField($field)) {
      return [];
    }
    $items = $e->get($field)->referencedEntities();
    array_walk($items, fn($p) => $cache->addCacheableDependency($p));
    return $items;
  }

  /**
   * Images of a media field.
   */
  private function images(ContentEntityInterface $e, string $field, string $style, CacheableMetadata $cache): array {
    if (!$e->hasField($field)) {
      return [];
    }
    $image_style = $this->entityTypeManager->getStorage('image_style')->load($style);
    $images = [];
    foreach ($e->get($field)->referencedEntities() as $media) {
      if (!$media instanceof MediaInterface || !$media->hasField('field_media_image')) {
        continue;
      }
      $cache->addCacheableDependency($media);
      $item = $media->get('field_media_image')->first();
      if ($file = $item?->entity) {
        $images[] = ['src' => $image_style?->buildUrl($file->getFileUri()) ?? $file->createFileUrl(), 'alt' => (string) $item->alt];
      }
    }
    return $images;
  }

  /**
   * Link field as {title, url}.
   */
  private function link(ContentEntityInterface $e, string $field): ?array {
    if (!$e->hasField($field) || $e->get($field)->isEmpty()) {
      return NULL;
    }
    $item = $e->get($field)->first();
    return ['title' => (string) ($item->title ?: 'Детальніше'), 'url' => $item->getUrl()->toString()];
  }

  /**
   * Plain string.
   */
  private function str(ContentEntityInterface $e, string $field): string {
    return $e->hasField($field) ? trim((string) $e->get($field)->value) : '';
  }

  /**
   * Multi-value strings.
   *
   * @return list<string>
   *   Values.
   */
  private function strs(ContentEntityInterface $e, string $field): array {
    return $e->hasField($field) ? array_values(array_filter(array_map('trim', array_column($e->get($field)->getValue(), 'value')))) : [];
  }

  /**
   * Boolean.
   */
  private function bool(ContentEntityInterface $e, string $field): bool {
    return $e->hasField($field) && (bool) $e->get($field)->value;
  }

}
