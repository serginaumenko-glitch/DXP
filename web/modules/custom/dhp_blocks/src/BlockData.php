<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\dhp_catalog\ProductData;
use Drupal\dhp_catalog\TermSlug;
use Drupal\dhp_leads\Form\LeadForm;
use Drupal\dhp_site\SiteData;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\link\LinkItemInterface;
use Drupal\media\MediaInterface;
use Drupal\node\NodeInterface;
use Drupal\views\ViewExecutable;
use Drupal\views\Views;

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
    'catalog' => 'Каталог',
  ];

  /**
   * Views display that makes a view a catalog.
   *
   * The «Каталог» block lists every view with it, and the theme gives it the
   * catalog layout.
   */
  public const CATALOG_DISPLAY = 'catalog';

  /**
   * Catalog settings when the view sets none (third-party settings).
   */
  private const CATALOG_DEFAULTS = [
    'noun' => 'позицій',
    'empty' => ['title' => 'Нічого не знайдено', 'text' => 'Спробуйте інший розділ або скиньте фільтри.'],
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
    private readonly PathMatcherInterface $pathMatcher,
    private readonly RouteMatchInterface $routeMatch,
    private readonly FormBuilderInterface $formBuilder,
    private readonly EntityFieldManagerInterface $entityFieldManager,
  ) {}

  /**
   * Render array for a block.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  public function build(BlockContentInterface $block, string $view_mode = 'full'): array {
    $cache = CacheableMetadata::createFromObject($block);
    $content = match ($block->bundle()) {
      'hero' => $this->hero($block, $cache),
      'image_banner' => $this->imageBanner($block, $cache),
      'card_grid' => $this->cardGrid($block, $cache),
      'category_cards' => $this->categoryCards($block, $cache),
      'process_line' => $this->processLine($block, $cache, $view_mode),
      'metal_tiles' => $this->metalTiles($block, $cache),
      'text_media' => $this->textMedia($block, $cache),
      'stat_strip' => $this->statStrip($block, $cache),
      'comparison' => $this->comparison($block, $cache),
      'callout' => $this->callout($block, $cache),
      'faq' => $this->faq($block, $cache),
      'service_cards' => $this->serviceCards($block, $cache),
      'steps' => $this->steps($block, $cache),
      'paint_showcase' => $this->paintShowcase($block, $cache),
      'catalog' => $this->catalog($block, $cache),
      'cta_band' => $this->ctaBand($block, $cache),
      'locations' => $this->locations($block, $cache),
      'contacts' => $this->contacts($block, $cache),
      'lead_form' => $this->leadForm($block, $cache),
      // Rendered elsewhere (e.g. product_rail: a views block) or no content.
      default => [],
    };
    // Full-bleed blocks bring their own frame.
    if (!in_array($block->bundle(), ['hero', 'image_banner', 'cta_band', 'catalog'], TRUE) && $content) {
      // Some layouts put the heading inside their own column.
      $own = $this->ownHeading($block);
      $content = $this->c('dxp:block-section', [
        'background' => $this->str($block, 'field_background') ?: 'none',
        'id' => $this->str($block, 'field_anchor') ?: NULL,
        'eyebrow' => $own ? NULL : ($this->str($block, 'field_eyebrow') ?: NULL),
        'heading' => $own ? NULL : ($this->str($block, 'field_heading') ?: NULL),
        'intro' => $own || $this->tilesWithProducts($block) ? NULL : ($this->str($block, 'field_intro') ?: NULL),
        'link' => $own ? NULL : $this->link($block, 'field_link'),
        'subsection' => $this->bool($block, 'field_subsection'),
        // A strip of figures needs less air than a titled section.
        'compact' => $block->bundle() === 'stat_strip',
      ], ['content' => $content]);
    }
    $cache->applyTo($content);
    return $content;
  }

  /**
   * Whether the block renders its heading itself, beside its media.
   */
  private function ownHeading(BlockContentInterface $b): bool {
    return match ($b->bundle()) {
      'text_media' => !$b->get('field_images')->isEmpty() || $this->str($b, 'field_caption') !== '',
      'paint_showcase' => $this->bool($b, 'field_show_featured') && $this->bool($b, 'field_show_ral'),
      'faq', 'lead_form', 'locations', 'contacts' => TRUE,
      default => FALSE,
    };
  }

  /**
   * Metal tiles with picked products beside them (intro labels the tiles).
   */
  private function tilesWithProducts(BlockContentInterface $b): bool {
    return $b->bundle() === 'metal_tiles' && !$b->get('field_nodes')->isEmpty();
  }

  /**
   * Heading props for blocks that render their own heading.
   */
  private function heading(BlockContentInterface $b): array {
    return [
      'eyebrow' => $this->str($b, 'field_eyebrow') ?: NULL,
      'heading' => $this->str($b, 'field_heading') ?: NULL,
      'intro' => $this->str($b, 'field_intro') ?: NULL,
      'link' => $this->link($b, 'field_link'),
    ];
  }

  /**
   * Card render arrays for referenced, viewable products.
   */
  private function cards(BlockContentInterface $b, string $field, CacheableMetadata $cache): array {
    $cards = [];
    foreach ($b->get($field)->referencedEntities() as $node) {
      if ($node instanceof NodeInterface && $node->access('view')) {
        $card = $this->products->card($node, $cache);
        $cards[] = $this->c($card['component'], $card['props']);
      }
    }
    return $cards;
  }

  /**
   * Hero.
   */
  private function hero(BlockContentInterface $b, CacheableMetadata $cache): array {
    $image = $this->images($b, 'field_image', 'wide', $cache)[0] ?? NULL;
    $light = in_array($this->str($b, 'field_background'), ['none', 'surface'], TRUE);
    // Breadcrumbs on every page but the front page.
    $crumbs = [];
    $cache->addCacheContexts(['url.path.is_front', 'route']);
    if (!$this->pathMatcher->isFrontPage()) {
      $node = $this->routeMatch->getParameter('node');
      $crumbs = [
        ['title' => 'Головна', 'url' => '/'],
        ['title' => $node instanceof NodeInterface ? $node->label() : $this->str($b, 'field_heading'), 'url' => NULL],
      ];
    }
    return $this->c('dxp:hero', [
      'tone' => $light ? 'light' : 'dark',
      'crumbs' => $crumbs,
      'eyebrow' => $this->str($b, 'field_eyebrow'),
      'title' => $this->str($b, 'field_heading'),
      'lead' => $this->str($b, 'field_text'),
      'primary' => $this->link($b, 'field_link'),
      'secondary' => $this->link($b, 'field_link_secondary'),
      'stats' => $this->stats($b, $cache),
      'image' => $image['src'] ?? NULL,
      'image_alt' => $image['alt'] ?? '',
      'mosaic' => array_slice($this->images($b, 'field_images', 'card', $cache), 0, 3),
      'image_position' => $this->str($b, 'field_image_position') === 'background' ? 'background' : 'side',
      'caption' => $this->str($b, 'field_caption') ? [
        'title' => $this->str($b, 'field_caption'),
        'text' => $this->str($b, 'field_caption_text') ?: NULL,
        'link_title' => $this->link($b, 'field_caption_link')['title'] ?? NULL,
        'url' => $this->link($b, 'field_caption_link')['url'] ?? NULL,
      ] : NULL,
    ]);
  }

  /**
   * Image banner.
   */
  private function imageBanner(BlockContentInterface $b, CacheableMetadata $cache): array {
    $image = $this->images($b, 'field_image', 'wide', $cache)[0] ?? NULL;
    return $image ? $this->c('dxp:image-banner', [
      'image' => $image['src'],
      'alt' => $image['alt'],
      'caption' => $this->str($b, 'field_caption'),
    ]) : [];
  }

  /**
   * Card grid (card_item paragraphs).
   */
  private function cardGrid(BlockContentInterface $b, CacheableMetadata $cache): array {
    $cards = [];
    $items = $this->paragraphs($b, 'field_items', $cache);
    // Cards without any photo: a joined text panel, two per row.
    if ($items && !array_filter($items, fn($p) => !$p->get('field_image')->isEmpty())) {
      foreach ($items as $p) {
        $link = $this->link($p, 'field_link');
        $cards[] = $this->c('dxp:direction-card', [
          'variant' => 'text',
          'url' => $link['url'] ?? NULL,
          'title' => $this->str($p, 'field_title'),
          'text' => $this->str($p, 'field_text'),
        ]);
      }
      return [
        '#type' => 'container',
        '#attributes' => [
          'class' => [
            'grid',
            'gap-px',
            'overflow-hidden',
            'rounded-card',
            'border',
            'border-line',
            'bg-line',
            'md:grid-cols-2',
          ],
        ],
      ] + $cards;
    }
    foreach ($items as $p) {
      $link = $this->link($p, 'field_link');
      $cards[] = $this->c('dxp:direction-card', [
        'url' => $link['url'] ?? NULL,
        'title' => $this->str($p, 'field_title'),
        'text' => $this->str($p, 'field_text'),
        'footnote' => implode(' · ', $this->strs($p, 'field_tags')),
        'image' => $this->images($p, 'field_image', 'card', $cache)[0]['src'] ?? NULL,
        'image_fit' => $this->str($p, 'field_image_fit') ?: 'cover',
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
    [$path, $key, $field] = $vid === 'chem_direction' ? ['/chemistry-catalog', 'direction', 'field_direction'] : [
      '/equipment-catalog',
      'category',
      'field_category',
    ];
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
        'count' => $count ? $count . ' ' . self::plural($count, $vid === 'chem_direction' ? [
          'препарат',
          'препарати',
          'препаратів',
        ] : [
          'позиція',
          'позиції',
          'позицій',
        ]) : NULL,
        'image_fit' => 'cover',
      ]);
    }
    return $this->grid($cards, count($cards) >= 4 ? 4 : 3);
  }

  /**
   * The preparation line: compact (one row of steps) or detailed.
   *
   * Steps: the block's own (field_steps), else those of the library block it
   * points to (field_line), else the built-in ones (ProductData). Placed as
   * a library block, the display mode (compact / detailed) of the placement
   * wins over the block's «Вигляд».
   */
  private function processLine(BlockContentInterface $b, CacheableMetadata $cache, string $view_mode = 'full'): array {
    $steps = $this->lineSteps($b, $cache);
    $mode = in_array($view_mode, ['compact', 'detailed'], TRUE) ? $view_mode : ($this->str($b, 'field_layout_mode') ?: 'compact');
    if ($mode === 'detailed') {
      $metals = $this->entityTypeManager->getStorage('taxonomy_term')->loadTree('metal', 0, 1, TRUE);
      $cache->addCacheTags(['taxonomy_term_list:metal']);
      foreach ($steps as &$step) {
        $step['products'] = array_map(function (NodeInterface $node) use ($metals) {
          $has = $node->hasField('field_metals') ? array_column($node->get('field_metals')->getValue(), 'target_id') : [];
          return [
            'url' => $node->toUrl()->toString(),
            'code' => $node->label(),
            'title' => $this->str($node, 'field_subtitle'),
            'metals' => array_map(fn($m) => [
              'symbol' => (string) $m->get('field_symbol')->value,
              'name' => $m->label(),
              'on' => in_array($m->id(), $has),
            ], $metals),
          ];
        }, $step['products']);
      }
      return $this->c('dxp:process-detail', ['steps' => $steps]);
    }
    $compact = [];
    foreach ($steps as $step) {
      $first = $step['products'][0] ?? NULL;
      $compact[] = [
        'number' => $step['number'],
        'title' => $step['title'],
        'text' => $step['text'],
        'meta' => $step['meta'],
        'product' => implode(', ', array_map(fn($n) => $n->label(), array_slice($step['products'], 0, 3))),
        'url' => $first ? $first->toUrl()->toString() : ($step['card']['url'] ?? $step['url'] ?? NULL),
      ];
    }
    return $this->c('dxp:process-stepper', ['steps' => $compact, 'variant' => 'links']);
  }

  /**
   * Steps of a line.
   *
   * Each: {number, title, text, meta, products (nodes), note, card, url}.
   */
  private function lineSteps(BlockContentInterface $b, CacheableMetadata $cache): array {
    $source = $b;
    if ($b->get('field_steps')->isEmpty() && ($line = $b->get('field_line')->entity) instanceof BlockContentInterface && !$line->get('field_steps')->isEmpty()) {
      $cache->addCacheableDependency($line);
      $source = $line;
    }
    $products = function ($entity) use ($cache): array {
      $nodes = [];
      foreach ($entity->get('field_nodes')->referencedEntities() as $node) {
        if ($node instanceof NodeInterface && $node->isPublished()) {
          $cache->addCacheableDependency($node);
          $nodes[] = $node;
        }
      }
      return $nodes;
    };
    $steps = [];
    foreach ($this->paragraphs($source, 'field_steps', $cache) as $i => $p) {
      $link = $this->link($p, 'field_link');
      $image = $this->images($p, 'field_image', 'thumbnail', $cache)[0] ?? NULL;
      $steps[] = [
        'number' => sprintf('%02d', $i + 1),
        'title' => $this->str($p, 'field_title'),
        'text' => $this->str($p, 'field_text') ?: NULL,
        'meta' => $this->str($p, 'field_value') ?: NULL,
        'products' => $products($p),
        'note' => $this->str($p, 'field_answer') ?: NULL,
        'card' => $link ? [
          'title' => $link['title'],
          'text' => $this->str($p, 'field_note') ?: NULL,
          'url' => $link['url'],
          'image' => $image['src'] ?? NULL,
        ] : NULL,
      ];
    }
    if ($steps) {
      return $steps;
    }

    // Built-in line. Products: picked in the block (by their process step),
    // else every product of the step when «show products» is on.
    $by_step = [];
    foreach ($products($b) as $node) {
      if ($step = $this->lineStep($node)) {
        $by_step[$step][] = $node;
      }
    }
    if (!$by_step && $this->bool($b, 'field_show_products')) {
      $cache->addCacheTags(['node_list:chemical', 'taxonomy_term_list:chem_process']);
      $storage = $this->entityTypeManager->getStorage('node');
      $ids = $storage->getQuery()->accessCheck(TRUE)->condition('type', 'chemical')->condition('status', 1)->condition('field_process.entity.field_line_step', 0, '>')->sort('title')->execute();
      foreach ($storage->loadMultiple($ids) as $node) {
        $by_step[$this->lineStep($node)][] = $node;
      }
    }
    $image = $this->images($b, 'field_image', 'thumbnail', $cache)[0] ?? NULL;
    foreach (ProductData::LINE_STEPS as $i => $title) {
      $note = ProductData::LINE_STEP_NOTES[$i];
      $steps[] = [
        'number' => sprintf('%02d', $i + 1),
        'title' => $title,
        'text' => $note['text'],
        'meta' => $note['meta'],
        'products' => $by_step[$i + 1] ?? [],
        'note' => $note['note'] ?? NULL,
        'card' => isset($note['card']) ? $note['card'] + ['image' => $image['src'] ?? NULL] : NULL,
        'url' => $note['url'],
      ];
    }
    return $steps;
  }

  /**
   * Ukrainian plural: 1 препарат, 3 препарати, 8 препаратів.
   */
  public static function plural(int $n, array $forms): string {
    $tens = $n % 100;
    $ones = $n % 10;
    return $forms[$ones === 1 && $tens !== 11 ? 0 : ($ones >= 2 && $ones <= 4 && ($tens < 12 || $tens > 14) ? 1 : 2)];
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
      $items[] = [
        'symbol' => (string) $term->get('field_symbol')->value,
        'name' => $term->label(),
        'text' => $term->hasField('field_short_text') ? ((string) $term->get('field_short_text')->value ?: NULL) : NULL,
        'count' => $count . ' ' . self::plural($count, ['препарат', 'препарати', 'препаратів']),
        'url' => '/chemistry-catalog?metal=' . TermSlug::of($term),
      ];
    }
    $products = $this->cards($b, 'field_nodes', $cache);
    return $this->c('dxp:metal-tiles', [
      'items' => $items,
      'label' => $products ? ($this->str($b, 'field_intro') ?: NULL) : NULL,
    ], $products ? ['products' => $products] : []);
  }

  /**
   * Text with images.
   */
  private function textMedia(BlockContentInterface $b, CacheableMetadata $cache): array {
    $features = [];
    foreach ($this->paragraphs($b, 'field_features', $cache) as $p) {
      $features[] = ['lead' => $this->str($p, 'field_feature_lead'), 'text' => $this->str($p, 'field_text')];
    }
    return $this->c('dxp:text-media', ($this->ownHeading($b) ? $this->heading($b) : []) + [
      'tone' => $this->str($b, 'field_background') === 'dark' ? 'dark' : 'light',
      'paragraphs' => ProductData::splitParagraphs($this->str($b, 'field_text')),
      'bullets' => $this->strs($b, 'field_bullets'),
      'features' => $features,
      'images' => $this->images($b, 'field_images', 'large', $cache),
      'side' => $this->str($b, 'field_image_side') ?: 'right',
      'button' => $this->link($b, 'field_button'),
      'card' => $this->card($b),
    ]);
  }

  /**
   * Card from the field_caption* fields.
   *
   * Keys: eyebrow, title, text, link_title, url.
   */
  private function card(BlockContentInterface $b): ?array {
    if (!$this->str($b, 'field_caption')) {
      return NULL;
    }
    $link = $this->link($b, 'field_caption_link');
    return [
      'eyebrow' => $this->str($b, 'field_label') ?: NULL,
      'title' => $this->str($b, 'field_caption'),
      'text' => $this->str($b, 'field_caption_text') ?: NULL,
      'link_title' => $link['title'] ?? NULL,
      'url' => $link['url'] ?? NULL,
    ];
  }

  /**
   * Stat strip.
   */
  private function statStrip(BlockContentInterface $b, CacheableMetadata $cache): array {
    $items = $this->stats($b, $cache);
    return $items ? $this->c('dxp:stat-strip', ['items' => $items]) : [];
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
      $build['tip'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['mt-6', 'max-w-[68ch]']],
        'callout' => $this->c('dxp:callout', ['label' => 'Порада технолога', 'text' => $tip]),
      ];
    }
    return $build;
  }

  /**
   * Callout.
   */
  private function callout(BlockContentInterface $b, CacheableMetadata $cache): array {
    $text = $this->str($b, 'field_text');
    return $text ? [
      '#type' => 'container',
      '#attributes' => ['class' => ['max-w-[68ch]']],
      'callout' => $this->c('dxp:callout', [
        'label' => $this->str($b, 'field_label') ?: 'Порада технолога',
        'text' => $text,
      ]),
    ] : [];
  }

  /**
   * FAQ.
   */
  private function faq(BlockContentInterface $b, CacheableMetadata $cache): array {
    $items = [];
    foreach ($this->paragraphs($b, 'field_items', $cache) as $p) {
      $items[] = ['question' => $this->str($p, 'field_question'), 'answer' => $this->str($p, 'field_answer')];
    }
    return $items ? $this->c('dxp:faq', $this->heading($b) + ['items' => $items]) : [];
  }

  /**
   * Service cards.
   */
  private function serviceCards(BlockContentInterface $b, CacheableMetadata $cache): array {
    $cards = [];
    foreach ($this->paragraphs($b, 'field_items', $cache) as $p) {
      $cards[] = $this->c('dxp:icon-card', [
        'icon' => $this->str($p, 'field_icon') ?: 'check',
        'title' => $this->str($p, 'field_title'),
        'text' => $this->str($p, 'field_text'),
      ]);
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
    if ($this->ownHeading($b)) {
      // Heading, RAL chips and link beside the featured paint.
      $cache->addCacheTags(['node_list:powder_paint']);
      $storage = $this->entityTypeManager->getStorage('node');
      $ids = $storage->getQuery()->accessCheck(TRUE)->condition('type', 'powder_paint')->condition('status', 1)->sort('nid')->execute();
      $chips = $featured = [];
      foreach ($storage->loadMultiple($ids) as $node) {
        $cache->addCacheableDependency($node);
        if ($node->get('field_featured')->value) {
          $featured[] = $node;
          continue;
        }
        $chips[] = [
          'code' => 'RAL ' . $this->str($node, 'field_ral_code'),
          'hex' => $this->str($node, 'field_hex') ?: '#cccccc',
        ];
      }
      // The picked paint, else the first paint with a price.
      $picked = array_values(array_filter($b->get('field_nodes')->referencedEntities(), fn($n) => $n instanceof NodeInterface && $n->bundle() === 'powder_paint' && $n->access('view')));
      $paint = $picked[0] ?? $featured[0] ?? NULL;
      if ($paint) {
        $props = $this->products->paintCard($paint, $cache);
        $chips = array_values(array_filter($chips, fn($chip) => $chip['code'] !== 'RAL ' . $this->str($paint, 'field_ral_code')));
      }
      $slots = $paint ? ['featured' => $this->c('dxp:paint-card', ['variant' => 'teaser'] + $props)] : [];
      return $this->c('dxp:paint-showcase', $this->heading($b) + ['chips' => $chips], $slots);
    }
    $cache->addCacheTags(['node_list:powder_paint']);
    $storage = $this->entityTypeManager->getStorage('node');
    // Picked paints in their order; none picked: every published paint.
    $picked = array_column($b->get('field_nodes')->getValue(), 'target_id');
    $ids = $picked ?: $storage->getQuery()->accessCheck(TRUE)->condition('type', 'powder_paint')->condition('status', 1)->sort('nid')->execute();
    $featured = $colours = [];
    foreach ($storage->loadMultiple($ids) as $node) {
      if (!$node->isPublished()) {
        continue;
      }
      if ($node->get('field_featured')->value) {
        $featured[] = $this->c('dxp:paint-card', $this->products->paintCard($node, $cache));
      }
      else {
        $card = $this->products->card($node, $cache);
        $colours[] = $this->c($card['component'], $card['props']);
      }
    }
    $build = [];
    if ($this->bool($b, 'field_show_featured')) {
      // Priced paints, then the «other colour» card.
      if ($card = $this->card($b)) {
        $featured[] = $this->c('dxp:request-card', $card);
      }
      $build['featured'] = $this->grid($featured, 2);
    }
    if ($this->bool($b, 'field_show_ral') && $colours) {
      $build['ral'] = ['#type' => 'html_tag', '#tag' => 'ul', '#attributes' => ['class' => ['dxp-grid', 'dxp-grid--8']]];
      foreach ($colours as $i => $chip) {
        $build['ral'][$i] = ['#type' => 'html_tag', '#tag' => 'li', 'chip' => $chip];
      }
    }
    return $build;
  }

  /**
   * Catalog: the view's block display with filters.
   *
   * Framed by the page header (breadcrumb, H1, count) and the editor's
   * sidebar box. The views templates (dxp theme) read the texts from
   * $view->element['#dxp_catalog'].
   */
  private function catalog(BlockContentInterface $b, CacheableMetadata $cache): array {
    $id = $this->str($b, 'field_catalog');
    if (!$id || !($view = Views::getView($id)) || !$view->setDisplay(self::CATALOG_DISPLAY) || $view->current_display !== self::CATALOG_DISPLAY || !$view->access(self::CATALOG_DISPLAY)) {
      return [];
    }
    // The block ID travels as an (unused) argument: Views sends it back with
    // AJAX requests, and catalogSettings() rebuilds the settings from it.
    $this->catalogSettings($view, $b);
    return $view->executeDisplay(self::CATALOG_DISPLAY, [(string) $b->id()]) ?? [];
  }

  /**
   * Attaches the catalog block's settings to its view (#dxp_catalog).
   *
   * The theme reads them for the page band, sidebar and filter styles. Page
   * requests pass the block; AJAX requests (/views/ajax) pass only the view,
   * whose first argument is the block ID.
   *
   * Works for any view with a «catalog» display. Filters come from its
   * exposed filters: label (eyebrow), description (hint); the first is a
   * stack of buttons, the others pills; terms with a symbol show it. Texts
   * can be set in the view's third-party settings (dhp_blocks.catalog):
   * noun, empty {title, text, link_title, link_url}, filters.IDENTIFIER
   * {all, style}.
   */
  public function catalogSettings(ViewExecutable $view, ?BlockContentInterface $b = NULL): void {
    $id = $view->id();
    if ($view->current_display !== self::CATALOG_DISPLAY || isset($view->element['#dxp_catalog'])) {
      return;
    }
    if (!$b) {
      $bid = $view->args[0] ?? NULL;
      $b = is_string($bid) && ctype_digit($bid) ? $this->entityTypeManager->getStorage('block_content')->load($bid) : NULL;
      // Only a catalog block for this very view.
      if (!$b instanceof BlockContentInterface || $b->bundle() !== 'catalog' || $this->str($b, 'field_catalog') !== $id) {
        return;
      }
    }
    $parent = $this->link($b, 'field_link');
    $box = $this->link($b, 'field_caption_link');
    $own = $view->storage->getThirdPartySetting('dhp_blocks', 'catalog', []);
    $view->element['#dxp_catalog'] = [
      'noun' => $own['noun'] ?? self::CATALOG_DEFAULTS['noun'],
      'empty' => ($own['empty'] ?? []) + self::CATALOG_DEFAULTS['empty'],
      'filters' => $this->catalogFilters($view, $own['filters'] ?? []),
      'title' => $this->str($b, 'field_heading') ?: (string) $view->getTitle(),
      'lead' => $this->str($b, 'field_text') ?: NULL,
      'crumbs' => array_values(array_filter([
        ['title' => 'Головна', 'url' => '/'],
        $parent,
        ['title' => 'Каталог', 'url' => NULL],
      ])),
      'box' => $this->str($b, 'field_caption') ? [
        'title' => $this->str($b, 'field_caption'),
        'text' => $this->str($b, 'field_caption_text') ?: NULL,
        'link_title' => $box['title'] ?? NULL,
        'url' => $box['url'] ?? NULL,
      ] : NULL,
    ];
  }

  /**
   * Exposed filters of a catalog view.
   *
   * Keyed by identifier: {style, all, hint, symbols}.
   */
  private function catalogFilters(ViewExecutable $view, array $own): array {
    $fields = $this->entityFieldManager;
    $filters = [];
    foreach ($view->display_handler->getOption('filters') ?? [] as $filter) {
      $key = !empty($filter['exposed']) ? ($filter['expose']['identifier'] ?? '') : '';
      if ($key === '') {
        continue;
      }
      $style = $own[$key]['style'] ?? ($filters ? 'pills' : 'stack');
      $vid = $filter['vid'] ?? NULL;
      $filters[$key] = [
        'style' => $style,
        'all' => $own[$key]['all'] ?? ($style === 'stack' ? 'Усі' : 'Будь-який'),
        'hint' => ($filter['expose']['description'] ?? '') ?: NULL,
        'symbols' => $vid && isset($fields->getFieldDefinitions('taxonomy_term', $vid)['field_symbol']),
      ];
    }
    return $filters;
  }

  /**
   * Allowed values of field_catalog: views with a «catalog» display.
   */
  public static function catalogOptions(): array {
    $options = [];
    foreach (\Drupal::entityTypeManager()->getStorage('view')->loadMultiple() as $view) {
      if ($view->status() && isset($view->get('display')[self::CATALOG_DISPLAY])) {
        $options[$view->id()] = $view->label();
      }
    }
    asort($options);
    return $options;
  }

  /**
   * CTA band.
   */
  private function ctaBand(BlockContentInterface $b, CacheableMetadata $cache): array {
    $button = $this->link($b, 'field_link') ?? ['title' => 'Залишити заявку', 'url' => '/contacts#request'];
    // Framed like the other blocks, also in a full-width section.
    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['wrap', 'w-full', 'py-12', 'lg:py-16']],
      'band' => $this->c('dxp:cta-band', [
        'title' => $this->str($b, 'field_heading'),
        'text' => $this->str($b, 'field_text'),
        'button_title' => $button['title'],
        'button_url' => $button['url'],
        'phone' => $this->bool($b, 'field_show_phone') ? $this->siteData->contacts($cache)['main_phone'] : NULL,
      ]),
    ];
  }

  /**
   * Locations from the global contacts settings.
   */
  private function locations(BlockContentInterface $b, CacheableMetadata $cache): array {
    $cards = array_map(fn($l) => $this->c('dxp:location-card', $l), $this->siteData->contacts($cache)['locations']);
    if (!$cards) {
      return [];
    }
    // Heading on the left, cards on the right.
    return $this->c('dxp:split-section', [
      'eyebrow' => $this->str($b, 'field_eyebrow') ?: NULL,
      'heading' => $this->str($b, 'field_heading') ?: NULL,
    ], [
      'content' => ['#type' => 'container', '#attributes' => ['class' => ['grid', 'gap-4', 'sm:grid-cols-2']]] + $cards,
    ]);
  }

  /**
   * Contacts panel from the global contacts settings.
   */
  private function contacts(BlockContentInterface $b, CacheableMetadata $cache): array {
    $c = $this->siteData->contacts($cache);
    $heading = $this->str($b, 'field_heading');
    return $this->c('dxp:contacts-panel', [
      'main_phone' => $c['main_phone'],
      'phones' => $c['extra_phones'],
      'email' => $c['email'],
      'viber' => $c['viber'],
      'telegram' => $c['telegram'],
      'locations' => $c['locations'],
      // With a heading, the request form stands beside the contacts.
      'form_id' => $heading !== '' ? ($this->str($b, 'field_anchor') ?: 'request') : NULL,
      'eyebrow' => $this->str($b, 'field_eyebrow') ?: NULL,
      'heading' => $heading ?: NULL,
      'text' => $this->str($b, 'field_text') ?: NULL,
    ], $heading !== '' ? [
      'form' => $this->formBuilder->getForm(LeadForm::class, $this->str($b, 'field_anchor') ?: 'request', NULL),
    ] : []);
  }

  /**
   * Lead form placeholder (the form itself comes in Phase 7).
   */
  private function leadForm(BlockContentInterface $b, CacheableMetadata $cache): array {
    $c = $this->siteData->contacts($cache);
    $anchor = $this->str($b, 'field_anchor') ?: 'request';
    return $this->c('dxp:lead-section', [
      'eyebrow' => $this->str($b, 'field_eyebrow') ?: NULL,
      'heading' => $this->str($b, 'field_heading') ?: NULL,
      'text' => $this->str($b, 'field_text'),
      'phone' => $c['main_phone'],
      'email' => $c['email'],
    ], [
      'form' => $this->formBuilder->getForm(LeadForm::class, $anchor, $this->str($b, 'field_need') ?: NULL),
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
    $classes = [
      2 => ['md:grid-cols-2'],
      3 => ['sm:grid-cols-2', 'lg:grid-cols-3'],
      4 => ['sm:grid-cols-2', 'lg:grid-cols-4'],
    ][$columns] ?? [
      'sm:grid-cols-2',
      'lg:grid-cols-3',
    ];
    return ['#type' => 'container', '#attributes' => ['class' => array_merge(['grid', 'gap-4'], $classes)]] + $items;
  }

  /**
   * Stat items (stat_item paragraphs in field_stats or field_items).
   */
  private function stats(BlockContentInterface $b, CacheableMetadata $cache): array {
    $field = $b->hasField('field_stats') ? 'field_stats' : 'field_items';
    return array_map(fn($p) => [
      'value' => $this->str($p, 'field_value'),
      'label' => $this->str($p, 'field_label'),
      'note' => $this->str($p, 'field_note') ?: NULL,
    ], $this->paragraphs($b, $field, $cache));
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
      $file = $item instanceof ImageItem ? $item->entity : NULL;
      if ($file instanceof FileInterface) {
        $images[] = [
          'src' => $image_style?->buildUrl($file->getFileUri()) ?? $file->createFileUrl(),
          'alt' => (string) $item->alt,
        ];
      }
    }
    return $images;
  }

  /**
   * Line step of a chemical (its process term's field_line_step), or 0.
   */
  private function lineStep(FieldableEntityInterface $node): int {
    $process = $node->get('field_process')->entity;
    return $process instanceof FieldableEntityInterface ? (int) $process->get('field_line_step')->value : 0;
  }

  /**
   * Link field as {title, url}.
   */
  private function link(ContentEntityInterface $e, string $field): ?array {
    if (!$e->hasField($field) || $e->get($field)->isEmpty()) {
      return NULL;
    }
    $item = $e->get($field)->first();
    if (!$item instanceof LinkItemInterface) {
      return NULL;
    }
    return ['title' => (string) ($item->get('title')->getValue() ?: 'Детальніше'), 'url' => $item->getUrl()->toString()];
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
