<?php

/**
 * @file
 * Blocks of the «Порошкові фарби» page (/powder-paints), as in the prototype.
 */

// Used by 40_pages.php (new site) and 80_paints.php (rebuild).
// Popular RAL colours in the prototype's order.
$ral_ids = [];
$paints = \Drupal::entityTypeManager()->getStorage('node');
foreach (['9016', '7016', '8017', '9006', '3005', '5005', '6005', '1015'] as $code) {
  $ids = $paints->getQuery()->accessCheck(FALSE)->condition('type', 'powder_paint')->condition('field_ral_code', $code)->range(0, 1)->execute();
  $ral_ids = array_merge($ral_ids, array_values($ids));
}

return [
  ['hero', [
    'field_eyebrow' => 'Dniprohimprom',
    'field_heading' => 'Порошкові фарби за каталогом RAL',
    'field_background' => 'none',
    'field_text' => 'Високоякісне полімерне покриття для металевих виробів: стійкий захисний шар, що протистоїть механічним пошкодженням і корозії. Для зовнішніх і внутрішніх робіт.',
    'field_image' => $media('powder-paints.jpg', 'Пігменти порошкових фарб і зразки покриттів різних кольорів'),
  ],
  ],
  ['stat_strip', [
    'field_items' => [
      $stat('Полімеризація', '180–200°C', 'температура в печі'),
      $stat('Час запікання', '10–15 хв', 'при температурі полімеризації'),
      $stat('Витрата', '80–120 г/м²', 'залежно від товщини шару'),
      $stat('Застосування', 'зовні та всередині', 'металеві вироби'),
    ],
  ],
  ],
  ['paint_showcase', [
    'field_eyebrow' => 'Каталог',
    'field_heading' => 'Фарби з ціною',
    'field_show_featured' => 1,
    'field_show_ral' => 0,
    'field_label' => 'Під замовлення',
    'field_caption' => 'Потрібен інший колір?',
    'field_caption_text' => 'Назвіть код RAL, фактуру (глянець, мат, муар) та обсяг. Повідомимо ціну й строк.',
    'field_caption_link' => $link('Запитати колір', '/contacts#request'),
  ],
  ],
  ['paint_showcase', [
    'field_eyebrow' => 'Під замовлення',
    'field_heading' => 'Популярні кольори RAL',
    'field_intro' => 'Ціну на ці кольори уточнюйте в менеджера. Відтінок на екрані наближений — для точного підбору використовуйте фізичний віяло-каталог RAL.',
    'field_show_featured' => 0,
    'field_show_ral' => 1,
    'field_background' => 'surface',
    'field_nodes' => $ral_ids,
  ],
  ],
  ['text_media', [
    'field_eyebrow' => 'Власне виробництво',
    'field_heading' => 'Проєктуємо власний завод порошкових фарб',
    'field_text' => 'Завод з виробництва порошкових покриттів Дніпрохімпрому вже на етапі проєктування. Майбутнє фарбування ми бачимо у власних розробках.',
    'field_caption' => 'Фарба тримається на підготовленому металі',
    'field_caption_text' => 'Перед фарбуванням сталі — знежирення та фосфатування FLUTEC 2100 або FLUTEC 659.',
    'field_caption_link' => $link('Лінія підготовки', '/chemistry#process'),
  ],
  ],
  $cta('Підберемо фарбу й підготовку разом', 'Опишіть виріб і умови експлуатації. Запропонуємо колір, фактуру та препарати для підготовки.', ['field_link' => $link('Отримати консультацію', '/contacts#request')]),
];
