<?php

/**
 * Phase 2b: site name, main and footer menus (prototype structure), blocks.
 *
 * Links point to the planned paths; pages are created in later phases.
 * Catalog filter query parameters (?category=, ?direction=) are wired up in
 * Phase 5.
 */

use Drupal\block\Entity\Block;
use Drupal\menu_link_content\Entity\MenuLinkContent;

// Branding.
\Drupal::configFactory()->getEditable('system.site')
  ->set('name', 'Дніпрохімпром')
  ->set('slogan', 'Підготовка поверхні · Gema')
  ->save();
echo "Site name and slogan set\n";

// The core "Головна" link is not part of the design.
\Drupal::service('plugin.manager.menu.link')->updateDefinition('standard.front_page', ['enabled' => FALSE]);

$storage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
if ($storage->loadByProperties(['menu_name' => 'main']) || $storage->loadByProperties(['menu_name' => 'footer'])) {
  echo "Menus already have custom links, skipping menu creation\n";
}
else {
  $link = function (string $menu, string $title, string $uri, int $weight, ?string $parent = NULL, array $extra = []) {
    $values = [
      'menu_name' => $menu,
      'title' => $title,
      'link' => ['uri' => $uri],
      'weight' => $weight,
      'expanded' => TRUE,
    ] + $extra;
    if ($parent) {
      $values['parent'] = $parent;
    }
    $entity = MenuLinkContent::create($values);
    $entity->save();
    return $entity->getPluginId();
  };

  // Main menu.
  $gema = $link('main', 'Обладнання Gema', 'internal:/obladnannya-gema', 0, NULL, [
    'dhp_overview_label' => 'Усе обладнання',
    'dhp_promo_eyebrow' => 'Gema · Швейцарія',
    'dhp_promo_title' => 'Не знаєте, яку установку обрати?',
    'dhp_promo_link' => ['uri' => 'internal:/obladnannya-gema#pidbir', 'title' => 'Порівняти моделі OptiFlex'],
  ]);
  $equipment = [
    ['Ручні установки', 'ruchni-ustanovky', 'OptiFlex Pro: забір з коробки, з бака, настінні та лабораторні версії'],
    ['Компоненти', 'komponenty', 'Пістолети OptiSelect, блоки керування OptiStar, інжектори OptiFlow'],
    ['Автоматика', 'avtomatyka', 'Маніпулятори, порошкові центри OptiCenter, системи керування'],
    ['Кабіни', 'kabiny', 'Ручні кабіни та автоматичні MagicCylinder з EquiFlow'],
    ['Запчастини', 'zapchastyny', 'Форсунки, втулки, електроди, шланги — за артикулом Gema'],
  ];
  foreach ($equipment as $i => [$title, $slug, $description]) {
    $link('main', $title, 'internal:/katalog-obladnannya?category=' . $slug, $i, $gema, ['description' => $description]);
  }

  $chem = $link('main', 'Хімія', 'internal:/khimiya', 1, NULL, [
    'dhp_overview_label' => 'Огляд і процес',
    'dhp_promo_link' => ['uri' => 'internal:/khimiya#process', 'title' => 'Лінія підготовки сталі крок за кроком'],
  ]);
  $directions = [
    ['Підготовка під фарбування', 'pidhotovka', 'Знежирення, фосфатування, активація та пасивація перед порошковим чи рідким фарбуванням'],
    ['Гальваніка', 'galvanika', 'Знежирення, травлення, цинкування, пасивація цинку, мідь-нікель-хром, анодування'],
    ['Перед гарячим цинкуванням', 'garyachyi-tsynk', 'Кислі знежирювачі, інгібітори травлення, антивипаровувачі'],
    ['Зняття фарб', 'znyattya-farb', 'Змивки для підвісок, браку та автомобільних дисків'],
  ];
  foreach ($directions as $i => [$title, $slug, $description]) {
    $link('main', $title, 'internal:/katalog-khimiyi?direction=' . $slug, $i, $chem, ['description' => $description]);
  }

  $link('main', 'Порошкові фарби', 'internal:/poroshkovi-farby', 2);
  $link('main', 'Сервіс', 'internal:/servis', 3);
  $link('main', 'Про нас', 'internal:/pro-kompaniyu', 4);
  $link('main', 'Контакти', 'internal:/kontakty', 5);

  // Footer menu: top-level items are column headings.
  $catalog = $link('footer', 'Каталог', 'route:<nolink>', 0);
  foreach ([
    ['Обладнання Gema', 'internal:/obladnannya-gema'],
    ['Хімія підготовки', 'internal:/khimiya'],
    ['Гальваніка', 'internal:/katalog-khimiyi?direction=galvanika'],
    ['Порошкові фарби', 'internal:/poroshkovi-farby'],
    ['Запчастини Gema', 'internal:/katalog-obladnannya?category=zapchastyny'],
  ] as $i => [$title, $uri]) {
    $link('footer', $title, $uri, $i, $catalog);
  }
  $company = $link('footer', 'Компанія', 'route:<nolink>', 1);
  foreach ([
    ['Про нас', 'internal:/pro-kompaniyu'],
    ['Сервіс і ремонт', 'internal:/servis'],
    ['Контакти', 'internal:/kontakty'],
  ] as $i => [$title, $uri]) {
    $link('footer', $title, $uri, $i, $company);
  }
  echo "Main and footer menus created\n";
}

// Blocks.
foreach ([
  'dxp_site_header' => ['dhp_site_header', 'header', 'DHP: шапка сайту'],
  'dxp_site_footer' => ['dhp_site_footer', 'footer', 'DHP: підвал сайту'],
] as $id => [$plugin, $region, $label]) {
  if (!Block::load($id)) {
    Block::create([
      'id' => $id,
      'theme' => 'dxp',
      'plugin' => $plugin,
      'region' => $region,
      'weight' => 0,
      'settings' => ['id' => $plugin, 'label' => $label, 'label_display' => '0', 'provider' => 'dhp_site'],
      'visibility' => [],
    ])->save();
    echo "Placed $id in $region\n";
  }
}
