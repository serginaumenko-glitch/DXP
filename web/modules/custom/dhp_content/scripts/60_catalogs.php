<?php

/**
 * @file
 * Catalog landing pages (/equipment-catalog, /chemistry-catalog): the DHP.
 */

// «Каталог» block (filters + results) and a CTA band. Skips existing pages.
use Drupal\node\Entity\Node;

require __DIR__ . '/helpers.php';

$pages = [
  '/equipment-catalog' => ['Каталог обладнання Gema', [
    ['catalog', [
      'field_catalog' => 'catalog_equipment',
      'field_heading' => 'Каталог обладнання Gema',
      'field_text' => 'Ціни уточнюємо під комплектацію. Натисніть «Запит ціни» або зателефонуйте.',
      'field_link' => $link('Обладнання Gema', '/gema-equipment'),
      'field_caption' => 'Не знайшли артикул?',
      'field_caption_text' => 'Надішліть номер запчастини Gema, перевіримо наявність і термін.',
      'field_caption_link' => $link('Надіслати запит', '/contacts#request'),
    ],
    ],
    $cta('Потрібна допомога з вибором обладнання?', 'Розкажіть про деталі, обсяги й кабіну. Порадимо модель і комплектацію Gema.', ['field_link' => $link('Отримати консультацію', '/contacts#request')]),
  ],
  ],
  '/chemistry-catalog' => ['Каталог хімії', [
    ['catalog', [
      'field_catalog' => 'catalog_chemistry',
      'field_heading' => 'Каталог хімії',
      'field_text' => 'Фільтруйте за напрямком, процесом і металом.',
      'field_link' => $link('Хімія', '/chemistry'),
    ],
    ],
    $cta('Не впевнені, який процес вам потрібен?', 'Опишіть метал, деталі й обсяги. Технолог ДХП запропонує препарати, режими та обладнання.', ['field_link' => $link('Отримати консультацію', '/contacts#request')]),
  ],
  ],
];

foreach ($pages as $alias => [$title, $blocks]) {
  if (preg_match('#^/node/\d+$#', \Drupal::service('path_alias.manager')->getPathByAlias($alias))) {
    echo "$alias exists, skipping\n";
    continue;
  }
  $node = Node::create([
    'type' => 'landing_page',
    'title' => $title,
    'status' => 1,
    'path' => ['alias' => $alias, 'pathauto' => 0],
    'layout_builder__layout' => [['section' => $section($blocks)]],
  ]);
  $node->save();
  $recordUsage($node);
  echo "$alias -> node/{$node->id()}\n";
}
