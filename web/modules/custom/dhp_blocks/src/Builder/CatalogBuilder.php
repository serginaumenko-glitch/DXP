<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\dhp_blocks\BlockFields;
use Drupal\views\ViewEntityInterface;
use Drupal\views\ViewExecutable;
use Drupal\views\ViewExecutableFactory;

/**
 * Catalog («Каталог»): a view's «catalog» display with its filters.
 *
 * Framed by the page header (breadcrumb, H1, count) and the editor's sidebar
 * box. The views templates (dhp theme) read the texts from
 * $view->element['#dhp_catalog'], set by settings().
 */
final class CatalogBuilder extends BlockBuilderBase {

  /**
   * Views display that makes a view a catalog.
   *
   * The «Каталог» block lists every view with it, and the theme gives it the
   * catalog layout.
   */
  public const DISPLAY = 'catalog';

  /**
   * Catalog texts when the view sets none (third-party settings).
   */
  private const DEFAULTS = [
    'noun' => 'позицій',
    'empty' => ['title' => 'Нічого не знайдено', 'text' => 'Спробуйте інший розділ або скиньте фільтри.'],
  ];

  public function __construct(
    BlockFields $fields,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly EntityFieldManagerInterface $entityFieldManager,
    private readonly ViewExecutableFactory $viewExecutableFactory,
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
    $view = $this->catalogView($this->fields->str($block, 'field_catalog'));
    if (!$view || !$view->access(self::DISPLAY)) {
      return [];
    }
    // The block ID travels as an (unused) argument: Views sends it back with
    // AJAX requests, and settings() rebuilds the texts from it.
    $this->settings($view, $block, $cache);
    $build = $view->executeDisplay(self::DISPLAY, [(string) $block->id()]) ?? [];
    // When the exposed form fails validation (e.g. ?sort_by=unknown), Views
    // aborts and returns output without the display's cache contexts
    // (url.query_args): that output would be cached for every URL.
    CacheableMetadata::createFromRenderArray($build)
      ->merge($view->display_handler->getCacheMetadata())
      ->applyTo($build);
    return $build;
  }

  /**
   * Attaches the catalog block's texts to its view (#dhp_catalog).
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
  public function settings(ViewExecutable $view, ?BlockContentInterface $block = NULL, ?CacheableMetadata $cache = NULL): void {
    if ($view->current_display !== self::DISPLAY || isset($view->element['#dhp_catalog'])) {
      return;
    }
    $block ??= $this->blockFromArguments($view);
    if (!$block) {
      return;
    }
    $cache ??= new CacheableMetadata();
    $f = $this->fields;
    $own = $view->storage->getThirdPartySetting('dhp_blocks', 'catalog', []);
    $box = $f->captionCard($block, $cache);
    $view->element['#dhp_catalog'] = [
      'noun' => $own['noun'] ?? self::DEFAULTS['noun'],
      'empty' => ($own['empty'] ?? []) + self::DEFAULTS['empty'],
      'filters' => $this->filters($view, $own['filters'] ?? []),
      'title' => $f->str($block, 'field_heading') ?: (string) $view->getTitle(),
      'lead' => $f->str($block, 'field_text') ?: NULL,
      'crumbs' => array_values(array_filter([
        ['title' => 'Головна', 'url' => '/'],
        $f->link($block, 'field_link', $cache),
        ['title' => 'Каталог', 'url' => NULL],
      ])),
      'box' => $box ? array_diff_key($box, ['eyebrow' => TRUE]) : NULL,
    ];
  }

  /**
   * Allowed values of field_catalog: enabled views with a «catalog» display.
   *
   * @return array<string, string>
   *   View ID => label, by label.
   */
  public function options(): array {
    $options = [];
    foreach ($this->entityTypeManager->getStorage('view')->loadMultiple() as $view) {
      if ($view->status() && isset($view->get('display')[self::DISPLAY])) {
        $options[(string) $view->id()] = (string) $view->label();
      }
    }
    asort($options);
    return $options;
  }

  /**
   * The executable of a catalog view, set to its catalog display.
   */
  private function catalogView(string $id): ?ViewExecutable {
    $storage = $id !== '' ? $this->entityTypeManager->getStorage('view')->load($id) : NULL;
    if (!$storage instanceof ViewEntityInterface || !$storage->status()) {
      return NULL;
    }
    $view = $this->viewExecutableFactory->get($storage);
    return $view->setDisplay(self::DISPLAY) && $view->current_display === self::DISPLAY ? $view : NULL;
  }

  /**
   * The catalog block named by the view's first argument (AJAX requests).
   *
   * Only a catalog block for this very view that the current user may see:
   * the ID comes from the request.
   */
  private function blockFromArguments(ViewExecutable $view): ?BlockContentInterface {
    $id = $view->args[0] ?? NULL;
    if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
      return NULL;
    }
    $block = $this->entityTypeManager->getStorage('block_content')->load($id);
    if (!$block instanceof BlockContentInterface
      || $block->bundle() !== 'catalog'
      || $this->fields->str($block, 'field_catalog') !== $view->id()
      || !$block->access('view')) {
      return NULL;
    }
    return $block;
  }

  /**
   * Exposed filters of a catalog view.
   *
   * @param \Drupal\views\ViewExecutable $view
   *   The view.
   * @param array<string, array{all?: string, style?: string}> $own
   *   Settings by filter identifier (third-party settings).
   *
   * @return array<string, array{style: string, all: string, hint: ?string, symbols: bool}>
   *   Keyed by identifier.
   */
  private function filters(ViewExecutable $view, array $own): array {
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
        'symbols' => $vid && isset($this->entityFieldManager->getFieldDefinitions('taxonomy_term', $vid)['field_symbol']),
      ];
    }
    return $filters;
  }

}
