<?php

/**
 * @file
 * Blocks of the «Хімія» page (/chemistry), as in the prototype.
 */

// Used by 40_pages.php (new site) and 90_chemistry.php (rebuild).
return [
  ['hero', [
    'field_eyebrow' => 'Власні рецептури ДХП',
    'field_heading' => 'Хімія для підготовки поверхні металу',
    'field_text' => 'Препарати для знежирення, фосфатування, активації й пасивації перед фарбуванням, гальванічні процеси, підготовка до гарячого цинкування та зняття фарб.',
    'field_link' => $link('Процес крок за кроком', '/chemistry#process'),
    'field_link_secondary' => $link('Каталог препаратів', '/chemistry-catalog'),
    'field_image' => $media('phosphated-panels.jpg', 'Фосфатовані сталеві панелі'),
    'field_image_position' => 'background',
  ],
  ],
  [
    'category_cards',
    ['field_eyebrow' => 'Напрямки', 'field_heading' => 'Оберіть задачу', 'field_vocabulary' => 'chem_direction'],
  ],
  // The library line (shared with the homepage), shown in detail.
  ['@library', $libraryLine(), 'detailed'],
  ['metal_tiles', ['field_eyebrow' => 'Метал', 'field_heading' => 'Препарати за металом']],
  ['faq', [
    'field_eyebrow' => 'Питання',
    'field_heading' => 'Часті питання технологів',
    'field_background' => 'surface',
    'field_items' => [
      $faq('Як перевірити якість фосфатного шару?', 'Після обробки FLUTEC 2100 поверхня заліза набуває синього, фіолетового або райдужного відтінку. Рівні райдужні переливи — ознака щільного шару. Якщо колір нерівномірний, перевірте концентрацію добавок STANDART.'),
      $faq('Яка температура потрібна для фосфатування?', 'FLUTEC 2100 працює від 30 до 70°C, оптимальний результат дає 45–55°C.'),
      $faq('Що робити із сильними масляними забрудненнями?', 'Додайте попередню стадію знежирення препаратами серії LOKOS перед фосфатуванням.'),
      $faq('Чи можна обробляти великі вироби без ванни?', 'Так. FLUTEC 2100 можна наносити вручну губкою або ганчіркою — це зручно для великогабаритних конструкцій.'),
    ],
  ],
  ],
  $cta('Не впевнені, який процес вам потрібен?', 'Опишіть метал, деталі й обсяги. Технолог ДХП запропонує препарати, режими та обладнання.', ['field_link' => $link('Отримати консультацію', '/contacts#request')]),
];
