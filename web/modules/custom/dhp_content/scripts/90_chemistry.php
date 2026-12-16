<?php

/**
 * @file
 * Rebuilds /chemistry from chemistry.php (the prototype page). Fills, where.
 */

// empty, the direction photos and metal descriptions its blocks show.
use Drupal\node\Entity\Node;

require __DIR__ . '/helpers.php';

$terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
$fill = [
  'chem_direction' => ['field_image', [
    'Підготовка під фарбування' => ['phosphated-panels.jpg', 'Фосфатовані сталеві панелі'],
    'Гальваніка' => ['galvanic-line.jpg', 'Гальванічна лінія'],
    'Перед гарячим цинкуванням' => ['zinc-plating.jpg', 'Цинкування'],
    'Зняття фарб' => ['paint-stripping.jpg', 'Зняття фарби з деталей'],
  ],
  ],
  'metal' => ['field_short_text', [
    'Сталь і залізо' => 'Знежирення, залізо- та марганцеве фосфатування, активація, пасивація',
    'Алюміній' => 'Фосфатування, цирконієва пасивація, анодування, змивки для дисків',
    'Цинк і оцинковка' => 'Фосфатування оцинковки, пасивація цинку Cr III, чорна пасивація',
  ],
  ],
];
foreach ($fill as $vid => [$field, $values]) {
  foreach ($values as $name => $value) {
    foreach ($terms->loadByProperties(['vid' => $vid, 'name' => $name]) as $term) {
      if ($term->hasField($field) && $term->get($field)->isEmpty()) {
        $term->set($field, is_array($value) ? $media(...$value) : $value)->save();
        echo "$vid «{$name}»: $field set\n";
      }
    }
  }
}

$path = \Drupal::service('path_alias.manager')->getPathByAlias('/chemistry');
$node = preg_match('#^/node/(\d+)$#', $path, $m) ? Node::load($m[1]) : NULL;
if ($node) {
  $blocks = require __DIR__ . '/chemistry.php';
  $node->set('layout_builder__layout', [['section' => $section($blocks)]]);
  $node->setNewRevision(TRUE);
  $node->setRevisionLogMessage('«Хімія» rebuilt from the prototype');
  $node->save();
  $recordUsage($node);
  echo "/chemistry -> node/{$node->id()} rebuilt (" . count($blocks) . " blocks)\n";
}
