<?php

/**
 * @file
 * Homepage blocks, following the prototype homepage.
 */

// (https://nechai.github.io/dhp-redesign-prototype/). Needs helpers.php.
return [
  ['hero', [
    'field_eyebrow' => 'Хімія власних рецептур · обладнання Gema',
    'field_heading' => 'Покриття тримається, коли метал підготовлено правильно',
    'field_text' => 'Знежирення, фосфатування й пасивація від ДХП, гальванічні процеси, порошкові фарби та швейцарське обладнання Gema для нанесення. Підбираємо процес під ваш метал і вашу лінію.',
    'field_link' => $link('Підібрати процес', '/chemistry#process'),
    'field_link_secondary' => $link('Обладнання Gema', '/gema-equipment'),
    'field_stats' => [
      $stat('Метали', 'Fe · Al · Zn'),
      $stat('Полімеризація', '180–200°C'),
      $stat('Фосфатний шар', '0,4–1 г/м²'),
    ],
    'field_image' => $media('automation-booth.jpg', 'Автоматичне нанесення порошкової фарби пістолетом Gema на синю деталь'),
    'field_caption' => 'Автоматичне нанесення Gema',
    'field_caption_text' => 'Маніпулятори, порошкові центри, кабіни',
    'field_caption_link' => $link('Дивитись', '/equipment-catalog?category=avtomatika'),
  ],
  ],
  ['card_grid', [
    'field_eyebrow' => 'Напрямки',
    'field_heading' => 'Усе для лінії фарбування з одних рук',
    'field_columns' => '4',
    'field_items' => [
      $card('Обладнання Gema', 'Ручні установки OptiFlex, пістолети, автоматика, кабіни та запчастини', 'OptiFlex · OptiCenter · MagicCylinder', '/gema-equipment', 'optiflex-range.jpg', 'contain'),
      $card('Хімія підготовки', 'Знежирення, фосфатування, активація та пасивація перед фарбуванням', 'FLUTEC · FLUPASS · STANDART', '/chemistry', 'phosphated-panels.jpg'),
      $card('Гальваніка', 'Цинкування, пасивація цинку, мідь-нікель-хром, анодування', 'LOKOS · BRIGHTZINC · BLUTONE', '/chemistry-catalog?direction=galvanika', 'galvanic-line.jpg'),
      $card('Порошкові фарби', 'Фарби власного виробництва за каталогом RAL', 'RAL 9005 муар · 220 грн/кг', '/powder-paints', 'powder-paints.jpg'),
    ],
  ],
  ],
  ['process_line', [
    'field_eyebrow' => 'Технологія',
    'field_heading' => 'Лінія підготовки сталі перед порошковим фарбуванням',
    'field_intro' => 'П’ять етапів, на кожному з яких у нас є препарат або обладнання. Натисніть етап, щоб побачити, чим його виконати.',
    'field_link' => $link('Детально про процес', '/chemistry#process'),
    'field_layout_mode' => 'compact',
    'field_line' => $libraryLine(),
    'field_background' => 'surface',
  ],
  ],
  ['product_rail', [
    'field_eyebrow' => 'Обладнання Gema',
    'field_heading' => 'Популярне обладнання',
    'field_source' => 'selected',
    'field_nodes' => $nodes('equipment', [
      'OptiFlex Pro B',
      'OptiFlex Pro F',
      'OptiFlex Pro C',
      'OptiFlex Pro Q',
      'OptiCenter OC07',
      'OptiSpray AP01',
      'Контролер MultiStar',
      'Маніпулятор ZA13',
    ]),
    'field_link' => $link('Увесь каталог', '/equipment-catalog'),
  ],
  ],
  ['product_rail', [
    'field_heading' => 'Запчастини Gema за артикулом',
    'field_source' => 'selected',
    'field_subsection' => 1,
    'field_nodes' => $nodes('spare_part', [
      'Плоскощільова форсунка NF27',
      'Шланг подачі порошку 10/15 мм',
      'Втулка інжектора PTFE для IG07',
      'Електрод електростатичного напилення',
    ]),
    'field_link' => $link('Усі запчастини', '/equipment-catalog?category=zapchastini'),
  ],
  ],
  ['text_media', [
    'field_eyebrow' => 'Власне виробництво',
    'field_heading' => 'Препарати ДХП виробляються в Дніпрі',
    'field_text' => 'Лінійки FLUTEC, FLUPASS, LOKOS, FLUSTRIP і STANDART — це рецептури Дніпрохімпрому. Тому ми підбираємо режими й сумісні препарати під ваш метал і обладнання.',
    'field_images' => array_filter([
      $media('flutec-659-bag.jpg', 'Мішок FLUTEC 659 для фосфатування, 20 кг, вироблено в Україні'),
      $media('degreasing-bath.jpg', 'Ванна знежирення на лінії підготовки'),
    ]),
    'field_image_side' => 'left',
    'field_features' => [
      $p('feature_item', [
        'field_feature_lead' => 'Технологічна підтримка.',
        'field_text' => 'Порадимо режими та послідовність ванн.',
      ]),
      $p('feature_item', [
        'field_feature_lead' => 'Сумісні системи.',
        'field_text' => 'Знежирювач, фосфат і пасивація, що працюють разом.',
      ]),
      $p('feature_item', [
        'field_feature_lead' => 'Фасування.',
        'field_text' => 'Мішки по 20 кг для порошкових препаратів.',
      ]),
      $p('feature_item', [
        'field_feature_lead' => 'Контроль ванн.',
        'field_text' => 'pH-метри та тестери якості води в каталозі.',
      ]),
    ],
    'field_button' => $link('Каталог хімії', '/chemistry'),
    'field_background' => 'dark',
  ],
  ],
  ['metal_tiles', [
    'field_eyebrow' => 'Хімія',
    'field_heading' => 'Препарати за металом і процесом',
    'field_intro' => 'З яким металом працюєте?',
    'field_link' => $link('Усі препарати', '/chemistry-catalog'),
    'field_nodes' => $nodes('chemical', [
      'FLUTEC 2100',
      'FLUTEC 659',
      'FLUTEC-NANO',
      'NO-RINSE',
      'BRIGHTZINC 15',
      'FLUSTRIP 5373',
    ]),
  ],
  ],
  [
    'paint_showcase',
    [
      'field_eyebrow' => 'Порошкові фарби',
      'field_heading' => 'Фарби Dniprohimprom за каталогом RAL',
      'field_intro' => 'Полімерне покриття для металевих виробів, для зовнішніх і внутрішніх робіт. Полімеризація 180–200°C, 10–15 хвилин, витрата 80–120 г/м².',
      'field_show_featured' => 1,
      'field_show_ral' => 1,
      'field_nodes' => $nodes('powder_paint', ['Чорна порошкова фарба']),
      'field_link' => $link('Підібрати колір', '/powder-paints'),
      'field_background' => 'surface',
    ],
  ],
  $cta('Не впевнені, який процес вам потрібен?', 'Опишіть метал, деталі й обсяги. Технолог ДХП запропонує препарати, режими та обладнання.', ['field_link' => $link('Отримати консультацію', '/contacts#request')]),
];
