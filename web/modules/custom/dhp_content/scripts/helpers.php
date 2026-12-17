<?php

/**
 * @file
 * Shared helpers for the landing page scripts (40_pages.php, 50_home.php).
 */

// Closures here are used by the scripts that include this file.
// phpcs:disable VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable

// Defines closures in the including scope.
use Drupal\block_content\Entity\BlockContent;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\dhp_content\ContentImporter;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder\SectionListInterface;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\Entity\Paragraph;

$uuid = \Drupal::service('uuid');

// Media image for a file from content/img, reused by file name.
$media = function (string $file, string $alt): ?int {
  $source = DRUPAL_ROOT . '/' . \Drupal::service('extension.list.module')->getPath('dhp_content') . '/content/img/' . $file;
  if (!is_file($source)) {
    return NULL;
  }
  $storage = \Drupal::entityTypeManager()->getStorage('media');
  if ($existing = $storage->loadByProperties(['bundle' => 'image', 'name' => $file])) {
    return (int) reset($existing)->id();
  }
  $fs = \Drupal::service('file_system');
  $dir = 'public://products';
  $fs->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY);
  $uri = $fs->copy($source, "$dir/$file", FileExists::Replace);
  $file_entity = \Drupal::entityTypeManager()->getStorage('file')->create(['uri' => $uri, 'status' => 1, 'uid' => 1]);
  $file_entity->save();
  $m = $storage->create([
    'bundle' => 'image',
    'name' => $file,
    'uid' => 1,
    'field_media_image' => ['target_id' => $file_entity->id(), 'alt' => $alt],
    'field_cutout' => ContentImporter::isCutout($source),
  ]);
  $m->save();
  return (int) $m->id();
};

// Node IDs by bundle and title, in the given order (missing titles skipped).
// The models of the comparison table («Яку OptiFlex Pro обрати»).
$comparisonModels = function (): array {
  $data = json_decode((string) file_get_contents(dirname(__DIR__) . '/content/products.json'), TRUE, flags: JSON_THROW_ON_ERROR);
  return array_column(array_slice($data['comparison'] ?? [], 1), 0);
};

$nodes = function (string $bundle, array $titles): array {
  $storage = \Drupal::entityTypeManager()->getStorage('node');
  $ids = [];
  foreach ($titles as $title) {
    if ($found = $storage->loadByProperties(['type' => $bundle, 'title' => $title])) {
      $ids[] = ['target_id' => (int) reset($found)->id()];
    }
    else {
      echo "Not found: $bundle \"$title\"\n";
    }
  }
  return $ids;
};

$p = fn(string $type, array $v) => Paragraph::create(['type' => $type] + $v);
$stat = fn(string $label, string $value, ?string $note = NULL) => $p('stat_item', [
  'field_label' => $label,
  'field_value' => $value,
  'field_note' => $note,
]);
$link = fn(string $title, string $path) => ['uri' => 'internal:' . $path, 'title' => $title];
// $fit: cover (photos) or contain (product shots on white).
$card = fn(string $title, string $text, string $tags, string $path, ?string $img = NULL, string $fit = 'cover') => $p('card_item', [
  'field_title' => $title,
  'field_image_fit' => $fit,
  'field_text' => $text,
  'field_tags' => array_values(array_filter(array_map('trim', explode('·', $tags)))),
  'field_link' => ['uri' => 'internal:' . $path],
] + ($img ? ['field_image' => $media($img, $title)] : []));
$faq = fn(string $q, string $a) => $p('faq_item', ['field_question' => $q, 'field_answer' => $a]);
$service = fn(string $icon, string $title, string $text) => $p('service_item', [
  'field_icon' => $icon,
  'field_title' => $title,
  'field_text' => $text,
]);
$step = fn(string $title, string $text) => $p('step_item', ['field_title' => $title, 'field_text' => $text]);
$cta = fn(string $h, string $t, array $extra = []) => [
  'cta_band',
  ['field_heading' => $h, 'field_text' => $t, 'field_show_phone' => 1] + $extra,
];

