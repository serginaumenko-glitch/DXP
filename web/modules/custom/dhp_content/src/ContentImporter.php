<?php

declare(strict_types=1);

namespace Drupal\dhp_content;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\Entity\Paragraph;

/**
 * Imports the initial catalog from content/products.json (idempotent).
 *
 * Products are matched by title (spare parts by article, paints by RAL
 * code), so running it again updates instead of duplicating.
 */
final class ContentImporter {

  private const CATEGORY = [
    'manual' => 'Ручні установки',
    'components' => 'Компоненти',
    'automation' => 'Автоматика',
    'booths' => 'Кабіни',
  ];
  private const INTAKE = [
    'box' => 'З коробки',
    'tank' => 'З бака',
    // The prototype files the container units (OptiFlex Pro C, CF) under
    // «З коробки»: its filter has no container option.
    'container' => 'З коробки',
    'wall' => 'Настінна',
    'lab' => 'Лабораторна',
  ];
  /**
   * Sample colour of each paint (field_color), by RAL code.
   *
   * The colours the site shows; a paint not listed takes the HEX from
   * products.json.
   */
  public const PAINT_COLORS = [
    '9005' => '#0A0A0A',
    '9016' => '#F1F0EA',
    '7016' => '#383E42',
    '8017' => '#45322E',
    '9006' => '#A1A1A0',
    '3005' => '#5E2129',
    '5005' => '#1E2460',
    '6005' => '#0F4336',
    '1015' => '#E6D2B5',
  ];

  /**
   * «Для якого обладнання» of every nozzle, as on the prototype NF27 page.
   */
  public const NOZZLE_EQUIPMENT = ['OptiSelect Pro', 'OptiFlex Pro B', 'OptiFlex Pro F', 'OptiFlex Pro Q'];
  private const DIRECTION = [
    'paint' => 'Підготовка під фарбування',
    'galv' => 'Гальваніка',
    'hdg' => 'Перед гарячим цинкуванням',
    'strip' => 'Зняття фарб',
  ];
  private const METAL = ['fe' => 'Fe', 'al' => 'Al', 'zn' => 'Zn'];
  private const SERIES = [
    'OptiFlex Pro',
    'OptiSelect',
    'OptiStar',
    'OptiFlow',
    'OptiCenter',
    'OptiSpray',
    'MagicCylinder',
    'ZA',
    'MultiStar',
    'Classic',
  ];
  private const POPULAR = ['OptiFlex Pro B', 'OptiFlex Pro F', 'OptiFlex Pro C', 'OptiFlex Pro Q'];

  /**
   * Log lines.
   *
   * @var list<string>
   */
  private array $log = [];

