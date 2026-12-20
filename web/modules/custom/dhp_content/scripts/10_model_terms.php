<?php

/**
 * @file
 * Phase 3: content model. Idempotent: existing items are skipped.
 */

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Entity\Entity\EntityViewMode;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\pathauto\Entity\PathautoPattern;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;

$log = fn(string $m) => print($m . "\n");

/**
 * Field helper: creates storage, instance, form widget and display.
 *
 * Opts: storage, settings, card (cardinality), required, max (plain long
 * text limit), widget, wsettings, desc.
 */
$field = function (string $et, string $bundle, string $name, string $type, string $label, array $o = []) {
  if (!FieldStorageConfig::loadByName($et, $name)) {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => $et,
      'type' => $type,
      'cardinality' => $o['card'] ?? 1,
      'settings' => $o['storage'] ?? [],
    ])->save();
  }
  if (FieldConfig::loadByName($et, $bundle, $name)) {
    return;
  }
  $fc = FieldConfig::create([
    'field_name' => $name,
    'entity_type' => $et,
    'bundle' => $bundle,
    'label' => $label,
    'description' => $o['desc'] ?? '',
    'required' => $o['required'] ?? FALSE,
    'settings' => $o['settings'] ?? [],
  ]);
  if (!empty($o['max'])) {
    $fc->setThirdPartySetting('dhp_catalog', 'max_length', $o['max']);
  }
  $fc->save();

  $form = EntityFormDisplay::load("$et.$bundle.default") ?? EntityFormDisplay::create([
    'targetEntityType' => $et,
    'bundle' => $bundle,
    'mode' => 'default',
    'status' => TRUE,
  ]);
  $widgets = [
    'string' => 'string_textfield',
    'string_long' => 'string_textarea',
    'entity_reference' => 'entity_reference_autocomplete',
    'entity_reference_revisions' => 'paragraphs',
    'boolean' => 'boolean_checkbox',
    'list_string' => 'options_select',
    'link' => 'link_default',
    'decimal' => 'number',
    'integer' => 'number',
    'spec_row' => 'spec_row_default',
    'color_field_type' => 'color_field_widget_html5',
  ];
  $widget = $o['widget'] ?? $widgets[$type];
  $form->setComponent($name, [
    'type' => $widget,
    'weight' => count($form->getComponents()),
    'settings' => $o['wsettings'] ?? [],
  ])->save();

  $view = EntityViewDisplay::load("$et.$bundle.default") ?? EntityViewDisplay::create([
    'targetEntityType' => $et,
    'bundle' => $bundle,
    'mode' => 'default',
    'status' => TRUE,
  ]);
  $view->setComponent($name, ['weight' => count($view->getComponents()), 'label' => 'above'])->save();
};

$term_ref = fn(string $vid) => [
  'storage' => ['target_type' => 'taxonomy_term'],
  'settings' => [
    'handler' => 'default:taxonomy_term',
    'handler_settings' => ['target_bundles' => [$vid => $vid], 'auto_create' => FALSE],
  ],
];
$node_ref = fn(string $bundle) => [
  'storage' => ['target_type' => 'node'],
  'settings' => ['handler' => 'default:node', 'handler_settings' => ['target_bundles' => [$bundle => $bundle]]],
];
$media_ref = [
  'storage' => ['target_type' => 'media'],
  'settings' => ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['image' => 'image']]],
  'widget' => 'media_library_widget',
];
$para_ref = fn(array $types) => [
  'storage' => ['target_type' => 'paragraph'],
  'settings' => [
    'handler' => 'default:paragraph',
    'handler_settings' => ['target_bundles' => array_combine($types, $types), 'negate' => 0],
  ],
  'card' => -1,
  'wsettings' => [
    'edit_mode' => 'open',
    'add_mode' => 'button',
    'form_display_mode' => 'default',
    'default_paragraph_type' => $types[0],
  ],
];

// 0. No formatted text: remove body from the core "basic" block type.
if ($body = FieldConfig::loadByName('block_content', 'basic', 'body')) {
  $body->delete();
  $log('Removed block_content.basic.body');
}

