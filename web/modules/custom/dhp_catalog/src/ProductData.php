<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Url;
use Drupal\dhp_site\SiteData;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\media\MediaInterface;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Turns product nodes into props for the dxp components.
 *
 * Every method adds its cache dependencies to the given CacheableMetadata.
 */
final class ProductData {

  /**
   * The 5-step steel preparation line (titles; products come from terms).
   */
  public const LINE_STEPS = ['Знежирення', 'Промивка', 'Фосфатування', 'Пасивація', 'Фарбування'];

  /**
   * Per step of the line: what does it, its key parameter and fallback link.
   *
   * The link is used when no product is picked for the step.
   */
  public const LINE_STEP_NOTES = [
    ['text' => 'Нейтральний знежирювач, STANDART', 'meta' => '45–55°C', 'url' => NULL],
    [
      'text' => 'Контроль pH портативним pH-метром',
      'meta' => 'вода',
      'url' => '/chemistry#process',
      'note' => 'Між хімічними ваннами — промивка водою. Контролюйте pH та якість води портативними приладами з нашого каталогу: pH-метр AZ-86021, тестер AZ86031.',
    ],
    ['text' => 'FLUTEC 2100 або FLUTEC 659', 'meta' => '0,4–1,0 г/м²', 'url' => NULL],
    ['text' => 'Безпромивна або FLUTEC-NANO', 'meta' => 'No-Rinse', 'url' => NULL],
    [
      'text' => 'OptiFlex Pro та порошкові фарби',
      'meta' => '180–200°C',
      'url' => '/gema-equipment',
      'card' => [
        'title' => 'Обладнання Gema та порошкові фарби',
        'text' => 'Полімеризація 180–200°C, 10–15 хв',
        'url' => '/gema-equipment',
      ],
    ],
  ];