  /**
   * Media cache by file name.
   *
   * @var array<string, int>
   */
  private array $media = [];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly FileSystemInterface $fileSystem,
    private readonly ModuleExtensionList $moduleList,
  ) {}

  /**
   * Imports everything; returns log lines.
   *
   * @return list<string>
   *   Log.
   */
  public function import(): array {
    $data = json_decode((string) file_get_contents($this->path('content/products.json')), TRUE, flags: JSON_THROW_ON_ERROR);
    $parts = $this->parts($data['parts']);
    $equipment = $this->equipment($data['equipment'], $data['comparison'] ?? []);
    $chemicals = $this->chemicals($data['chemical']);
    $this->paints($data['ral'] ?? []);

    // References need every node to exist first.
    $by_title = fn(array $nodes, array $titles) => array_values(array_filter(array_map(fn($t) => $nodes[$t] ?? NULL, $titles)));
    $parts_by_title = [];
    foreach ($parts as $p) {
      $parts_by_title[$p->label()] = $p;
    }
    foreach ($data['equipment'] as $e) {
      $node = $equipment[$e['title']];
      $node->set('field_compatible_parts', $by_title($parts_by_title, $e['detail']['compatible'] ?? []));
      $node->set('field_related', $by_title($equipment, $e['detail']['related'] ?? []));
      $node->save();
    }
    // The prototype's shared nozzle page (NF27) lists these models.
    $nozzle_equipment = $by_title($equipment, self::NOZZLE_EQUIPMENT);
    foreach ($parts as $part) {
      $list = $part->get('field_part_type')->entity?->label() === 'Форсунки' ? $nozzle_equipment : array_filter($equipment, fn($n) => in_array($part->label(), array_map(fn($p) => $p->label(), $n->get('field_compatible_parts')->referencedEntities()), TRUE));
      $part->set('field_compatible_equipment', array_values(array_slice($list, 0, 8)))->save();
    }
    $by_subtitle = [];
    foreach ($chemicals as $c) {
      $by_subtitle[(string) $c->get('field_subtitle')->value] = $c;
    }
    foreach ($data['chemical'] as $c) {
      $chemicals[$c['code']]->set('field_works_with', $by_title($by_subtitle, $c['detail']['works'] ?? []))->save();
    }
    $this->log[] = 'References set';
    return $this->log;
  }

  /**
   * Spare parts.
   *
   * @return \Drupal\node\NodeInterface[]
   *   Nodes.
   */
  private function parts(array $items): array {
    $nodes = [];
    foreach ($items as $p) {
      $node = $this->node('spare_part', ['field_article' => $p['article']], $p['title']);
      $node->set('field_article', $p['article']);
      $node->set('field_part_type', $this->term('part_type', $p['type']));
      $node->set('field_compatibility_text', $p['compat']);
      $node->set('field_image', $this->mediaFor($p['img'], $p['title']));
      $node->save();
      $nodes[] = $node;
    }
    $this->log[] = count($nodes) . ' spare parts';
    return $nodes;
  }

  /**
   * Equipment.
   *
   * @return array<string, \Drupal\node\NodeInterface>
   *   Nodes by title.
   */
  private function equipment(array $items, array $comparison): array {
    $choose = [];
    $choose_intake = [];
    foreach (array_slice($comparison, 1) as $row) {
      $choose_intake[$row[0]] = $row[1];
      $choose[$row[0]] = $row[2];
    }
    $nodes = [];
    foreach ($items as $e) {
      $d = $e['detail'];
      $node = $this->node('equipment', ['title' => $e['title']], $e['title']);
      $lists = $this->splitLists($d['lists'] ?? [], 'Сфери застосування');
      $intake = $e['intake'] ?: (str_contains($e['subtitle'], 'контейнер') ? 'container' : '');
      $series = current(array_filter(self::SERIES, fn($s) => str_contains($e['title'], $s))) ?: NULL;
      $images = array_unique(array_filter(array_merge([$e['img']], $d['detail_imgs'] ?? $e['detail_imgs'] ?? [])));
      $node->set('field_subtitle', $e['subtitle']);
      $node->set('field_summary', self::equipmentSummary($e));
      $node->set('field_category', $this->term('equipment_category', self::CATEGORY[$e['cat']] ?? 'Компоненти'));
      $node->set('field_powder_intake', $intake ? $this->term('powder_intake', self::INTAKE[$intake]) : NULL);
      $node->set('field_series', $series ? $this->term('equipment_series', $series) : NULL);
      $node->set('field_badge', ['Хіт' => 'hit', 'Новинка' => 'new'][$e['badge']] ?? NULL);
      $node->set('field_popular', in_array($e['title'], self::POPULAR, TRUE));
      $node->set('field_key_specs', $this->rows($e['card_specs']));
      $node->set('field_specs', $this->rows($d['specs'] ?? []));
      $node->set('field_lead', implode("\n\n", $d['lead'] ?? []));
      // Notes follow the lists on the page (field_closing).
      $node->set('field_closing', implode("\n\n", $d['notes'] ?? []));
      $node->set('field_benefits', $this->benefits($d['benefits'] ?? []));
      $node->set('field_applications', $lists['main']);
      $node->set('field_extra_sections', $lists['extra']);
      $node->set('field_tip', $d['tip'] ?? '');
      $node->set('field_choose_when', $choose[$e['title']] ?? '');
      $node->set('field_choose_intake', $choose_intake[$e['title']] ?? '');
      $node->set('field_gallery', array_values(array_filter(array_map(fn($i) => $this->mediaFor($i, $e['title']), array_slice($images, 0, 6)))));
      $node->setSticky((bool) $e['badge']);
      $node->save();
      $nodes[$e['title']] = $node;
    }
    $this->log[] = count($nodes) . ' equipment';
    return $nodes;
  }

  /**
   * Chemicals.
   *
   * @return array<string, \Drupal\node\NodeInterface>
   *   Nodes by code.
   */
  private function chemicals(array $items): array {
    $nodes = [];
    foreach ($items as $c) {
      $d = $c['detail'];
      $node = $this->node('chemical', ['title' => $c['code']], $c['code']);
      $lists = $this->splitLists($d['lists'] ?? [], 'Рекомендації щодо використання');
      $node->set('field_subtitle', $c['title']);
      $node->set('field_summary', $c['text'] ?? '');
      $node->set('field_direction', $this->term('chem_direction', self::DIRECTION[$c['group']] ?? 'Підготовка під фарбування'));
      $node->set('field_process', $c['process'] ? $this->term('chem_process', $c['process']) : NULL);
      $node->set('field_metals', array_map(fn($m) => $this->term('metal', NULL, self::METAL[$m] ?? $m), $c['metals']));
      $node->set('field_application', array_map(fn($m) => $this->term('application_method', $m), array_filter($c['methods'])));
      $node->set('field_lead', implode("\n\n", $d['lead'] ?? [$c['text']]));
      $node->set('field_closing', implode("\n\n", $d['notes'] ?? []));
      $node->set('field_benefits', $this->benefits($d['benefits'] ?? []));
      $node->set('field_recommendations', $lists['main']);
      $node->set('field_extra_sections', $lists['extra']);
      $node->set('field_tip', $d['tip'] ?? '');
      $node->set('field_params', $this->rows($d['specs'] ?? []));
      $node->set('field_image', $this->mediaFor($c['detail_imgs'][0] ?? NULL, $c['code']));
      $node->save();
      $nodes[$c['code']] = $node;
    }
    $this->log[] = count($nodes) . ' chemicals';
    return $nodes;
  }

  /**
   * Powder paints: the featured RAL 9005 muar and the popular RAL colours.
   */
  private function paints(array $ral): void {
    $node = $this->node('powder_paint', ['field_ral_code' => '9005'], 'Чорна порошкова фарба');
    $node->set('title', 'Чорна порошкова фарба');
    $node->set('field_ral_code', '9005');
    $node->set('field_finish', 'muar');
    $node->set('field_color', ['color' => self::PAINT_COLORS['9005']]);
    $node->set('field_price_per_kg', '220');
    $node->set('field_featured', TRUE);
    $node->set('field_bullets', [
      'Фактура: матове муар, ефект «наждачки»',
      'Висока адгезія до металу',
      'Стійкість до механічних пошкоджень і корозії',
    ]);
    $node->set('field_image', $this->mediaFor('ral-9005-muar.jpg', 'RAL 9005 муар'));
    $node->save();
    foreach ($ral as [$code, $name, $hex]) {
      $node = $this->node('powder_paint', ['field_ral_code' => $code], $name);
      $node->set('title', $name);
      $node->set('field_ral_code', $code);
      $node->set('field_color', ['color' => self::PAINT_COLORS[$code] ?? $hex]);
      $node->save();
    }
    $this->log[] = (count($ral) + 1) . ' powder paints';
  }

  /**
   * Loads a node by properties or creates it.
   */
  private function node(string $bundle, array $match, string $title): NodeInterface {
    $storage = $this->entityTypeManager->getStorage('node');
    $found = $storage->loadByProperties(['type' => $bundle] + $match);
    return $found ? reset($found) : $storage->create(['type' => $bundle, 'title' => $title, 'status' => 1, 'uid' => 1]);
  }

  /**
   * Term ID by name or symbol (created by name when missing).
   */
  private function term(string $vid, ?string $name, ?string $symbol = NULL): ?int {
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $props = ['vid' => $vid] + array_filter(['name' => $name, 'field_symbol' => $symbol]);
    $found = $storage->loadByProperties($props);
    if ($found) {
      return (int) reset($found)->id();
    }
    if (!$name) {
      return NULL;
    }
    $term = $storage->create(['vid' => $vid, 'name' => $name]);
    $term->save();
    $this->log[] = "Term $vid: $name";
    return (int) $term->id();
  }

  /**
   * Media image for a file from content/img (reused by file name).
   */
  private function mediaFor(?string $file, string $alt): ?int {
    if (!$file || !is_file($source = $this->path('content/img/' . $file))) {
      return NULL;
    }
    if (isset($this->media[$file])) {
      return $this->media[$file];
    }
    $media_storage = $this->entityTypeManager->getStorage('media');
    $existing = $media_storage->loadByProperties(['bundle' => 'image', 'name' => $file]);
    if ($existing) {
      return $this->media[$file] = (int) reset($existing)->id();
    }
    $dir = 'public://products';
    $this->fileSystem->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY);
    $uri = $this->fileSystem->copy($source, "$dir/$file", FileExists::Replace);
    $file_entity = $this->entityTypeManager->getStorage('file')->create(['uri' => $uri, 'status' => 1, 'uid' => 1]);
    $file_entity->save();
    $media = $media_storage->create([
      'bundle' => 'image',
      'name' => $file,
      'uid' => 1,
      'field_media_image' => ['target_id' => $file_entity->id(), 'alt' => $alt],
      'field_cutout' => self::isCutout($source),
    ]);
    $media->save();
    return $this->media[$file] = (int) $media->id();
  }

  /**
   * Whether an image is a product shot on white (media field_cutout).
   *
   * Samples 44 points along the border, 2% inside: at least 3/4 near white.
   * Such shots are shown whole on the site; photos fill their frame.
   */
  public static function isCutout(string $path): bool {
    $image = @imagecreatefromstring((string) file_get_contents($path));
    if ($image === FALSE) {
      return FALSE;
    }
    $w = imagesx($image) - 1;
    $h = imagesy($image) - 1;
    $white = 0;
    $points = 0;
    for ($i = 0; $i <= 10; $i++) {
      foreach ([[$i / 10, .02], [$i / 10, .98], [.02, $i / 10], [.98, $i / 10]] as [$x, $y]) {
        $rgb = imagecolorat($image, (int) ($x * $w), (int) ($y * $h));
        $points++;
        if (min(($rgb >> 16) & 255, ($rgb >> 8) & 255, $rgb & 255) >= 235) {
          $white++;
        }
      }
    }
    return $white >= .75 * $points;
  }

  /**
   * Spec rows.
   */
  private function rows(array $rows): array {
    return array_map(fn($r) => ['label' => mb_substr($r[0], 0, 120), 'value' => mb_substr($r[1], 0, 255)], array_filter($rows, fn($r) => $r[0] !== '' && $r[1] !== ''));
  }

  /**
   * Benefit paragraphs.
   */
  private function benefits(array $items): array {
    return array_map(fn($b) => Paragraph::create([
      'type' => 'feature_item',
      'field_feature_lead' => mb_substr($b[0] ?: '•', 0, 80),
      'field_text' => $b[1],
    ]), $items);
  }

  /**
   * Splits detail lists: the main one (by heading) and bullet sections.
   *
   * @return array{main: list<string>, extra: list<\Drupal\paragraphs\ParagraphInterface>}
   *   Lists.
   */
  private function splitLists(array $lists, string $main_heading): array {
    $main = [];
    $extra = [];
    foreach ($lists as [$heading, $items]) {
      if ($heading === $main_heading) {
        $main = array_map(fn($i) => mb_substr($i, 0, 255), $items);
      }
      else {
        $extra[] = Paragraph::create([
          'type' => 'bullet_section',
          'field_heading' => mb_substr($heading, 0, 120),
          'field_bullets' => array_map(fn($i) => mb_substr($i, 0, 255), $items),
        ]);
      }
    }
    return ['main' => $main, 'extra' => $extra];
  }

  /**
   * Absolute path inside this module.
   */
  private function path(string $relative): string {
    return DRUPAL_ROOT . '/' . $this->moduleList->getPath('dhp_content') . '/' . $relative;
  }

  /**
   * The hero summary of an equipment item.
   *
   * The prototype's hero paragraph that is neither the subtitle nor the
   * price note.
   */
  public static function equipmentSummary(array $e): string {
    foreach ($e['detail']['hero_ps'] ?? [] as $p) {
      if ($p !== $e['subtitle'] && !str_starts_with($p, 'Ціна залежить')) {
        return $p;
      }
    }
    return '';
  }

}