// 1. Vocabularies and terms.
$vocabs = [
  'equipment_category' => ['Розділи обладнання', [
    ['Ручні установки', 'OptiFlex Pro: забір з коробки, з бака, настінні та лабораторні версії'],
    ['Компоненти', 'Пістолети OptiSelect, блоки керування OptiStar, інжектори OptiFlow'],
    ['Автоматика', 'Маніпулятори, порошкові центри OptiCenter, системи керування'],
    ['Кабіни', 'Ручні кабіни та автоматичні MagicCylinder з EquiFlow'],
    ['Запчастини', 'Форсунки, втулки, електроди, шланги — за артикулом Gema'],
  ],
  ],
  'equipment_series' => [
    'Серії обладнання',
    array_map(fn($t) => [$t], [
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
    ]),
  ],
  'powder_intake' => [
    'Забір порошку',
    array_map(fn($t) => [$t], ['З коробки', 'З бака', 'Настінна', 'Лабораторна']),
  ],
  'part_type' => ['Типи запчастин', array_map(fn($t) => [$t], ['Форсунки', 'Шланги', 'Втулки', 'Електроди'])],
  'chem_direction' => ['Напрямки хімії', [
    [
      'Підготовка під фарбування',
      'Знежирення, фосфатування, активація та пасивація перед порошковим чи рідким фарбуванням',
    ],
    ['Гальваніка', 'Знежирення, травлення, цинкування, пасивація цинку, мідь-нікель-хром, анодування'],
    ['Перед гарячим цинкуванням', 'Кислі знежирювачі, інгібітори травлення, антивипаровувачі'],
    ['Зняття фарб', 'Змивки для підвісок, браку та автомобільних дисків'],
  ],
  ],
  'chem_process' => ['Процеси', [
    // The catalog filter order of the prototype. FLUPASS (activation) sits on
    // the phosphating step of the line.
    ['Фосфатування', NULL, 3], ['Пасивація', NULL, 4], ['Активація', NULL, 3], ['Знежирення', NULL, 1],
    ['Цинкування'], ['Анодування'], ['Травлення'], ['Зняття фарб'],
  ],
  ],
  'metal' => [
    'Метали',
    [['Сталь і залізо', NULL, NULL, 'Fe'], ['Алюміній', NULL, NULL, 'Al'], ['Цинк і оцинковка', NULL, NULL, 'Zn']],
  ],
  'application_method' => [
    'Способи нанесення',
    array_map(fn($t) => [$t], ['розпилення', 'занурення', 'вручну', 'гальванічна ванна', 'добавка', 'електрохімічно']),
  ],
];
foreach ($vocabs as $vid => [$label]) {
  if (!Vocabulary::load($vid)) {
    Vocabulary::create(['vid' => $vid, 'name' => $label])->save();
    $log("Vocabulary $vid");
  }
  // Hide the formatted core Description field.
  foreach (['form', 'view'] as $kind) {
    $class = $kind === 'form' ? EntityFormDisplay::class : EntityViewDisplay::class;
    $d = $class::load("taxonomy_term.$vid.default") ?? $class::create([
      'targetEntityType' => 'taxonomy_term',
      'bundle' => $vid,
      'mode' => 'default',
      'status' => TRUE,
    ]);
    $d->removeComponent('description')->save();
  }
}
foreach (['equipment_category', 'chem_direction'] as $vid) {
  $field('taxonomy_term', $vid, 'field_short_text', 'string_long', 'Короткий опис', [
    'max' => 200,
    'desc' => '1–2 речення для карток розділів. Без HTML.',
  ]);
  $field('taxonomy_term', $vid, 'field_image', 'entity_reference', 'Зображення', $media_ref);
}
$field('taxonomy_term', 'chem_process', 'field_line_step', 'integer', 'Крок у лінії підготовки сталі', [
  'storage' => [],
  'settings' => ['min' => 1, 'max' => 5],
  'desc' => '1 Знежирення, 2 Промивка, 3 Фосфатування, 4 Пасивація, 5 Фарбування. Порожньо: процес поза лінією.',
]);
$field('taxonomy_term', 'metal', 'field_symbol', 'string', 'Символ', [
  'storage' => ['max_length' => 4],
  'required' => TRUE,
]);

foreach ($vocabs as $vid => [, $terms]) {
  $storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
  foreach ($terms as $w => $t) {
    if ($storage->loadByProperties(['vid' => $vid, 'name' => $t[0]])) {
      continue;
    }
    $values = ['vid' => $vid, 'name' => $t[0], 'weight' => $w];
    if (!empty($t[1])) {
      $values['field_short_text'] = $t[1];
    }
    if (!empty($t[2])) {
      $values['field_line_step'] = $t[2];
    }
    if (!empty($t[3])) {
      $values['field_symbol'] = $t[3];
    }
    Term::create($values)->save();
  }
}
$log('Terms created');

