<?php

/**
 * @file
 * Rebuilds /gema-equipment from gema.php (the prototype page).
 */

// Also: product shots on white (media field_cutout), category images and the
// comparison table's intake labels, which the page shows.
use Drupal\dhp_content\ContentImporter;
use Drupal\node\Entity\Node;

require __DIR__ . '/helpers.php';

$etm = \Drupal::entityTypeManager();
$img = dirname(__DIR__) . '/content/img/';

// Imported images: product shots on white are shown whole.
foreach ($etm->getStorage('media')->loadByProperties(['bundle' => 'image']) as $item) {
  $file = $img . $item->label();
  if ($item->hasField('field_cutout') && is_file($file) && ContentImporter::isCutout($file)) {
    $item->set('field_cutout', TRUE)->save();
    echo "Shot on white: {$item->label()}\n";
  }
}

// Category cards («Що шукаєте?»): images as in the prototype.
$category_images = [
  'Ручні установки' => ['optiflex-range.jpg', 'Лінійка ручних установок Gema OptiFlex Pro'],
  'Компоненти' => ['gema-gun.jpg', 'Пістолет Gema OptiSelect'],
  'Автоматика' => ['automation-booth.jpg', 'Автоматична лінія порошкового фарбування Gema'],
  'Кабіни' => ['magiccylinder.jpg', 'Кабіна Gema MagicCylinder'],
  'Запчастини' => ['nozzle-nf27.jpg', 'Форсунка Gema NF27'],
];
foreach ($category_images as $name => [$file, $alt]) {
  foreach ($etm->getStorage('taxonomy_term')->loadByProperties(['vid' => 'equipment_category', 'name' => $name]) as $term) {
    if ($term->get('field_image')->isEmpty() && ($mid = $media($file, $alt))) {
      $term->set('field_image', $mid)->save();
      echo "Category «{$name}»: $file\n";
    }
  }
}

// Comparison table: the short intake label («Бак 50 л»).
$data = json_decode((string) file_get_contents(dirname(__DIR__) . '/content/products.json'), TRUE, flags: JSON_THROW_ON_ERROR);
foreach (array_slice($data['comparison'] ?? [], 1) as [$title, $intake]) {
  foreach ($etm->getStorage('node')->loadByProperties(['type' => 'equipment', 'title' => $title]) as $node) {
    if ($node->get('field_choose_intake')->isEmpty()) {
      $node->set('field_choose_intake', $intake)->setNewRevision(FALSE);
      $node->save();
      echo "$title: «{$intake}»\n";
    }
  }
}

$path = \Drupal::service('path_alias.manager')->getPathByAlias('/gema-equipment');
$node = preg_match('#^/node/(\d+)$#', $path, $m) ? Node::load($m[1]) : NULL;
if (!$node) {
  echo "No /gema-equipment page, skipping (40_pages.php creates it)\n";
  return;
}
$blocks = require __DIR__ . '/gema.php';
$node->set('layout_builder__layout', [['section' => $section($blocks)]]);
$node->setNewRevision(TRUE);
$node->setRevisionLogMessage('«Обладнання Gema» rebuilt from the prototype');
$node->save();
$recordUsage($node);
echo "/gema-equipment -> node/{$node->id()} rebuilt (" . count($blocks) . " blocks)\n";
