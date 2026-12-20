<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Product;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\dhp_catalog\CatalogUrl;
use Drupal\dhp_catalog\ProcessLine;
use Drupal\dhp_catalog\TermSlug;
use Drupal\dhp_site\FieldReader;
use Drupal\dhp_site\LeadForms;
use Drupal\dhp_site\SiteData;
use Drupal\node\NodeInterface;

/**
 * Chemicals: the line position, the description beside process parameters.
 */
final class ChemicalType extends ProductTypeBase {

  /**
   * {@inheritdoc}
   */
  protected const TIP_LABEL = 'Технологічна порада';

  /**
   * {@inheritdoc}
   */
  protected const TIP_ACCENT = TRUE;

  /**
   * {@inheritdoc}
   */
  protected const BRAND = 'Дніпрохімпром';

  /**
   * The manufacturer row of the parameter table.
   */
  private const MANUFACTURER = ['label' => 'Виробник', 'value' => 'Дніпрохімпром, Україна'];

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
    return ['title' => 'Хімія', 'url' => CatalogUrl::CHEMISTRY_HUB];
  }

  /**
   * {@inheritdoc}
   */
  public function card(NodeInterface $node, CacheableMetadata $cache, string $view_mode = 'card'): array {
    $cache->addCacheableDependency($node);
    return [
      'component' => 'dxp:chemical-card',
      'props' => [
        'url' => $this->fields->entityUrl($node, $cache),
        'code' => (string) $node->label(),
        'process' => $this->fields->termLabel($node, 'field_process', $cache),
        'title' => $this->fields->str($node, 'field_subtitle') ?: (string) $node->label(),
        // The short hero text; the first description paragraph without one.
        'text' => $this->fields->str($node, 'field_summary') ?: ($this->fields->textParagraphs($node, 'field_lead')[0] ?? ''),
        'metals' => $this->metals($node, $cache),
        'methods' => $this->application($node, $cache),
      ],
    ];
  }

  /**
   * {@inheritdoc}
   *
   * Text first, photo on the right; the code name is the headline.
   */
  public function hero(NodeInterface $node, CacheableMetadata $cache): array {
    $metals = $this->metals($node, $cache);
    $application = $this->application($node, $cache);
    $direction = $this->fields->termLabel($node, 'field_direction', $cache);
    return [
      'variant' => 'chemical',
      'eyebrow' => $this->fields->termLabel($node, 'field_process', $cache) ?: $direction,
      'images' => $this->heroImages($node, 'field_image', $cache),
      'specs' => $this->filledRows([
        [
          'label' => 'Метали',
          'value' => implode(' · ', array_column(array_filter($metals, fn($m) => $m['on']), 'symbol')),
        ],
        ['label' => 'Нанесення', 'value' => $application],
      ]),
      'cta_title' => 'Ціна та технічні дані',
      'direction' => $direction,
      'metals' => $metals,
      'application' => $application,
    ] + parent::hero($node, $cache);
  }

  /**
   * {@inheritdoc}
   */
  public function searchResult(NodeInterface $node, CacheableMetadata $cache): array {
    $subtitle = $this->fields->str($node, 'field_subtitle');
    return [
      'kind' => 'Хімія',
      'title' => $node->label() . ($subtitle !== '' ? ' — ' . $subtitle : ''),
      'text' => $this->fields->str($node, 'field_summary'),
    ] + parent::searchResult($node, $cache);
  }

  /**
   * {@inheritdoc}
   */
  protected function breadcrumb(NodeInterface $node, CacheableMetadata $cache): array {
    $crumbs = parent::breadcrumb($node, $cache);
    if ($direction = $this->fields->term($node, 'field_direction', $cache)) {
      $crumbs[] = [
        'title' => (string) $direction->label(),
        'url' => CatalogUrl::chemistry(['direction' => $this->termSlug->of($direction)]),
      ];
    }
    return $crumbs;
  }

  /**
   * {@inheritdoc}
   */
  protected function relatedFields(): array {
    return ['field_works_with' => ['works-with', 'Працює разом з']];
  }

  /**
   * {@inheritdoc}
   */
  protected function lineSection(NodeInterface $node, CacheableMetadata $cache): array {
    if ($this->fields->termLabel($node, 'field_direction', $cache) !== ProcessLine::DIRECTION) {
      return [];
    }
    $process = $this->fields->term($node, 'field_process', $cache);
    $step = $process ? (int) $this->fields->str($process, 'field_line_step') : 0;
    if ($step < 1 || $step > count(ProcessLine::STEPS)) {
      return [];
    }
    $steps = array_map(fn($title) => ['title' => $title], ProcessLine::STEPS);
    $steps[$step - 1]['product'] = (string) $node->label();
    return $this->component('dxp:product-section', ['id' => 'liniya', 'band' => 'top'], [
      'content' => $this->component('dxp:process-stepper', [
        'steps' => $steps,
        'variant' => 'position',
        'active' => $step,
        'label' => 'Місце в лінії підготовки',
      ]),
    ]);
  }

  /**
   * {@inheritdoc}
   *
   * The description beside the process parameters.
   */
  protected function bodySection(NodeInterface $node, CacheableMetadata $cache): array {
    // The manufacturer once, even when a parameter row names it.
    $rows = array_values(array_filter($this->specRows($node, 'field_params'), fn($r) => $r['label'] !== self::MANUFACTURER['label']));
    $rows[] = self::MANUFACTURER;
    return $this->component('dxp:product-main', [
      'aside_title' => 'Параметри процесу',
      'aside_note' => 'Точні концентрації залежать від обладнання й води. Технолог підбере режим під вашу лінію.',
      'wide_aside' => TRUE,
    ], array_filter([
      'content' => $this->descriptionSection($node, $cache, TRUE) ?: NULL,
      'aside' => $this->component('dxp:spec-table', ['rows' => $rows, 'caption' => 'Параметри процесу']),
    ]));
  }

  /**
   * {@inheritdoc}
   */
  protected function relatedGrid(): array {
    return ['grid', 'gap-4', 'sm:grid-cols-2', 'lg:grid-cols-3'];
  }

  /**
   * {@inheritdoc}
   */
  protected function relatedBand(bool $inline): string {
    return 'surface';
  }

  /**
   * {@inheritdoc}
   */
  protected function relatedEyebrow(NodeInterface $node, bool $inline, CacheableMetadata $cache): string {
    return 'Система';
  }

  /**
   * {@inheritdoc}
   */
  protected function ctaSection(NodeInterface $node, CacheableMetadata $cache): array {
    return $this->leadSection(
      'Ціна та технічні дані',
      (string) $node->label(),
      'Надішлемо ціну, технічну документацію та рекомендації щодо режиму для вашого металу.',
      'price',
      (string) $node->label(),
    );
  }

  /**
   * Application methods, «Занурення · Розпилення».
   */
  private function application(NodeInterface $node, CacheableMetadata $cache): string {
    return implode(' · ', $this->fields->termLabels($node, 'field_application', $cache));
  }

}