// 2. Paragraph types (plain fields only).
$ptypes = [
  'stat_item' => 'Показник',
  'card_item' => 'Картка',
  'feature_item' => 'Перевага (жирний початок + текст)',
  'bullet_section' => 'Розділ зі списком',
  'faq_item' => 'Питання і відповідь',
  'service_item' => 'Послуга',
  'step_item' => 'Крок',
];
foreach ($ptypes as $id => $label) {
  if (!ParagraphsType::load($id)) {
    ParagraphsType::create(['id' => $id, 'label' => $label])->save();
    $log("Paragraph type $id");
  }
}
$field('paragraph', 'stat_item', 'field_value', 'string', 'Значення', [
  'storage' => ['max_length' => 20],
  'required' => TRUE,
  'desc' => 'Наприклад 180–200°C',
]);
$field('paragraph', 'stat_item', 'field_label', 'string', 'Підпис', [
  'storage' => ['max_length' => 60],
  'required' => TRUE,
]);
$field('paragraph', 'card_item', 'field_image', 'entity_reference', 'Зображення', $media_ref);
$field('paragraph', 'card_item', 'field_title', 'string', 'Заголовок', [
  'storage' => ['max_length' => 80],
  'required' => TRUE,
]);
$field('paragraph', 'card_item', 'field_text', 'string_long', 'Текст', ['max' => 200]);
$field('paragraph', 'card_item', 'field_tags', 'string', 'Мітки', ['storage' => ['max_length' => 40], 'card' => 4]);
$field('paragraph', 'card_item', 'field_link', 'link', 'Посилання', ['settings' => ['link_type' => 17, 'title' => 0]]);
$field('paragraph', 'feature_item', 'field_feature_lead', 'string', 'Жирний початок', [
  'storage' => ['max_length' => 80],
  'required' => TRUE,
  'desc' => 'Наприклад «Висока адгезія.»',
]);
$field('paragraph', 'feature_item', 'field_text', 'string_long', 'Текст', ['max' => 300]);
$field('paragraph', 'bullet_section', 'field_heading', 'string', 'Заголовок', [
  'storage' => ['max_length' => 120],
  'required' => TRUE,
]);
$field('paragraph', 'bullet_section', 'field_bullets', 'string', 'Пункти', [
  'storage' => ['max_length' => 255],
  'card' => -1,
  'desc' => 'Один пункт на рядок.',
]);
$field('paragraph', 'faq_item', 'field_question', 'string', 'Питання', [
  'storage' => ['max_length' => 200],
  'required' => TRUE,
]);
$field('paragraph', 'faq_item', 'field_answer', 'string_long', 'Відповідь', ['max' => 1000, 'required' => TRUE]);
$field('paragraph', 'service_item', 'field_icon', 'list_string', 'Іконка', [
  'storage' => [
    'allowed_values' => [
      'wrench' => 'Ключ (ремонт)',
      'parts' => 'Деталі (запчастини)',
      'sliders' => 'Повзунки (налаштування)',
      'check' => 'Галочка (підбір)',
      'search' => 'Лупа (аудит)',
      'beaker' => 'Колба (контроль ванн)',
    ],
  ],
]);
$field('paragraph', 'service_item', 'field_title', 'string', 'Заголовок', [
  'storage' => ['max_length' => 80],
  'required' => TRUE,
]);
$field('paragraph', 'service_item', 'field_text', 'string_long', 'Текст', ['max' => 250]);
$field('paragraph', 'step_item', 'field_title', 'string', 'Заголовок', [
  'storage' => ['max_length' => 80],
  'required' => TRUE,
]);
$field('paragraph', 'step_item', 'field_text', 'string_long', 'Текст', ['max' => 250]);

// 3. Content types.
$types = [
  'equipment' => ['Обладнання Gema', 'Установки, компоненти, автоматика, кабіни Gema.', 'Модель'],
  'spare_part' => ['Запчастина Gema', 'Запчастина з артикулом.', 'Назва'],
  'chemical' => ['Хімія', 'Препарат ДХП.', 'Код препарату'],
  'powder_paint' => ['Порошкова фарба', 'Колір RAL.', 'Назва'],
];
foreach ($types as $id => [$name, $desc, $title_label]) {
  if (!NodeType::load($id)) {
    NodeType::create([
      'type' => $id,
      'name' => $name,
      'description' => $desc,
      'new_revision' => TRUE,
      'display_submitted' => FALSE,
    ])->save();
    $log("Content type $id");
  }
  $title = \Drupal::service('entity_field.manager')->getBaseFieldDefinitions('node')['title'];
  $title->getConfig($id)->setLabel($title_label)->save();
}
$features = $para_ref(['feature_item']);
$sections = $para_ref(['bullet_section']);
$bullets = ['storage' => ['max_length' => 255], 'card' => -1];

