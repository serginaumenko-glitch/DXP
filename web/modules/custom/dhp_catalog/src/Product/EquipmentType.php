<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Product;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\dhp_catalog\CatalogUrl;
use Drupal\dhp_catalog\TermSlug;
use Drupal\dhp_leads\LeadForms;
use Drupal\dhp_site\FieldReader;
use Drupal\dhp_site\SiteData;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\node\NodeInterface;

/**
 * Gema equipment: two-column page with a sticky consultation card.
 */
final class EquipmentType extends ProductTypeBase {

  /**
   * {@inheritdoc}
   */
  protected const TIP_LABEL = 'Порада для професіоналів';

  public function __construct(
    FieldReader $fields,
    SiteData $siteData,
    LeadForms $leadForms,
    EntityTypeManagerInterface $entityTypeManager,
    private readonly TermSlug $termSlug,
  ) {
    parent::__construct($fields, $siteData, $leadForms, $entityTypeManager);
  }

  /**
   * {@inheritdoc}
   */
  public function hub(): array {
    return ['title' => 'Обладнання Gema', 'url' => CatalogUrl::EQUIPMENT_HUB];
  }

  /**
   * {@inheritdoc}
   */
  public function card(NodeInterface $node, CacheableMetadata $cache, string $view_mode = 'card'): array {
    $cache->addCacheableDependency($node);
    return [
      'component' => 'dxp:product-card',
      'props' => [
        'url' => $this->fields->entityUrl($node, $cache),
        'title' => (string) $node->label(),
        'subtitle' => $this->fields->str($node, 'field_subtitle'),
        'image' => $this->image($node, 'field_gallery', 'large', $cache),
        'origin' => 'Gema · CH',
        'badge' => $this->fields->listLabel($node, 'field_badge'),
        'specs' => $this->keySpecs($node),
        'request_url' => $this->requestUrl($node),
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function hero(NodeInterface $node, CacheableMetadata $cache): array {
    return [
      'eyebrow' => $this->category($node, $cache)['title'] ?? '',
      'images' => $this->heroImages($node, 'field_gallery', $cache, 'medium'),
      'origin' => 'Gema · Швейцарія',
      'specs' => $this->keySpecs($node),
      'note' => $this->fields->str($node, 'field_price_note') ?: 'Ціна залежить від комплектації. Надішлемо пропозицію після уточнення задачі.',
      'services' => [
        ['title' => 'Підбір режимів під ваші деталі й порошки', 'url' => NULL],
        ['title' => 'Запчастини Gema за артикулом', 'url' => CatalogUrl::SPARE_PARTS],
        ['title' => 'Сервіс і ремонт обладнання Gema', 'url' => CatalogUrl::SERVICE],
      ],
    ] + parent::hero($node, $cache);
  }

  /**
   * {@inheritdoc}
   */
  public function searchResult(NodeInterface $node, CacheableMetadata $cache): array {
    return [
      'kind' => 'Обладнання',
      'text' => $this->fields->str($node, 'field_subtitle'),
      'image' => $this->image($node, 'field_gallery', 'thumbnail', $cache),
    ] + parent::searchResult($node, $cache);
  }

  /**
   * {@inheritdoc}
   */
  protected function breadcrumb(NodeInterface $node, CacheableMetadata $cache): array {
    return array_values(array_filter([...parent::breadcrumb($node, $cache), $this->category($node, $cache)]));
  }

  /**
   * {@inheritdoc}
   */
  protected function relatedFields(): array {
    return [
      'field_compatible_parts' => ['compatible-parts', 'Сумісні запчастини'],
      'field_related' => ['similar', 'Схожі моделі'],
    ];
  }

  /**
   * {@inheritdoc}
   *
   * The first one (compatible parts) is in the main column.
   */
  protected function bandRelatedFields(): array {
    return array_slice($this->relatedFields(), 1, NULL, TRUE);
  }

  /**
   * {@inheritdoc}
   */
  protected function tabsSection(NodeInterface $node, CacheableMetadata $cache): array {
    $tabs = [];
    if ($this->body($node, $cache)) {
      $tabs[] = ['title' => 'Опис', 'anchor' => 'description'];
    }
    if ($this->specRows($node, 'field_specs')) {
      $tabs[] = ['title' => 'Характеристики', 'anchor' => 'specs'];
    }
    foreach ($this->relatedFields() as $field => [$anchor, $title]) {
      if ($this->fields->references($node, $field, $cache)) {
        $tabs[] = ['title' => $anchor === 'compatible-parts' ? 'Запчастини' : $title, 'anchor' => $anchor];
      }
    }
    $tabs[] = ['title' => 'Запит ціни', 'anchor' => 'quote'];
    return $this->component('dxp:anchor-tabs', ['items' => $tabs]);
  }

  /**
   * {@inheritdoc}
   *
   * Description, specs and compatible parts beside a sticky consultation
   * card.
   */
  protected function bodySection(NodeInterface $node, CacheableMetadata $cache): array {
    $related = $this->relatedFields();
    $first = (string) array_key_first($related);
    // Empty sections are not render arrays: SDC rejects them in a slot.
    $main = array_filter([
      'body' => $this->descriptionSection($node, $cache, TRUE),
      'specs' => $this->specsTable($node),
      'parts' => $this->relatedSection($node, $first, $related[$first], $cache, TRUE),
    ]);
    if (!$main) {
      return [];
    }
    $contacts = $this->siteData->contacts($cache);
    return $this->component('dxp:product-main', [
      'aside_title' => 'Підберемо комплектацію ' . $node->label() . ' під вашу дільницю',
      'phone' => $contacts['main_phone'],
      'messengers' => implode(' · ', array_filter([
        $contacts['viber'] ? 'Viber' : '',
        $contacts['telegram'] ? 'Telegram' : '',
      ])),
    ], ['content' => $main]);
  }

  /**
   * {@inheritdoc}
   */
  protected function relatedBand(bool $inline): ?string {
    return $inline ? NULL : 'surface';
  }

  /**
   * {@inheritdoc}
   */
  protected function relatedEyebrow(NodeInterface $node, bool $inline, CacheableMetadata $cache): ?string {
    return $inline ? NULL : ($this->category($node, $cache)['title'] ?? NULL);
  }

  /**
   * {@inheritdoc}
   */
  protected function relatedLink(NodeInterface $node, string $field, CacheableMetadata $cache): ?array {
    return match ($field) {
      'field_compatible_parts' => ['title' => 'Усі запчастини', 'url' => CatalogUrl::SPARE_PARTS],
      'field_related' => ($category = $this->category($node, $cache))
        ? ['title' => 'Усі в розділі', 'url' => $category['url']]
        : NULL,
      default => NULL,
    };
  }

  /**
   * The specs table in the main column, or [] without specs.
   *
   * @return array<string|int, mixed>
   *   Render array.
   */
  private function specsTable(NodeInterface $node): array {
    $rows = $this->specRows($node, 'field_specs');
    $title = 'Технічні характеристики';
    return $rows ? $this->component('dxp:product-section', ['id' => 'specs', 'title' => $title, 'inline' => TRUE], [
      'content' => $this->component('dxp:spec-table', ['rows' => $rows, 'caption' => $title]),
    ]) : [];
  }

  /**
   * The first three key specs (cards and hero).
   *
   * @return list<array{label: string, value: string}>
   *   Rows.
   */
  private function keySpecs(NodeInterface $node): array {
    return array_slice($this->specRows($node, 'field_key_specs'), 0, 3);
  }

  /**
   * The category and its catalog filter.
   *
   * @return array{title: string, url: string}|null
   *   Link, NULL without a category.
   */
  private function category(NodeInterface $node, CacheableMetadata $cache): ?array {
    $term = $this->fields->term($node, 'field_category', $cache);
    return $term ? [
      'title' => (string) $term->label(),
      'url' => CatalogUrl::equipment(['category' => $this->termSlug->of($term)]),
    ] : NULL;
  }

}
