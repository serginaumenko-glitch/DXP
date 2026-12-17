<?php

/**
 * @file
 * Blocks of the «Обладнання Gema» page (/gema-equipment), as in the prototype.
 */

// Used by 40_pages.php (new site) and 97_gema.php (rebuild).
// Links to product pages, by node so they follow alias changes.
$product_links = function (string $bundle, array $titles) use ($nodes): array {
  $links = [];
  foreach ($titles as $title) {
    foreach ($nodes($bundle, [$title]) as $ref) {
      $links[] = ['uri' => 'entity:node/' . $ref['target_id'], 'title' => $title];
    }
  }
  return $links;
};

return [
  ['hero', [
    'field_eyebrow' => 'Gema Switzerland GmbH',
    'field_heading' => 'Обладнання Gema для порошкового фарбування',
    'field_text' => 'Ручні установки OptiFlex Pro, пістолети й блоки керування, автоматичні системи, кабіни та оригінальні запчастини. Допоможемо обрати модель під ваші деталі, обсяги й частоту зміни кольору.',
    'field_background' => 'surface',
    'field_image' => $media('optiflex-range.jpg', 'Лінійка ручних установок Gema OptiFlex Pro'),
    'field_link' => $link('Відкрити каталог', '/equipment-catalog'),
    'field_link_secondary' => $link('Як обрати установку', '#choose'),
  ],
  ],
  ['category_cards', [
    'field_eyebrow' => 'Розділи',
    'field_heading' => 'Що шукаєте?',
    'field_vocabulary' => 'equipment_category',
  ],
  ],
  ['comparison', [
    'field_eyebrow' => 'Підбір',
    'field_heading' => 'Яку OptiFlex Pro обрати',
    'field_intro' => 'Головна різниця між моделями — звідки установка забирає порошок. Від цього залежить швидкість зміни кольору і те, скільки порошку йде в роботу за зміну.',
    'field_tip' => 'Якщо ви змінюєте колір частіше ніж 3–4 рази на день, установка із забором з коробки окупиться швидше за бакову лише за рахунок часу на очищення.',
    'field_nodes' => $nodes('equipment', $comparisonModels()),
    'field_anchor' => 'choose',
    'field_background' => 'surface',
  ],
  ],
  ['product_rail', [
    'field_eyebrow' => 'Ручні установки',
    'field_heading' => 'OptiFlex Pro',
    'field_source' => 'selected',
    'field_nodes' => $nodes('equipment', ['OptiFlex Pro B', 'OptiFlex Pro F', 'OptiFlex Pro S', 'OptiFlex Pro Q']),
    'field_link' => $link('Усі ручні установки', '/equipment-catalog?category=ruchni-ustanovki'),
  ],
  ],
  ['text_media', [
    'field_eyebrow' => 'Автоматика',
    'field_heading' => 'Автоматичні лінії Gema',
    'field_text' => 'Кабіни MagicCylinder з EquiFlow, порошкові центри OptiCenter, вертикальні маніпулятори серії ZA та системи керування. Допоможемо підібрати компоненти для вашої лінії.',
    'field_images' => [$media('magiccylinder.jpg', 'Автоматична кабіна Gema MagicCylinder з порошковим центром')],
    'field_image_side' => 'left',
    'field_links' => $product_links('equipment', [
      'MagicCylinder',
      'OptiCenter OC07',
      'Маніпулятор ZA13',
      'Контролер MultiStar',
    ]),
    'field_background' => 'dark',
  ],
  ],
  ['product_rail', [
    'field_eyebrow' => 'Запчастини',
    'field_heading' => 'Оригінальні запчастини за артикулом',
    'field_intro' => 'Форсунки, втулки інжекторів, електроди й шланги для пістолетів OptiSelect і установок OptiFlex. Назвіть артикул — перевіримо наявність.',
    'field_source' => 'selected',
    'field_nodes' => $nodes('spare_part', [
      'Плоскощільова форсунка NF27',
      'Плоскощільова форсунка NF20',
      'Плоскощільова форсунка NF24',
      'Плоскощільова форсунка NF40',
      'Шланг подачі порошку 10/15 мм',
      'Втулка інжектора PTFE для IG07',
      'Електрод електростатичного напилення',
      'Шланг подачі порошку 11/16 мм',
    ]),
    'field_link' => $link('Усі запчастини', '/equipment-catalog?category=zapchastini'),
  ],
  ],
  $cta('Потрібна допомога з вибором обладнання?', 'Розкажіть про деталі, обсяги й кабіну. Порадимо модель і комплектацію Gema.', [
    'field_link' => $link('Отримати консультацію', '/contacts#request'),
  ]),
];