// Equipment.
$e = 'equipment';
$field('node', $e, 'field_subtitle', 'string', 'Підзаголовок', [
  'storage' => ['max_length' => 160],
  'desc' => 'Один рядок під назвою.',
]);
$field('node', $e, 'field_category', 'entity_reference', 'Розділ', $term_ref('equipment_category') + [
  'required' => TRUE,
  'widget' => 'options_select',
]);
$field('node', $e, 'field_series', 'entity_reference', 'Серія', $term_ref('equipment_series') + ['widget' => 'options_select']);
$field('node', $e, 'field_powder_intake', 'entity_reference', 'Забір порошку', $term_ref('powder_intake') + [
  'widget' => 'options_select',
  'desc' => 'Лише для ручних установок.',
]);
$field('node', $e, 'field_badge', 'list_string', 'Мітка', [
  'storage' => ['allowed_values' => ['hit' => 'Хіт', 'new' => 'Новинка']],
]);
$field('node', $e, 'field_gallery', 'entity_reference', 'Фото', ['card' => -1] + $media_ref + ['desc' => 'Перше фото головне. Немає фото: показується «Фото незабаром».']);
$field('node', $e, 'field_key_specs', 'spec_row', 'Ключові характеристики', [
  'card' => 6,
  'desc' => '2–3 рядки для картки і плиток угорі сторінки.',
]);
$field('node', $e, 'field_specs', 'spec_row', 'Технічні характеристики', ['card' => -1]);
$field('node', $e, 'field_lead', 'string_long', 'Опис', [
  'max' => 800,
  'desc' => 'Порожній рядок починає новий абзац. Без HTML.',
]);
$field('node', $e, 'field_benefits', 'entity_reference_revisions', 'Ключові переваги', $features);
$field('node', $e, 'field_applications', 'string', 'Сфери застосування', $bullets);
$field('node', $e, 'field_extra_sections', 'entity_reference_revisions', 'Додаткові розділи', $sections);
$field('node', $e, 'field_tip', 'string_long', 'Порада технолога', ['max' => 500]);
$field('node', $e, 'field_compatible_parts', 'entity_reference', 'Сумісні запчастини', $node_ref('spare_part') + ['card' => -1]);
$field('node', $e, 'field_related', 'entity_reference', 'Схожі моделі', $node_ref('equipment') + ['card' => -1]);
$field('node', $e, 'field_choose_when', 'string', 'Коли обирати', [
  'storage' => ['max_length' => 200],
  'desc' => 'Для таблиці порівняння моделей.',
]);
$field('node', $e, 'field_popular', 'boolean', 'Показувати в «Популярне обладнання»', []);
$field('node', $e, 'field_price_note', 'string', 'Примітка до ціни', [
  'storage' => ['max_length' => 200],
  'desc' => 'Порожньо: «Ціна залежить від комплектації».',
]);

// spare_part.
$s = 'spare_part';
$field('node', $s, 'field_article', 'string', 'Артикул', [
  'storage' => ['max_length' => 20],
  'required' => TRUE,
  'desc' => 'Артикул Gema, наприклад 1010752. Унікальний.',
]);
$field('node', $s, 'field_part_type', 'entity_reference', 'Тип', $term_ref('part_type') + ['widget' => 'options_select']);
$field('node', $s, 'field_compatibility_text', 'string', 'Сумісність (коротко)', [
  'storage' => ['max_length' => 160],
  'desc' => 'Для картки, наприклад «Пістолети OptiSelect».',
]);
$field('node', $s, 'field_compatible_equipment', 'entity_reference', 'Для якого обладнання', $node_ref('equipment') + ['card' => -1]);
$field('node', $s, 'field_image', 'entity_reference', 'Фото', $media_ref);

