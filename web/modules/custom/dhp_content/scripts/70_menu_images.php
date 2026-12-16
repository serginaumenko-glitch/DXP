<?php

/**
 * @file
 * Thumbnails for the Обладнання Gema mega menu (prototype header). Only.
 */

// Sets an image where a menu link has none.
require __DIR__ . '/helpers.php';

$images = [
  'Ручні установки' => 'optiflex-range.jpg',
  'Компоненти' => 'gema-gun.jpg',
  'Автоматика' => 'automation-booth.jpg',
  'Кабіни' => 'magiccylinder.jpg',
  'Запчастини' => 'nozzle-nf27.jpg',
];
$storage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
foreach ($images as $title => $file) {
  foreach ($storage->loadByProperties(['menu_name' => 'main', 'title' => $title]) as $link) {
    if ($link->get('dhp_image')->isEmpty() && ($mid = $media($file, $title))) {
      $link->set('dhp_image', $mid)->save();
      echo "$title: $file\n";
    }
  }
}