  /**
   * Product types and their section hub.
   */
  public const HUBS = [
    'equipment' => ['Обладнання Gema', '/gema-equipment'],
    'spare_part' => ['Запчастини', CatalogUrl::SPARE_PARTS],
    'chemical' => ['Хімія', '/chemistry'],
    'powder_paint' => ['Порошкові фарби', '/powder-paints'],
  ];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly SiteData $siteData,
  ) {}

  /**
   * Props for the card component of a product (view mode "card").
   *
   * @return array{component: string, props: array<string, mixed>}
   *   Component id and props.
   */
  public function card(NodeInterface $node, CacheableMetadata $cache): array {
    $cache->addCacheableDependency($node);
    $url = $node->toUrl()->toString();
    return match ($node->bundle()) {
      'equipment' => [
        'component' => 'dxp:product-card',
        'props' => [
          'url' => $url,
          'title' => $node->label(),
          'subtitle' => $this->str($node, 'field_subtitle'),
          'image' => $this->images($node, 'field_gallery', 'large', $cache)[0]['src'] ?? NULL,
          'origin' => 'Gema · CH',
          'badge' => $this->listLabel($node, 'field_badge'),
          'specs' => array_slice($this->specRows($node, 'field_key_specs'), 0, 3),
          'request_url' => $this->requestUrl($node),
        ],
      ],
      'spare_part' => [
        'component' => 'dxp:part-card',
        'props' => [
          'url' => $url,
          'title' => $node->label(),
          'article' => $this->str($node, 'field_article'),
          'type' => $this->termLabel($node, 'field_part_type', $cache),
          'compatibility' => $this->str($node, 'field_compatibility_text'),
          'image' => $this->images($node, 'field_image', 'medium', $cache)[0]['src'] ?? NULL,
          'request_url' => $this->requestUrl($node),
        ],
      ],
      'chemical' => [
        'component' => 'dxp:chemical-card',
        'props' => [
          'url' => $url,
          'code' => $node->label(),
          'process' => $this->termLabel($node, 'field_process', $cache),
          'title' => $this->str($node, 'field_subtitle') ?: $node->label(),
          'text' => $this->firstParagraph($node),
          'metals' => $this->metals($node, $cache),
          'methods' => implode(' · ', $this->termLabels($node, 'field_application', $cache)),
        ],
      ],
      'powder_paint' => $node->get('field_featured')->value ? [
        'component' => 'dxp:paint-card',
        'props' => $this->paintCard($node, $cache),
      ] : [
        'component' => 'dxp:ral-chip',
        'props' => [
          'code' => 'RAL ' . $this->str($node, 'field_ral_code'),
          'name' => $node->label(),
          'hex' => $this->str($node, 'field_hex') ?: NULL,
        ],
      ],
      default => [
        'component' => 'dxp:ral-chip',
        'props' => [
          'code' => 'RAL ' . $this->str($node, 'field_ral_code'),
          'name' => $node->label(),
          'hex' => $this->str($node, 'field_hex') ?: NULL,
        ],
      ],
    };
  }

  /**
   * Props for dxp:paint-card (any paint, with or without a price).
   *
   * @return array<string, mixed>
   *   Props.
   */
  public function paintCard(NodeInterface $node, CacheableMetadata $cache): array {
    $cache->addCacheableDependency($node);
    return [
      'title' => $node->label(),
      'ral' => 'RAL ' . $this->str($node, 'field_ral_code'),
      'finish' => $this->listLabel($node, 'field_finish'),
      'hex' => $this->str($node, 'field_hex') ?: NULL,
      'image' => $this->images($node, 'field_image', 'card', $cache)[0]['src'] ?? NULL,
      'image_alt' => $node->label(),
      'summary' => $this->str($node, 'field_subtitle') ?: NULL,
      'bullets' => array_map(fn($v) => ['text' => $v['value']], $node->get('field_bullets')->getValue()),
      'price' => $node->get('field_price_per_kg')->value ? rtrim(rtrim((string) $node->get('field_price_per_kg')->value, '0'), '.') : NULL,
      'unit' => 'грн/кг',
      'order_url' => $this->requestUrl($node),
    ];
  }

  /**
   * Props for the product-hero component (breadcrumb, media, buy box).
   *
   * @return array<string, mixed>
   *   Props.
   */
  public function hero(NodeInterface $node, CacheableMetadata $cache): array {
    $cache->addCacheableDependency($node);
    [$hub_title, $hub_url] = self::HUBS[$node->bundle()] ?? ['', ''];
    $contacts = $this->siteData->contacts($cache);
    $props = [
      'breadcrumb' => [
        ['title' => 'Головна', 'url' => Url::fromRoute('<front>')->toString()],
        ['title' => $hub_title, 'url' => $hub_url],
      ],
      'title' => $node->label(),
      'subtitle' => $this->str($node, 'field_subtitle'),
      'summary' => $this->str($node, 'field_summary'),
      'eyebrow' => '',
      'images' => [],
      'origin' => '',
      'specs' => [],
      'tags' => [],
      'article' => '',
      'cta_title' => 'Запит ціни',
      'cta_url' => '#quote',
      'phone' => $contacts['main_phone'],
      'note' => '',
    ];
    switch ($node->bundle()) {
      case 'equipment':
        $category = $this->term($node, 'field_category', $cache);
        $props['eyebrow'] = $category?->label() ?? '';
        if ($category) {
          $props['breadcrumb'][] = [
            'title' => $category->label(),
            'url' => CatalogUrl::equipment(['category' => TermSlug::of($category)]),
          ];
        }
        $props['images'] = $this->images($node, 'field_gallery', 'wide', $cache, 'medium');
        $props['origin'] = 'Gema · Швейцарія';
        $props['specs'] = array_slice($this->specRows($node, 'field_key_specs'), 0, 3);
        $props['note'] = $this->str($node, 'field_price_note') ?: 'Ціна залежить від комплектації. Надішлемо пропозицію після уточнення задачі.';
        $props['services'] = [
          ['title' => 'Підбір режимів під ваші деталі й порошки', 'url' => NULL],
          ['title' => 'Запчастини Gema за артикулом', 'url' => CatalogUrl::SPARE_PARTS],
          ['title' => 'Сервіс і ремонт обладнання Gema', 'url' => '/service'],
        ];
        break;

      case 'chemical':
        $direction = $this->term($node, 'field_direction', $cache);
        $props['eyebrow'] = $this->termLabel($node, 'field_process', $cache) ?: ($direction?->label() ?? '');
        if ($direction) {
          $props['breadcrumb'][] = [
            'title' => $direction->label(),
            'url' => CatalogUrl::chemistry(['direction' => TermSlug::of($direction)]),
          ];
        }
        $props['images'] = $this->images($node, 'field_image', 'wide', $cache);
        $props['specs'] = array_values(array_filter([
          ['label' => 'Метали', 'value' => implode(' · ', array_column($this->metals($node, $cache), 'symbol'))],
          ['label' => 'Нанесення', 'value' => implode(' · ', $this->termLabels($node, 'field_application', $cache))],
        ], fn($r) => $r['value'] !== ''));
        $props['cta_title'] = 'Ціна та технічні дані';
        $props['note'] = '';
        // Text first, photo on the right; the code name is the headline.
        $props['variant'] = 'chemical';
        $props['direction'] = $direction?->label() ?? '';
        $props['metals'] = $this->metals($node, $cache);
        $props['application'] = implode(' · ', $this->termLabels($node, 'field_application', $cache));
        break;

      case 'powder_paint':
        // Paint page: text first, photo on the right, RAL code as the headline.
        $paint = $this->paintCard($node, $cache);
        $props['variant'] = 'paint';
        $props['eyebrow'] = 'Порошкова фарба';
        $props['direction'] = $paint['finish'];
        $props['code'] = $paint['ral'];
        $props['hex'] = $paint['hex'];
        $props['summary'] = $paint['summary'] ?? '';
        $props['bullets'] = array_column($paint['bullets'], 'text');
        $props['price'] = $paint['price'] ? $paint['price'] . ' ' . $paint['unit'] : '';
        $props['images'] = $this->images($node, 'field_image', 'wide', $cache);
        $props['cta_title'] = 'Замовити фарбу';
        $props['note'] = 'Виробник: Дніпрохімпром, Україна. Ціна за 1 кг; для великих партій підготуємо окрему пропозицію.';
        break;

      case 'spare_part':
        $props['eyebrow'] = $this->termLabel($node, 'field_part_type', $cache);
        $props['article'] = $this->str($node, 'field_article');
        $props['images'] = $this->images($node, 'field_image', 'wide', $cache);
        $props['origin'] = 'Gema';
        $props['cta_title'] = 'Перевірити наявність і ціну';
        $props['cta_url'] = $this->requestUrl($node);
        $props['note'] = 'Не впевнені, яка деталь потрібна? Надішліть фото або артикул старої — підберемо відповідну.';
        // Compact layout: one square photo, the spec table beside it.
        $props['variant'] = 'part';
        $props['spec_rows'] = $this->specs($node, $cache);
        $props['breadcrumb'] = [
          ['title' => 'Головна', 'url' => Url::fromRoute('<front>')->toString()],
          ['title' => 'Обладнання Gema', 'url' => '/gema-equipment'],
          ['title' => 'Запчастини', 'url' => CatalogUrl::SPARE_PARTS],
        ];
        break;
    }
    return $props;
  }

  /**
   * Props for the product-body component (description).
   *
   * @return array<string, mixed>|null
   *   Props, or NULL when the product has no description content.
   */
  public function body(NodeInterface $node, CacheableMetadata $cache): ?array {
    $cache->addCacheableDependency($node);
    $lists = [];
    foreach (['field_applications' => 'Сфери застосування', 'field_recommendations' => 'Рекомендації щодо використання'] as $field => $heading) {
      if ($node->hasField($field) && !$node->get($field)->isEmpty()) {
        // "Lead. Text": a short first sentence is shown bold (prototype).
        $items = array_map(function (string $item): array {
          $parts = explode('. ', $item, 2);
          return count($parts) === 2 && mb_strlen($parts[0]) <= 40 ? ['lead' => $parts[0] . '.', 'text' => $parts[1]] : [
            'lead' => '',
            'text' => $item,
          ];
        }, array_column($node->get($field)->getValue(), 'value'));
        $lists[] = ['heading' => $heading, 'items' => $items];
      }
    }
    foreach ($this->paragraphs($node, 'field_extra_sections', $cache) as $p) {
      $lists[] = [
        'heading' => (string) $p->get('field_heading')->value,
        'items' => array_column($p->get('field_bullets')->getValue(), 'value'),
      ];
    }
    $benefits = [];
    foreach ($this->paragraphs($node, 'field_benefits', $cache) as $p) {
      $benefits[] = [
        'lead' => (string) $p->get('field_feature_lead')->value,
        'text' => (string) $p->get('field_text')->value,
      ];
    }
    $props = [
      'paragraphs' => $this->splitParagraphs($this->str($node, 'field_lead')),
      'benefits' => $benefits,
      'lists' => $lists,
      'tip' => $this->str($node, 'field_tip'),
      'tip_accent' => $node->bundle() === 'chemical',
      'tip_label' => match ($node->bundle()) {
        'chemical' => 'Технологічна порада',
        'equipment' => 'Порада для професіоналів',
        default => 'Порада технолога',
      },
    ];
    return ($props['paragraphs'] || $benefits || $lists || $props['tip']) ? $props : NULL;
  }

  /**
   * Spec table rows for the product.
   *
   * @return list<array{label: string, value: string}>
   *   Rows.
   */
  public function specs(NodeInterface $node, CacheableMetadata $cache, bool $params_only = FALSE): array {
    $cache->addCacheableDependency($node);
    if ($node->bundle() === 'chemical') {
      // Parameters, then the manufacturer (once, even when a row names it).
      $rows = $this->specRows($node, 'field_params');
      if ($params_only) {
        $rows = array_values(array_filter($rows, fn($r) => $r['label'] !== 'Виробник'));
        $rows[] = ['label' => 'Виробник', 'value' => 'Дніпрохімпром, Україна'];
        return $rows;
      }
    }
    return match ($node->bundle()) {
      'equipment' => $this->specRows($node, 'field_specs'),
      'chemical' => array_merge(array_values(array_filter([
        ['label' => 'Процес', 'value' => $this->termLabel($node, 'field_process', $cache)],
        ['label' => 'Метали', 'value' => implode(', ', $this->termLabels($node, 'field_metals', $cache))],
        ['label' => 'Нанесення', 'value' => implode(' · ', $this->termLabels($node, 'field_application', $cache))],
      ], fn($r) => $r['value'] !== '')), $this->specRows($node, 'field_params'), [
        ['label' => 'Виробник', 'value' => 'Дніпрохімпром, Україна'],
      ]),
      'spare_part' => array_values(array_filter([
        ['label' => 'Виробник', 'value' => 'Gema Switzerland GmbH'],
        ['label' => 'Артикул', 'value' => $this->str($node, 'field_article')],
        ['label' => 'Тип', 'value' => $this->termLabel($node, 'field_part_type', $cache)],
        ['label' => 'Сумісність', 'value' => $this->str($node, 'field_compatibility_text')],
      ], fn($r) => $r['value'] !== '')),
      default => [],
    };
  }

  /**
   * Process line position for a chemical: steps and active step (1-5).
   *
   * @return array<string, mixed>|null
   *   Props for dxp:process-stepper, or NULL when outside the line.
   */
  public function linePosition(NodeInterface $node, CacheableMetadata $cache): ?array {
    $process = $this->term($node, 'field_process', $cache);
    $step = $process && $process->hasField('field_line_step') ? (int) $process->get('field_line_step')->value : 0;
    if ($step < 1) {
      return NULL;
    }
    $steps = array_map(fn($t) => ['title' => $t], self::LINE_STEPS);
    $steps[$step - 1]['product'] = $node->label();
    return ['steps' => $steps, 'variant' => 'position', 'active' => $step, 'label' => 'Місце в лінії підготовки'];
  }

  /**
   * Cards for a reference field.
   *
   * @return list<array{component: string, props: array<string, mixed>}>
   *   Cards.
   */
  public function related(NodeInterface $node, string $field, CacheableMetadata $cache): array {
    if (!$node->hasField($field)) {
      return [];
    }
    $cards = [];
    foreach ($node->get($field)->referencedEntities() as $ref) {
      if ($ref instanceof NodeInterface && $ref->access('view')) {
        $cards[] = $this->card($ref, $cache);
      }
    }
    return $cards;
  }

  /**
   * The related-items fields per product type: field => [anchor, title].
   *
   * @return array<string, array{0: string, 1: string}>
   *   Map.
   */
  public static function relatedFields(string $bundle): array {
    return match ($bundle) {
      'equipment' => [
        'field_compatible_parts' => ['compatible-parts', 'Сумісні запчастини'],
        'field_related' => ['similar', 'Схожі моделі'],
      ],
      'chemical' => ['field_works_with' => ['works-with', 'Працює разом з']],
      'spare_part' => ['field_compatible_equipment' => ['compatible-equipment', 'Для якого обладнання']],
      default => [],
    };
  }

  /**
   * Props for a compact search result row (dxp:search-result).
   *
   * @return array<string, mixed>
   *   Props.
   */
  public function searchResult(NodeInterface $node, CacheableMetadata $cache): array {
    $cache->addCacheableDependency($node);
    $props = ['url' => $node->toUrl()->toString(), 'title' => $node->label(), 'text' => '', 'image' => NULL];
    switch ($node->bundle()) {
      case 'equipment':
        $props += ['kind' => 'Обладнання'];
        $props['text'] = $this->str($node, 'field_subtitle');
        $props['image'] = $this->images($node, 'field_gallery', 'thumbnail', $cache)[0]['src'] ?? NULL;
        break;

      case 'chemical':
        $props += ['kind' => 'Хімія'];
        $subtitle = $this->str($node, 'field_subtitle');
        $props['title'] = $node->label() . ($subtitle !== '' ? ' — ' . $subtitle : '');
        $props['text'] = $this->str($node, 'field_summary');
        break;

      case 'spare_part':
        $props += ['kind' => 'Запчастини'];
        $props['text'] = implode(' · ', array_filter([
          'арт. ' . $this->str($node, 'field_article'),
          $this->str($node, 'field_compatibility_text'),
        ], fn($v) => trim($v) !== 'арт.' && $v !== ''));
        $props['image'] = $this->images($node, 'field_image', 'thumbnail', $cache)[0]['src'] ?? NULL;
        break;

      default:
        $props += ['kind' => 'Фарби'];
        $paint = $this->paintCard($node, $cache);
        $props['text'] = implode(' · ', array_filter([
          $paint['ral'],
          $paint['finish'],
          $paint['price'] ? $paint['price'] . ' ' . $paint['unit'] : '',
        ]));
        $props['image'] = $paint['image'];
    }
    return $props;
  }

  /**
   * Cards of other powder paints (not this one), by title.
   *
   * @return list<array{component: string, props: array<string, mixed>}>
   *   Cards.
   */
  public function otherPaints(NodeInterface $node, CacheableMetadata $cache, int $limit = 8): array {
    $cache->addCacheTags(['node_list:powder_paint']);
    $ids = $this->entityTypeManager->getStorage('node')->getQuery()->accessCheck(TRUE)
      ->condition('type', 'powder_paint')->condition('status', 1)->condition('nid', $node->id(), '<>')
      ->sort('title')->range(0, $limit)->execute();
    return array_map(fn(NodeInterface $n) => [
      'component' => 'dxp:ral-chip',
      'props' => [
        'code' => 'RAL ' . $this->str($n, 'field_ral_code'),
        'name' => $n->label(),
        'hex' => $this->str($n, 'field_hex') ?: NULL,
        'url' => $n->toUrl()->toString(),
      ],
    ], array_values($this->entityTypeManager->getStorage('node')->loadMultiple($ids)));
  }

  /**
   * Cards of other spare parts (not this one), by title.
   *
   * @return list<array{component: string, props: array<string, mixed>}>
   *   Cards.
   */
  public function otherParts(NodeInterface $node, CacheableMetadata $cache, int $limit = 6): array {
    $cache->addCacheTags(['node_list:spare_part']);
    $ids = $this->entityTypeManager->getStorage('node')->getQuery()->accessCheck(TRUE)
      ->condition('type', 'spare_part')->condition('status', 1)->condition('nid', $node->id(), '<>')
      ->sort('title')->range(0, $limit)->execute();
    return array_map(fn($n) => $this->card($n, $cache), array_values($this->entityTypeManager->getStorage('node')->loadMultiple($ids)));
  }

  /**
   * The "See all" link for a related section: {title, url}, or NULL.
   */
  public function relatedLink(NodeInterface $node, string $field, CacheableMetadata $cache): ?array {
    return match ($field) {
      'field_compatible_parts' => ['title' => 'Усі запчастини', 'url' => CatalogUrl::SPARE_PARTS],
      'field_related' => ($category = $this->term($node, 'field_category', $cache)) ? [
        'title' => 'Усі в розділі',
        'url' => CatalogUrl::equipment(['category' => TermSlug::of($category)]),
      ] : NULL,
      default => NULL,
    };
  }

  /**
   * The product's category label (equipment).
   */
  public function categoryLabel(NodeInterface $node, CacheableMetadata $cache): ?string {
    return $node->hasField('field_category') ? ($this->term($node, 'field_category', $cache)?->label() ?: NULL) : NULL;
  }

  /**
   * Anchor tabs for the sections present on the page.
   *
   * @return list<array{title: string, anchor: string}>
   *   Tabs.
   */
  public function tabs(NodeInterface $node, CacheableMetadata $cache): array {
    $tabs = [];
    if ($this->body($node, $cache)) {
      $tabs[] = ['title' => 'Опис', 'anchor' => 'description'];
    }
    if ($this->specs($node, $cache)) {
      $tabs[] = ['title' => $node->bundle() === 'chemical' ? 'Параметри' : 'Характеристики', 'anchor' => 'specs'];
    }
    foreach (self::relatedFields($node->bundle()) as $field => [$anchor, $title]) {
      if (!$node->get($field)->isEmpty()) {
        $tabs[] = ['title' => $anchor === 'compatible-parts' ? 'Запчастини' : $title, 'anchor' => $anchor];
      }
    }
    $tabs[] = ['title' => 'Запит ціни', 'anchor' => 'quote'];
    return $tabs;
  }

  /**
   * Contact URL for a price request about this product (prefill: Phase 7).
   */
  public function requestUrl(NodeInterface $node): string {
    return Url::fromUserInput(SiteData::CONTACTS_PATH, [
      'query' => ['product' => $node->label()],
      'fragment' => SiteData::REQUEST_ANCHOR,
    ])->toString();
  }

  /**
   * Image URLs of a media field.
   *
   * @return list<array{src: string, thumb: string, alt: string}>
   *   Images.
   */
  private function images(NodeInterface $node, string $field, string $style, CacheableMetadata $cache, string $thumb_style = 'thumbnail'): array {
    if (!$node->hasField($field)) {
      return [];
    }
    $styles = $this->entityTypeManager->getStorage('image_style');
    $images = [];
    foreach ($node->get($field)->referencedEntities() as $media) {
      if (!$media instanceof MediaInterface || !$media->hasField('field_media_image')) {
        continue;
      }
      $cache->addCacheableDependency($media);
      $item = $media->get('field_media_image')->first();
      $file = $item instanceof ImageItem ? $item->entity : NULL;
      if (!$file instanceof FileInterface) {
        continue;
      }
      $uri = $file->getFileUri();
      $images[] = [
        'src' => $styles->load($style)?->buildUrl($uri) ?? $file->createFileUrl(),
        'thumb' => $styles->load($thumb_style)?->buildUrl($uri) ?? $file->createFileUrl(),
        'alt' => (string) ($item->alt ?: $node->label()),
      ];
    }
    return $images;
  }

  /**
   * Spec rows of a spec_row field.
   *
   * @return list<array{label: string, value: string}>
   *   Rows.
   */
  private function specRows(NodeInterface $node, string $field): array {
    if (!$node->hasField($field)) {
      return [];
    }
    return array_map(fn($v) => ['label' => (string) ($v['label'] ?? ''), 'value' => (string) ($v['value'] ?? '')], $node->get($field)->getValue());
  }

  /**
   * Metal tags.
   *
   * @return list<array{symbol: string, name: string}>
   *   Metals.
   */
  private function metals(NodeInterface $node, CacheableMetadata $cache): array {
    $metals = [];
    foreach ($this->terms($node, 'field_metals', $cache) as $term) {
      $metals[] = ['symbol' => (string) $term->get('field_symbol')->value, 'name' => $term->label()];
    }
    return $metals;
  }

  /**
   * Referenced paragraphs.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   Paragraphs.
   */
  private function paragraphs(NodeInterface $node, string $field, CacheableMetadata $cache): array {
    if (!$node->hasField($field)) {
      return [];
    }
    $items = $node->get($field)->referencedEntities();
    array_walk($items, fn($p) => $cache->addCacheableDependency($p));
    return $items;
  }

  /**
   * Splits plain text into paragraphs on blank lines.
   *
   * @return list<string>
   *   Paragraphs.
   */
  public static function splitParagraphs(string $text): array {
    return array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', $text) ?: [])));
  }

  /**
   * First paragraph of the description (for cards).
   */
  private function firstParagraph(NodeInterface $node): string {
    return self::splitParagraphs($this->str($node, 'field_lead'))[0] ?? '';
  }

  /**
   * Plain string value of a field.
   */
  private function str(NodeInterface $node, string $field): string {
    return $node->hasField($field) ? trim((string) $node->get($field)->value) : '';
  }

  /**
   * Label of a list_string value.
   */
  private function listLabel(NodeInterface $node, string $field): string {
    if (!$node->hasField($field) || $node->get($field)->isEmpty()) {
      return '';
    }
    $allowed = $node->get($field)->getFieldDefinition()->getSetting('allowed_values');
    return (string) ($allowed[$node->get($field)->value] ?? '');
  }

  /**
   * First referenced term.
   */
  private function term(NodeInterface $node, string $field, CacheableMetadata $cache): ?TermInterface {
    return $this->terms($node, $field, $cache)[0] ?? NULL;
  }

  /**
   * Referenced terms.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   Terms.
   */
  private function terms(NodeInterface $node, string $field, CacheableMetadata $cache): array {
    if (!$node->hasField($field)) {
      return [];
    }
    $terms = array_values(array_filter($node->get($field)->referencedEntities(), fn($t) => $t instanceof TermInterface));
    array_walk($terms, fn($t) => $cache->addCacheableDependency($t));
    return $terms;
  }

  /**
   * Label of the first referenced term.
   */
  private function termLabel(NodeInterface $node, string $field, CacheableMetadata $cache): string {
    return (string) ($this->term($node, $field, $cache)?->label() ?? '');
  }

  /**
   * Labels of referenced terms.
   *
   * @return list<string>
   *   Labels.
   */
  private function termLabels(NodeInterface $node, string $field, CacheableMetadata $cache): array {
    return array_map(fn($t) => $t->label(), $this->terms($node, $field, $cache));
  }

}