// Chemical.
$c = 'chemical';
$field('node', $c, 'field_subtitle', 'string', 'Назва / підзаголовок', [
  'storage' => ['max_length' => 160],
  'desc' => 'Наприклад «Універсальний препарат для фосфатування».',
]);
$field('node', $c, 'field_direction', 'entity_reference', 'Напрямок', $term_ref('chem_direction') + [
  'required' => TRUE,
  'widget' => 'options_select',
]);
$field('node', $c, 'field_process', 'entity_reference', 'Процес', $term_ref('chem_process') + ['widget' => 'options_select']);
$field('node', $c, 'field_metals', 'entity_reference', 'Метали', $term_ref('metal') + [
  'card' => -1,
  'widget' => 'options_buttons',
]);
$field('node', $c, 'field_application', 'entity_reference', 'Спосіб нанесення', $term_ref('application_method') + [
  'card' => -1,
  'widget' => 'options_buttons',
]);
$field('node', $c, 'field_image', 'entity_reference', 'Фото', $media_ref);
$field('node', $c, 'field_lead', 'string_long', 'Опис', [
  'max' => 800,
  'desc' => 'Порожній рядок починає новий абзац. Без HTML.',
]);
$field('node', $c, 'field_benefits', 'entity_reference_revisions', 'Ключові переваги', $features);
$field('node', $c, 'field_recommendations', 'string', 'Рекомендації щодо використання', $bullets);
$field('node', $c, 'field_extra_sections', 'entity_reference_revisions', 'Додаткові розділи', $sections);
$field('node', $c, 'field_tip', 'string_long', 'Технологічна порада', ['max' => 500]);
$field('node', $c, 'field_params', 'spec_row', 'Параметри процесу', ['card' => -1]);
$field('node', $c, 'field_works_with', 'entity_reference', 'Працює разом з', $node_ref('chemical') + ['card' => -1]);

// powder_paint.
$p = 'powder_paint';
$field('node', $p, 'field_ral_code', 'string', 'Код RAL', [
  'storage' => ['max_length' => 10],
  'required' => TRUE,
  'desc' => 'Лише число, наприклад 9005.',
]);
$field('node', $p, 'field_color', 'color_field_type', 'Колір для зразка', [
  'storage' => ['format' => '#HEXHEX'],
  'settings' => ['opacity' => FALSE],
  'desc' => 'Колір зразка на сайті (відтінок на екрані наближений).',
]);
$field('node', $p, 'field_finish', 'list_string', 'Фактура', [
  'storage' => [
    'allowed_values' => ['mat' => 'мат', 'muar' => 'муар', 'glianets' => 'глянець', 'tekstura' => 'текстура'],
  ],
]);
$field('node', $p, 'field_price_per_kg', 'decimal', 'Ціна, грн/кг', [
  'storage' => ['precision' => 10, 'scale' => 2],
  'desc' => 'Порожньо: ціна за запитом.',
]);
$field('node', $p, 'field_bullets', 'string', 'Особливості', $bullets);
$field('node', $p, 'field_featured', 'boolean', 'Показувати в «Фарби з ціною»', []);
$field('node', $p, 'field_image', 'entity_reference', 'Фото', $media_ref);

// 4. Card view mode for listings.
if (!EntityViewMode::load('node.card')) {
  EntityViewMode::create(['id' => 'node.card', 'label' => 'Картка', 'targetEntityType' => 'node'])->save();
}
foreach (array_keys($types) as $bundle) {
  if (!EntityViewDisplay::load("node.$bundle.card")) {
    EntityViewDisplay::create(['targetEntityType' => 'node', 'bundle' => $bundle, 'mode' => 'card', 'status' => TRUE])->save();
  }
}

// 5. Pathauto patterns.
$patterns = [
  'equipment' => '/equipment/[node:title]',
  'chemical' => '/chemistry/[node:title]',
  'spare_part' => '/spare-parts/[node:field_article]',
  'powder_paint' => '/powder-paints/ral-[node:field_ral_code]',
];
foreach ($patterns as $bundle => $pattern) {
  if (PathautoPattern::load($bundle)) {
    continue;
  }
  $pp = PathautoPattern::create([
    'id' => $bundle,
    'label' => $types[$bundle][0],
    'type' => 'canonical_entities:node',
    'pattern' => $pattern,
    'weight' => 0,
  ]);
  $pp->addSelectionCondition([
    'id' => 'entity_bundle:node',
    'bundles' => [$bundle => $bundle],
    'negate' => FALSE,
    'context_mapping' => ['node' => 'node'],
  ]);
  $pp->save();
}
\Drupal::configFactory()->getEditable('pathauto.settings')->set('transliterate', TRUE)->set('reduce_ascii', TRUE)->set('max_length', 100)->save();
$log('Pathauto patterns set');
$log('Done');
