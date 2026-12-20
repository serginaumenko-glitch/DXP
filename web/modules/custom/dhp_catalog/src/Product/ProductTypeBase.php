<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Product;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Url;
use Drupal\dhp_catalog\MetalName;
use Drupal\dhp_catalog\Plugin\Field\FieldType\SpecRowItem;
use Drupal\dhp_catalog\ProductData;
use Drupal\dhp_site\FieldReader;
use Drupal\dhp_site\LeadForms;
use Drupal\dhp_site\SiteData;
use Drupal\node\NodeInterface;

/**
 * Base for product types: the shared page sections and helpers.
 *
 * Every section has a default here; a type overrides what its pages do
 * differently. Every method adds its cache dependencies to $cache.
 */
abstract class ProductTypeBase implements ProductTypeInterface {

  /**
   * Label of the «tip» box in the description.
   */
  protected const TIP_LABEL = 'Порада технолога';

  /**
   * Whether the «tip» box is accented.
   */
  protected const TIP_ACCENT = FALSE;

  /**
   * The brand (schema.org).
   */
  protected const BRAND = 'Gema';

  /**
   * The registry, for cards of related products of any type.
   */
  protected ProductData $products;

  public function __construct(
    protected readonly FieldReader $fields,
    protected readonly SiteData $siteData,
    protected readonly LeadForms $leadForms,
    protected readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function setProducts(ProductData $products): void {
    $this->products = $products;
  }

  /**
   * {@inheritdoc}
   *
   * The shared props; types add their own.
   */
  public function hero(NodeInterface $node, CacheableMetadata $cache): array {
    $cache->addCacheableDependency($node);
    return [
      'breadcrumb' => $this->breadcrumb($node, $cache),
      'title' => (string) $node->label(),
      'subtitle' => $this->fields->str($node, 'field_subtitle'),
      'summary' => $this->fields->str($node, 'field_summary'),
      'eyebrow' => '',
      'images' => [],
      'origin' => '',
      'specs' => [],
      'tags' => [],
      'article' => '',
      'cta_title' => 'Запит ціни',
      'cta_url' => '#quote',
      'phone' => $this->siteData->contacts($cache)['main_phone'],
      'note' => '',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function schema(NodeInterface $node, array $hero): ?array {
    return [
      '@type' => 'Product',
      'name' => (string) $node->label(),
      'description' => $hero['subtitle'] ?: NULL,
      'image' => $hero['images'][0]['src'] ?? NULL,
      'sku' => $hero['article'] ?: NULL,
      'category' => $hero['eyebrow'] ?: NULL,
      'brand' => ['@type' => 'Brand', 'name' => static::BRAND],
    ];
  }

  /**
   * {@inheritdoc}
   *
   * The shared props; types add kind, text and image.
   */
  public function searchResult(NodeInterface $node, CacheableMetadata $cache): array {
    $cache->addCacheableDependency($node);
    return [
      'url' => $this->fields->entityUrl($node, $cache),
      'title' => (string) $node->label(),
      'text' => '',
      'image' => NULL,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function section(string $section, NodeInterface $node, CacheableMetadata $cache): array {
    $cache->addCacheableDependency($node);
    return match ($section) {
      'hero' => $this->component('dxp:product-hero', $this->hero($node, $cache)),
      'tabs' => $this->tabsSection($node, $cache),
      'line' => $this->lineSection($node, $cache),
      'body' => $this->bodySection($node, $cache),
      'specs' => $this->specsSection($node, $cache),
      'related' => $this->relatedSections($node, $cache),
      'cta' => $this->ctaSection($node, $cache),
      default => [],
    };
  }

  /**
   * Props of dxp:product-body, or NULL without any description.
   *
   * @return array<string, mixed>|null
   *   Props.
   */
  protected function body(NodeInterface $node, CacheableMetadata $cache): ?array {
    $f = $this->fields;
    $lists = [];
    foreach (['field_applications' => 'Сфери застосування', 'field_recommendations' => 'Рекомендації щодо використання'] as $field => $heading) {
      if ($items = $f->strs($node, $field)) {
        $lists[] = ['heading' => $heading, 'items' => array_map($this->leadItem(...), $items)];
      }
    }
    foreach ($f->paragraphs($node, 'field_extra_sections', $cache) as $p) {
      $lists[] = [
        'heading' => $f->str($p, 'field_heading'),
        'items' => array_map($this->leadItem(...), $f->strs($p, 'field_bullets')),
      ];
    }
    $benefits = [];
    foreach ($f->paragraphs($node, 'field_benefits', $cache) as $p) {
      $benefits[] = ['lead' => $f->str($p, 'field_feature_lead'), 'text' => $f->str($p, 'field_text')];
    }
    $props = [
      'paragraphs' => $f->textParagraphs($node, 'field_lead'),
      'benefits' => $benefits,
      'lists' => $lists,
      'closing' => $this->closing($node, $cache),
      'tip' => $f->str($node, 'field_tip'),
      'tip_accent' => static::TIP_ACCENT,
      'tip_label' => static::TIP_LABEL,
    ];
    return ($props['paragraphs'] || $benefits || $lists || $props['closing'] || $props['tip']) ? $props : NULL;
  }

  /**
   * The text after the lists (field_closing), as linked pieces.
   *
   * A related product named in the text («зверніть увагу на модель
   * OptiFlex Pro W») links to its page: the text stays plain, the link comes
   * from the product reference.
   *
   * @return list<list<array{text: string, url?: string}>>
   *   Paragraphs, each a list of text pieces.
   */
  protected function closing(NodeInterface $node, CacheableMetadata $cache): array {
    $paragraphs = $node->hasField('field_closing') ? $this->fields->textParagraphs($node, 'field_closing') : [];
    if (!$paragraphs) {
      return [];
    }
    $links = [];
    foreach (array_keys($this->relatedFields()) as $field) {
      foreach ($this->fields->references($node, $field, $cache) as $related) {
        if ($related instanceof NodeInterface && ($url = $this->fields->entityUrl($related, $cache))) {
          $links[(string) $related->label()] = $url;
        }
      }
    }
    // Longest names first: «OptiFlex Pro CF» before «OptiFlex Pro C».
    uksort($links, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
    $pattern = $links ? '/(?<![\p{L}\p{N}])(' . implode('|', array_map(fn($t) => preg_quote($t, '/'), array_keys($links))) . ')(?![\p{L}\p{N}])/u' : NULL;
    return array_map(function (string $text) use ($links, $pattern): array {
      $pieces = $pattern ? (preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [$text]) : [$text];
      return array_map(fn($piece) => isset($links[$piece]) ? ['text' => $piece, 'url' => $links[$piece]] : ['text' => $piece], $pieces);
    }, $paragraphs);
  }

  /**
   * Related-product fields of the type: field => [anchor, title].
   *
   * @return array<string, array{0: string, 1: string}>
   *   Fields.
   */
  protected function relatedFields(): array {
    return [];
  }

  /**
   * Section tabs at the top of the page; none by default.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  protected function tabsSection(NodeInterface $node, CacheableMetadata $cache): array {
    return [];
  }

  /**
   * The product's place in the preparation line; none by default.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  protected function lineSection(NodeInterface $node, CacheableMetadata $cache): array {
    return [];
  }

  /**
   * The body section: the description, full width.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  protected function bodySection(NodeInterface $node, CacheableMetadata $cache): array {
    return $this->descriptionSection($node, $cache, FALSE);
  }

  /**
   * The description, or [] without one.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  protected function descriptionSection(NodeInterface $node, CacheableMetadata $cache, bool $inline): array {
    $body = $this->body($node, $cache);
    return $body ? $this->component('dxp:product-section', [
      'id' => 'description',
      'title' => 'Опис',
      'inline' => $inline,
    ], ['content' => $this->component('dxp:product-body', $body)]) : [];
  }

  /**
   * A full-width specs section; none by default.
   *
   * The current types show their specs in the hero, the main column or
   * beside the description.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  protected function specsSection(NodeInterface $node, CacheableMetadata $cache): array {
    return [];
  }

  /**
   * Full-width related-product bands, then more products of the type.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  protected function relatedSections(NodeInterface $node, CacheableMetadata $cache): array {
    $build = [];
    foreach ($this->bandRelatedFields() as $field => $info) {
      $build[$field] = $this->relatedSection($node, $field, $info, $cache, FALSE);
    }
    $build['others'] = $this->moreProductsSection($node, $cache);
    return array_filter($build);
  }

  /**
   * Related fields shown as full-width bands; all of them by default.
   *
   * @return array<string, array{0: string, 1: string}>
   *   Fields.
   */
  protected function bandRelatedFields(): array {
    return $this->relatedFields();
  }

  /**
   * A related-products section: in the main column, or a full-width band.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The product.
   * @param string $field
   *   The reference field.
   * @param array{0: string, 1: string} $info
   *   Anchor and title.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects cacheability.
   * @param bool $inline
   *   In the main column (two per row) instead of a band.
   *
   * @return array<string|int, mixed>
   *   Render array; [] when no related product can be shown.
   */
  protected function relatedSection(NodeInterface $node, string $field, array $info, CacheableMetadata $cache, bool $inline): array {
    [$anchor, $title] = $info;
    $cards = $this->products->cards($this->fields->references($node, $field, $cache), $cache);
    if (!$cards) {
      return [];
    }
    return $this->component('dxp:product-section', [
      'id' => $anchor,
      'title' => $title,
      'inline' => $inline,
      'band' => $this->relatedBand($inline),
      'eyebrow' => $this->relatedEyebrow($node, $inline, $cache),
      'link' => $this->relatedLink($node, $field, $cache),
    ], ['content' => $this->grid($cards, $inline ? ['grid', 'gap-3', 'sm:grid-cols-2'] : $this->relatedGrid())]);
  }

  /**
   * Grid classes of a related band.
   *
   * @return list<string>
   *   Classes.
   */
  protected function relatedGrid(): array {
    return ['grid', 'gap-5', 'sm:grid-cols-2', 'lg:grid-cols-4'];
  }

  /**
   * Band style of a related section (dxp:product-section «band»).
   */
  protected function relatedBand(bool $inline): ?string {
    return NULL;
  }

  /**
   * Eyebrow of a related section.
   */
  protected function relatedEyebrow(NodeInterface $node, bool $inline, CacheableMetadata $cache): ?string {
    return NULL;
  }

  /**
   * The «see all» link of a related section.
   *
   * @return array{title: string, url: string}|null
   *   Link.
   */
  protected function relatedLink(NodeInterface $node, string $field, CacheableMetadata $cache): ?array {
    return NULL;
  }

  /**
   * More products of the same type, after the related bands; none by default.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  protected function moreProductsSection(NodeInterface $node, CacheableMetadata $cache): array {
    return [];
  }

  /**
   * The price request (#quote): a lead form band.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  protected function ctaSection(NodeInterface $node, CacheableMetadata $cache): array {
    return $this->leadSection(
      'Запит ціни',
      (string) $node->label(),
      'Надішлемо комерційну пропозицію з комплектацією та строками поставки.',
      'price',
      (string) $node->label(),
    );
  }

  /**
   * A lead form band (#quote).
   *
   * @param string $eyebrow
   *   Eyebrow.
   * @param string $heading
   *   Heading.
   * @param string $text
   *   Text beside the form.
   * @param string $need
   *   Preselected «Що потрібно».
   * @param string $product
   *   The product the request is about.
   *
   * @return array<string, mixed>
   *   Render array.
   */
  protected function leadSection(string $eyebrow, string $heading, string $text, string $need, string $product): array {
    return $this->component('dxp:product-section', ['id' => 'quote', 'band' => 'form'], [
      'content' => $this->component('dxp:lead-section', [
        'eyebrow' => $eyebrow,
        'heading' => $heading,
        'text' => $text,
      ], ['form' => $this->leadForms->build('quote', $need, $product)]),
    ]);
  }

  /**
   * Breadcrumb above the product: home, then the type's hub.
   *
   * @return list<array{title: string, url: string}>
   *   Crumbs.
   */
  protected function breadcrumb(NodeInterface $node, CacheableMetadata $cache): array {
    return [$this->homeCrumb($cache), $this->hub()];
  }

  /**
   * The «Головна» crumb.
   *
   * @return array{title: string, url: string}
   *   Crumb.
   */
  protected function homeCrumb(CacheableMetadata $cache): array {
    return ['title' => 'Головна', 'url' => $this->fields->url(Url::fromRoute('<front>'), $cache) ?? '/'];
  }

  /**
   * Published products of the type other than $node.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The product.
   * @param int $limit
   *   At most this many.
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects cacheability.
   * @param string $sort
   *   Node field to sort by: title, or nid for creation (catalog) order.
   *
   * @return list<\Drupal\node\NodeInterface>
   *   Products.
   */
  protected function others(NodeInterface $node, int $limit, CacheableMetadata $cache, string $sort = 'title'): array {
    $cache->addCacheTags(['node_list:' . $node->bundle()]);
    $storage = $this->entityTypeManager->getStorage('node');
    $ids = $storage->getQuery()->accessCheck(TRUE)
      ->condition('type', $node->bundle())
      ->condition('status', NodeInterface::PUBLISHED)
      ->condition('nid', $node->id(), '<>')
      ->sort($sort)
      ->range(0, $limit)
      ->execute();
    return array_values(array_filter($this->fields->viewable($storage->loadMultiple($ids), $cache), fn($n) => $n instanceof NodeInterface));
  }

  /**
   * Rows of a spec_row field.
   *
   * @return list<array{label: string, value: string}>
   *   Rows.
   */
  protected function specRows(NodeInterface $node, string $field): array {
    return $node->hasField($field) ? SpecRowItem::rows($node->get($field)) : [];
  }

  /**
   * Label/value rows without the empty ones.
   *
   * @param list<array{label: string, value: string}> $rows
   *   Rows.
   *
   * @return list<array{label: string, value: string}>
   *   Rows with a value.
   */
  protected function filledRows(array $rows): array {
    return array_values(array_filter($rows, fn($r) => $r['value'] !== ''));
  }

  /**
   * Every metal, marked on when the product is for it.
   *
   * The chips show the metals a product doesn't cover too (struck through),
   * so a reader sees at once what it is not for.
   *
   * @return list<array{symbol: string, name: string, on: bool}>
   *   Metals in term order; none when the product names no metal.
   */
  protected function metals(NodeInterface $node, CacheableMetadata $cache): array {
    $has = array_map(fn($t) => (int) $t->id(), $this->fields->terms($node, 'field_metals', $cache));
    if (!$has) {
      return [];
    }
    return array_map(fn($t) => [
      'symbol' => $this->fields->str($t, 'field_symbol'),
      'name' => MetalName::short((string) $t->label()),
      'on' => in_array((int) $t->id(), $has, TRUE),
    ], $this->fields->topTerms('metal', $cache));
  }

  /**
   * The contacts form, prefilled with the product.
   */
  protected function requestUrl(NodeInterface $node): string {
    return SiteData::requestUrl(['product' => (string) $node->label()]);
  }

  /**
   * The first image of a media field in a style, NULL without one.
   */
  protected function image(NodeInterface $node, string $field, string $style, CacheableMetadata $cache): ?string {
    return $this->fields->images($node, $field, $style, $cache)[0]['src'] ?? NULL;
  }

  /**
   * Hero images: a large style and thumbnails, alt falls back to the title.
   *
   * @return list<array<string, mixed>>
   *   Images.
   */
  protected function heroImages(NodeInterface $node, string $field, CacheableMetadata $cache, string $thumb_style = 'thumbnail'): array {
    return $this->fields->images($node, $field, 'wide', $cache, $thumb_style, (string) $node->label());
  }

  /**
   * Component render array.
   *
   * @param string $id
   *   Component ID.
   * @param array<string, mixed> $props
   *   Props.
   * @param array<string, mixed> $slots
   *   Slots.
   *
   * @return array<string, mixed>
   *   Render array.
   */
  protected function component(string $id, array $props, array $slots = []): array {
    return ['#type' => 'component', '#component' => $id, '#props' => $props, '#slots' => $slots];
  }

  /**
   * A grid of cards.
   *
   * @param list<array{component: string, props: array<string, mixed>}> $cards
   *   Cards.
   * @param list<string> $classes
   *   Grid classes.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  protected function grid(array $cards, array $classes): array {
    $grid = ['#type' => 'container', '#attributes' => ['class' => $classes]];
    foreach ($cards as $i => $card) {
      $grid[$i] = $this->component($card['component'], $card['props']);
    }
    return $grid;
  }

  /**
   * List items with a bold lead.
   *
   * «**Lead**, text»: the part in double asterisks is bold (editors mark it
   * so; the punctuation after it stays plain). Otherwise «Lead. Text»: a
   * short first sentence is bold.
   *
   * @return array{lead: string, text: string}
   *   Item: the text follows the lead directly.
   */
  private function leadItem(string $item): array {
    // The text keeps what follows the lead as written: «, де …», «: …».
    if (preg_match('/^\*\*(.+?)\*\*(.*)$/su', $item, $m)) {
      return ['lead' => trim($m[1]), 'text' => $m[2]];
    }
    $parts = explode('. ', $item, 2);
    return count($parts) === 2 && mb_strlen($parts[0]) <= 40
      ? ['lead' => $parts[0] . '.', 'text' => ' ' . $parts[1]]
      : ['lead' => '', 'text' => $item];
  }

}
