<?php

/**
 * @file
 * Skipped when the pages already exist (content is never overwritten).
 */

if (preg_match('#^/node/\d+$#', \Drupal::service('path_alias.manager')->getPathByAlias('/home'))) {
  echo "Landing pages exist, skipping\n";
  return;
}
// Phase 6b: landing pages from the prototype, built from DHP inline blocks.
use Drupal\node\Entity\Node;

require __DIR__ . '/helpers.php';

$page = function (string $title, string $alias, array $blocks) use ($section, $recordUsage) {
  $existing = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
  if (preg_match('#^/node/(\d+)$#', $existing, $m)) {
    Node::load($m[1])?->delete();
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
  echo "$alias -> node/{$node->id()} (" . count($blocks) . " blocks)\n";
  return $node;
};

$home = $page('Головна', '/home', require __DIR__ . '/home.php');

$page('Обладнання Gema', '/gema-equipment', [
  ['hero', [
    'field_eyebrow' => 'Gema Switzerland GmbH',
    'field_heading' => 'Обладнання Gema для порошкового фарбування',
    'field_text' => 'Ручні установки OptiFlex Pro, пістолети й блоки керування, автоматичні системи, кабіни та оригінальні запчастини. Допоможемо обрати модель під ваші деталі, обсяги й частоту зміни кольору.',
    'field_link' => $link('Каталог обладнання', '/equipment-catalog'),
    'field_link_secondary' => $link('Запит ціни', '/contacts#request'),
  ],
  ],
  ['category_cards', ['field_heading' => 'Що шукаєте?', 'field_vocabulary' => 'equipment_category']],
  [
    'comparison',
    [
      'field_heading' => 'Яку OptiFlex Pro обрати',
      'field_intro' => 'Головна різниця між моделями — звідки установка забирає порошок. Від цього залежить швидкість зміни кольору і те, скільки порошку йде в роботу за зміну.',
      'field_tip' => 'Якщо змінюєте колір більше 3–4 разів на день, обирайте забір з коробки — B або Q.',
      'field_nodes' => $nodes('equipment', $comparisonModels()),
      'field_background' => 'surface',
    ],
  ],
  [
    'product_rail',
    [
      'field_heading' => 'OptiFlex Pro',
      'field_source' => 'popular_equipment',
      'field_link' => $link('Усі ручні установки', '/equipment-catalog?category=ruchni-ustanovki'),
    ],
  ],
  [
    'text_media',
    [
      'field_heading' => 'Автоматичні лінії Gema',
      'field_text' => 'Кабіни MagicCylinder з EquiFlow, порошкові центри OptiCenter, вертикальні маніпулятори серії ZA та системи керування. Допоможемо підібрати компоненти для вашої лінії.',
      'field_button' => $link('Автоматика в каталозі', '/equipment-catalog?category=avtomatika'),
      'field_background' => 'surface',
    ],
  ],
  [
    'product_rail',
    [
      'field_heading' => 'Оригінальні запчастини за артикулом',
      'field_intro' => 'Форсунки, втулки інжекторів, електроди й шланги для пістолетів OptiSelect і установок OptiFlex. Назвіть артикул — перевіримо наявність.',
      'field_source' => 'spare_parts',
      'field_link' => $link('Усі запчастини', '/equipment-catalog?category=zapchastini'),
    ],
  ],
  $cta('Потрібна консультація з вибору?', 'Опишіть деталі, обсяги й кабіну — порівняємо моделі та надішлемо пропозицію.'),
]);

$page('Хімія', '/chemistry', require __DIR__ . '/chemistry.php');

$page('Порошкові фарби', '/powder-paints', require __DIR__ . '/paints.php');

$page('Сервіс', '/service', [
  ['hero', [
    'field_eyebrow' => 'Обладнання Gema',
    'field_heading' => 'Сервіс, ремонт і налаштування обладнання Gema',
    'field_text' => 'Ремонтуємо ручні установки й пістолети, замінюємо зношені форсунки, втулки та електроди, допомагаємо налаштувати режими нанесення під ваші деталі й порошки.',
    'field_link' => $link('Залишити заявку на ремонт', '#service-request'),
    'field_link_secondary' => $link('Запчастини', '/equipment-catalog?category=zapchastini'),
    'field_background' => 'surface',
    'field_image' => $media('gema-gun.jpg', 'Ручний пістолет Gema OptiSelect'),
  ],
  ],
  ['service_cards', [
    'field_eyebrow' => 'Послуги',
    'field_heading' => 'Чим допомагаємо',
    'field_items' => [
      $service('wrench', 'Діагностика й ремонт', 'Ручні установки OptiFlex, пістолети OptiSelect, блоки керування OptiStar, інжектори OptiFlow.'),
      $service('parts', 'Заміна зношених деталей', 'Форсунки, втулки інжекторів PTFE, електроди, шланги подачі порошку за артикулом Gema.'),
      $service('sliders', 'Налаштування режимів', 'Подача порошку, повітря та заряду під ваші деталі, щоб знизити витрату й кількість проходів.'),
      $service('check', 'Підбір обладнання', 'Порівняємо моделі OptiFlex Pro під частоту зміни кольору, обсяги та кабіну.'),
      $service('search', 'Аудит лінії підготовки', 'Перевіримо послідовність ванн, температури й концентрації, порадимо препарати ДХП.'),
      $service('beaker', 'Контроль ванн', 'pH-метр AZ-86021 і тестер якості води AZ86031 для щоденного контролю розчинів.'),
    ],
  ],
  ],
  ['steps', [
    'field_eyebrow' => 'Як це працює',
    'field_heading' => 'Від заявки до повернення обладнання',
    'field_background' => 'surface',
    'field_items' => [
      $step('Заявка', 'Опишіть несправність, модель і, якщо є, серійний номер.'),
      $step('Діагностика', 'Визначаємо причину та потрібні запчастини.'),
      $step('Погодження', 'Узгоджуємо вартість і строки до початку робіт.'),
      $step('Ремонт і перевірка', 'Ремонтуємо, перевіряємо роботу й повертаємо обладнання.'),
    ],
  ],
  ],
  [
    'lead_form',
    [
      'field_eyebrow' => 'Заявка на сервіс',
      'field_heading' => 'Опишіть, що сталося',
      'field_text' => 'Вкажіть модель і симптоми: не заряджає, нерівна подача, зношена форсунка тощо.',
      'field_anchor' => 'service-request',
      'field_need' => 'service',
    ],
  ],
]);

$page('Про компанію', '/about', [
  ['hero', [
    'field_eyebrow' => 'Дніпрохімпром · ДХП',
    'field_heading' => 'Експерт з антикорозійного захисту та фарбувального обладнання',
    'field_text' => 'Наша спеціалізація охоплює повний цикл підготовки та покриття поверхонь: від препаратів власних рецептур — знежирення, пасивація, інгібітори — до впровадження обладнання для порошкового фарбування.',
    'field_images' => [
      $media('galvanic-line.jpg', 'Гальванічна лінія'),
      $media('phosphated-steel.jpg', 'Фосфатована сталева деталь'),
      $media('flutec-659-bag.jpg', 'Препарат FLUTEC 659'),
    ],
  ],
  ],
  ['card_grid', [
    'field_eyebrow' => 'Що ми робимо',
    'field_heading' => 'Чотири напрямки, одна система',
    'field_columns' => '2',
    'field_items' => [
      $card('Хімія власних рецептур', 'FLUTEC, FLUPASS, LOKOS, STANDART, FLUSTRIP: знежирення, фосфатування, активація, пасивація, зняття фарб.', '', '/chemistry'),
      $card('Гальванічні технології', 'Знежирення, травлення, цинкування, пасивація цинку, мідь-нікель-хром, анодування алюмінію.', '', '/chemistry-catalog?direction=galvanika'),
      $card('Обладнання Gema', 'Ручні установки OptiFlex Pro, компоненти, автоматичні системи, кабіни та запчастини.', '', '/gema-equipment'),
      $card('Порошкові фарби', 'Фарби Dniprohimprom за каталогом RAL і власний завод порошкових покриттів на етапі проєктування.', '', '/powder-paints'),
    ],
  ],
  ],
  ['locations', ['field_eyebrow' => 'Де ми', 'field_heading' => 'Дві локації', 'field_background' => 'surface']],
  $cta('Працюймо разом', 'Розкажіть про ваше виробництво. Запропонуємо препарати, обладнання й фарби, що працюють як одна система.', ['field_link' => $link('Отримати консультацію', '/contacts#request')]),
]);

$page('Контакти', '/contacts', [
  [
    'hero',
    [
      'field_heading' => 'Контакти',
      'field_text' => 'Зателефонуйте, напишіть у Viber чи Telegram або залиште заявку — підберемо препарати, обладнання чи запчастини.',
      'field_background' => 'surface',
    ],
  ],
  [
    'contacts',
    [
      'field_eyebrow' => 'Заявка',
      'field_heading' => 'Розкажіть про задачу',
      'field_text' => 'Метал, деталі, обсяги, модель обладнання або артикул — що знаєте.',
      'field_anchor' => 'request',
    ],
  ],
]);

\Drupal::configFactory()->getEditable('system.site')->set('page.front', '/node/' . $home->id())->save();
echo "Front page: /node/{$home->id()}\n";