// One full-width section of blocks: [[bundle, values], ...] are inline
// blocks; ['@library', block, view mode] places a library (reusable) block.
$section = function (array $blocks) use ($uuid): Section {
  $section = new Section('dxp_one_col', ['label' => '', 'background' => 'none', 'width' => 'full', 'spacing' => 'none']);
  foreach ($blocks as $weight => [$type, $values]) {
    if ($type === '@library') {
      $component = new SectionComponent($uuid->generate(), 'content', [
        'id' => 'block_content:' . $values->uuid(),
        'label' => mb_substr($values->label(), 0, 120),
        'label_display' => '0',
        'provider' => 'block_content',
        'status' => TRUE,
        'info' => '',
        'view_mode' => $blocks[$weight][2] ?? 'full',
        'context_mapping' => [],
      ]);
      $component->setWeight($weight);
      $section->appendComponent($component);
      continue;
    }
    $block = BlockContent::create(['type' => $type, 'info' => $values['field_heading'] ?? $type, 'reusable' => FALSE] + $values);
    $component = new SectionComponent($uuid->generate(), 'content', [
      'id' => "inline_block:$type",
      'label' => mb_substr($values['field_heading'] ?? $type, 0, 120),
      'label_display' => '0',
      'provider' => 'layout_builder',
      'view_mode' => 'full',
      'block_serialized' => serialize($block),
      'context_mapping' => [],
    ]);
    $component->setWeight($weight);
    $section->appendComponent($component);
  }
  return $section;
};

// Layout Builder sections of a node (none if it has no override field).
$layoutSections = function (NodeInterface $node): array {
  $field = $node->hasField('layout_builder__layout') ? $node->get('layout_builder__layout') : NULL;
  return $field instanceof SectionListInterface ? $field->getSections() : [];
};

// Inline blocks are saved with the node, before it may have an ID: record
// the owner so Layout Builder keeps (and later cleans up) them.
$recordUsage = function (NodeInterface $node) use ($layoutSections): void {
  $usage = \Drupal::service('inline_block.usage');
  $storage = \Drupal::entityTypeManager()->getStorage('block_content');
  foreach ($layoutSections($node) as $s) {
    foreach ($s->getComponents() as $c) {
      $rid = $c->get('configuration')['block_revision_id'] ?? NULL;
      if ($rid && ($block = $storage->loadRevision($rid))) {
        $usage->addUsage($block->id(), $node);
      }
    }
  }
};

// The library line «Лінія підготовки сталі» (reusable process_line block):
// the 5 steps once, shown on several pages. Created when missing.
$libraryLine = function () use ($p, $nodes, $media, $link): BlockContent {
  $storage = \Drupal::entityTypeManager()->getStorage('block_content');
  $found = $storage->loadByProperties(['type' => 'process_line', 'reusable' => TRUE, 'info' => 'Лінія підготовки сталі']);
  if ($found) {
    return reset($found);
  }
  $step = fn(string $title, string $text, string $value, array $extra = []) => $p('line_step', [
    'field_title' => $title,
    'field_text' => $text,
    'field_value' => $value,
  ] + $extra);
  $block = BlockContent::create([
    'type' => 'process_line',
    'info' => 'Лінія підготовки сталі',
    'reusable' => TRUE,
    'field_eyebrow' => 'Технологія',
    'field_heading' => 'Лінія підготовки сталі перед порошковим фарбуванням',
    'field_intro' => 'Типова послідовність для сталевих деталей. Для алюмінію та оцинковки набір ванн інший — підкажемо під ваш метал.',
    'field_layout_mode' => 'detailed',
    'field_anchor' => 'process',
    'field_background' => 'surface',
    'field_steps' => [
      $step('Знежирення', 'Нейтральний знежирювач, STANDART', '45–55°C', [
        'field_nodes' => $nodes('chemical', [
          'NEUTRAL',
          'STANDART',
          'LOKOS 2008',
        ]),
      ]),
      $step('Промивка', 'Контроль pH портативним pH-метром', 'вода', ['field_answer' => 'Між хімічними ваннами — промивка водою. Контролюйте pH та якість води портативними приладами з нашого каталогу: pH-метр AZ-86021, тестер AZ86031.']),
      $step('Фосфатування', 'FLUTEC 2100 або FLUTEC 659', '0,4–1,0 г/м²', [
        'field_nodes' => $nodes('chemical', [
          'FLUTEC 2100',
          'FLUTEC 659',
          'FLUTEC 2100/3',
        ]),
      ]),
      $step('Пасивація', 'Безпромивна або FLUTEC-NANO', 'No-Rinse', [
        'field_nodes' => $nodes('chemical', [
          'NO-RINSE',
          'FLUTEC-NANO',
        ]),
      ]),
      $step('Фарбування', 'OptiFlex Pro та порошкові фарби', '180–200°C', [
        'field_link' => $link('Обладнання Gema та порошкові фарби', '/gema-equipment'),
        'field_note' => 'Полімеризація 180–200°C, 10–15 хв',
        'field_image' => $media('optiflex-pro-b.jpg', 'Ручна установка OptiFlex Pro B'),
      ]),
    ],
  ]);
  $block->save();
  return $block;
};
