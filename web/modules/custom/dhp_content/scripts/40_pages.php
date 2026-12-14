<?php
// Skipped when the pages already exist (content is never overwritten).
if (preg_match('#^/node/\d+$#', \Drupal::service('path_alias.manager')->getPathByAlias('/golovna'))) {
  echo "Landing pages exist, skipping\n";
  return;
}
// Phase 6b: landing pages from the prototype, built from DHP inline blocks.
use Drupal\block_content\Entity\BlockContent;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;

$uuid = \Drupal::service('uuid');
$p = fn(string $type, array $v) => Paragraph::create(['type' => $type] + $v);
$stat = fn(string $label, string $value) => $p('stat_item', ['field_label' => $label, 'field_value' => $value]);
$link = fn(string $title, string $path) => ['uri' => 'internal:' . $path, 'title' => $title];
$card = fn(string $title, string $text, string $tags, string $path) => $p('card_item', ['field_title' => $title, 'field_text' => $text, 'field_tags' => array_values(array_filter(array_map('trim', explode('·', $tags)))), 'field_link' => ['uri' => 'internal:' . $path]]);
$faq = fn(string $q, string $a) => $p('faq_item', ['field_question' => $q, 'field_answer' => $a]);
$service = fn(string $icon, string $title, string $text) => $p('service_item', ['field_icon' => $icon, 'field_title' => $title, 'field_text' => $text]);
$step = fn(string $title, string $text) => $p('step_item', ['field_title' => $title, 'field_text' => $text]);
$cta = fn(string $h, string $t, array $extra = []) => ['cta_band', ['field_heading' => $h, 'field_text' => $t, 'field_show_phone' => 1] + $extra];

$page = function (string $title, string $alias, array $blocks) use ($uuid) {
  $existing = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
  if (preg_match('#^/node/(\d+)$#', $existing, $m)) {
    Node::load($m[1])?->delete();
  }
  $section = new Section('dxp_one_col', ['label' => '', 'background' => 'none', 'width' => 'full', 'spacing' => 'none']);
  foreach ($blocks as $weight => [$type, $values]) {
    $block = BlockContent::create(['type' => $type, 'info' => $values['field_heading'] ?? $type, 'reusable' => FALSE] + $values);
    $component = new SectionComponent($uuid->generate(), 'content', [
      'id' => "inline_block:$type",
      'label' => mb_substr($values['field_heading'] ?? $type, 0, 120),
      'label_display' => '0',
      'provider' => 'layout_builder',
      'view_mode' => 'full',
      'block_serialized' => serialize($block),
      'context_mapping' => [],
    ]);
    $component->setWeight($weight);
    $section->appendComponent($component);
  }
  $node = Node::create(['type' => 'landing_page', 'title' => $title, 'status' => 1, 'path' => ['alias' => $alias, 'pathauto' => 0], 'layout_builder__layout' => [['section' => $section]]]);
  $node->save();
  // Blocks were saved before the node had an ID: record the owner again.
  foreach ($node->get('layout_builder__layout')->getSection(0)->getComponents() as $c) {
    $rid = $c->get('configuration')['block_revision_id'] ?? NULL;
    if ($rid && ($block = \Drupal::entityTypeManager()->getStorage('block_content')->loadRevision($rid))) {
      \Drupal::service('inline_block.usage')->addUsage($block->id(), $node);
    }
  }
  echo "$alias -> node/{$node->id()} (" . count($blocks) . " blocks)\n";
  return $node;
};

$home = $page('Головна', '/golovna', [
  ['hero', ['field_eyebrow' => 'Хімія власних рецептур · обладнання Gema', 'field_heading' => 'Покриття тримається, коли метал підготовлено правильно',
    'field_text' => 'Знежирення, фосфатування й пасивація від ДХП, гальванічні процеси, порошкові фарби та швейцарське обладнання Gema для нанесення. Підбираємо процес під ваш метал і вашу лінію.',
    'field_link' => $link('Підібрати хімію', '/katalog-khimiyi'), 'field_link_secondary' => $link('Обладнання Gema', '/obladnannya-gema'),
    'field_stats' => [$stat('Метали', 'Fe · Al · Zn'), $stat('Полімеризація', '180–200°C'), $stat('Фосфатний шар', '0,4–1 г/м²')]]],
  ['card_grid', ['field_heading' => 'Усе для лінії фарбування з одних рук', 'field_columns' => '4', 'field_items' => [
    $card('Обладнання Gema', 'Ручні установки OptiFlex, пістолети, автоматика, кабіни та запчастини', 'OptiFlex · OptiCenter · MagicCylinder', '/obladnannya-gema'),
    $card('Хімія підготовки', 'Знежирення, фосфатування, активація та пасивація перед фарбуванням', 'FLUTEC · FLUPASS · STANDART', '/katalog-khimiyi?direction=pidhotovka'),
    $card('Гальваніка', 'Цинкування, пасивація цинку, мідь-нікель-хром, анодування', 'LOKOS · BRIGHTZINC · BLUTONE', '/katalog-khimiyi?direction=galvanika'),
    $card('Порошкові фарби', 'Фарби власного виробництва за каталогом RAL', 'RAL 9005 муар · 220 грн/кг', '/poroshkovi-farby'),
  ]]],
  ['process_line', ['field_heading' => 'Лінія підготовки сталі перед порошковим фарбуванням', 'field_intro' => 'П’ять етапів, на кожному з яких у нас є препарат або обладнання. Натисніть етап, щоб побачити, чим його виконати.', 'field_show_products' => 1, 'field_background' => 'surface']],
  ['product_rail', ['field_heading' => 'Популярне обладнання', 'field_source' => 'popular_equipment', 'field_link' => $link('Весь каталог', '/katalog-obladnannya')]],
  ['product_rail', ['field_heading' => 'Запчастини Gema за артикулом', 'field_source' => 'spare_parts', 'field_link' => $link('Усі запчастини', '/katalog-obladnannya?category=zapchastyny'), 'field_background' => 'surface']],
  ['text_media', ['field_heading' => 'Препарати ДХП виробляються в Дніпрі', 'field_text' => 'Лінійки FLUTEC, FLUPASS, LOKOS, FLUSTRIP і STANDART — це рецептури Дніпрохімпрому. Тому ми підбираємо режими й сумісні препарати під ваш метал і обладнання.',
    'field_features' => [
      $p('feature_item', ['field_feature_lead' => 'Технологічна підтримка.', 'field_text' => 'Порадимо режими та послідовність ванн.']),
      $p('feature_item', ['field_feature_lead' => 'Сумісні системи.', 'field_text' => 'Знежирювач, фосфат і пасивація, що працюють разом.']),
      $p('feature_item', ['field_feature_lead' => 'Фасування.', 'field_text' => 'Мішки по 20 кг для порошкових препаратів.']),
      $p('feature_item', ['field_feature_lead' => 'Контроль ванн.', 'field_text' => 'pH-метри та тестери якості води в каталозі.']),
    ]]],
  ['metal_tiles', ['field_heading' => 'Препарати за металом і процесом', 'field_intro' => 'З яким металом працюєте?', 'field_background' => 'surface']],
  ['product_rail', ['field_heading' => 'Хімія ДХП', 'field_source' => 'chemistry', 'field_link' => $link('Каталог хімії', '/katalog-khimiyi')]],
  ['paint_showcase', ['field_heading' => 'Фарби Dniprohimprom за каталогом RAL', 'field_intro' => 'Полімерне покриття для металевих виробів, для зовнішніх і внутрішніх робіт. Полімеризація 180–200°C, 10–15 хвилин, витрата 80–120 г/м².', 'field_show_featured' => 1, 'field_show_ral' => 0, 'field_link' => $link('Усі фарби', '/poroshkovi-farby'), 'field_background' => 'surface']],
  $cta('Не впевнені, який процес вам потрібен?', 'Опишіть метал, деталі й обсяги. Технолог ДХП запропонує препарати, режими та обладнання.'),
]);

$page('Обладнання Gema', '/obladnannya-gema', [
  ['hero', ['field_eyebrow' => 'Gema Switzerland GmbH', 'field_heading' => 'Обладнання Gema для порошкового фарбування',
    'field_text' => 'Ручні установки OptiFlex Pro, пістолети й блоки керування, автоматичні системи, кабіни та оригінальні запчастини. Допоможемо обрати модель під ваші деталі, обсяги й частоту зміни кольору.',
    'field_link' => $link('Каталог обладнання', '/katalog-obladnannya'), 'field_link_secondary' => $link('Запит ціни', '/kontakty#zayavka')]],
  ['category_cards', ['field_heading' => 'Що шукаєте?', 'field_vocabulary' => 'equipment_category']],
  ['comparison', ['field_heading' => 'Яку OptiFlex Pro обрати', 'field_intro' => 'Головна різниця між моделями — звідки установка забирає порошок. Від цього залежить швидкість зміни кольору і те, скільки порошку йде в роботу за зміну.', 'field_tip' => 'Якщо змінюєте колір більше 3–4 разів на день, обирайте забір з коробки — B або Q.', 'field_background' => 'surface']],
  ['product_rail', ['field_heading' => 'OptiFlex Pro', 'field_source' => 'popular_equipment', 'field_link' => $link('Усі ручні установки', '/katalog-obladnannya?category=ruchni-ustanovky')]],
  ['text_media', ['field_heading' => 'Автоматичні лінії Gema', 'field_text' => 'Кабіни MagicCylinder з EquiFlow, порошкові центри OptiCenter, вертикальні маніпулятори серії ZA та системи керування. Допоможемо підібрати компоненти для вашої лінії.', 'field_button' => $link('Автоматика в каталозі', '/katalog-obladnannya?category=avtomatyka'), 'field_background' => 'surface']],
  ['product_rail', ['field_heading' => 'Оригінальні запчастини за артикулом', 'field_intro' => 'Форсунки, втулки інжекторів, електроди й шланги для пістолетів OptiSelect і установок OptiFlex. Назвіть артикул — перевіримо наявність.', 'field_source' => 'spare_parts', 'field_link' => $link('Усі запчастини', '/katalog-obladnannya?category=zapchastyny')]],
  $cta('Потрібна консультація з вибору?', 'Опишіть деталі, обсяги й кабіну — порівняємо моделі та надішлемо пропозицію.'),
]);

$page('Хімія', '/khimiya', [
  ['hero', ['field_eyebrow' => 'Власні рецептури ДХП', 'field_heading' => 'Хімія для підготовки поверхні металу',
    'field_text' => 'Препарати для знежирення, фосфатування, активації й пасивації перед фарбуванням, гальванічні процеси, підготовка до гарячого цинкування та зняття фарб.',
    'field_link' => $link('Каталог хімії', '/katalog-khimiyi'), 'field_link_secondary' => $link('Запитати технолога', '/kontakty#zayavka')]],
  ['category_cards', ['field_heading' => 'Оберіть задачу', 'field_vocabulary' => 'chem_direction']],
  ['process_line', ['field_heading' => 'Лінія підготовки сталі перед порошковим фарбуванням', 'field_intro' => 'Типова послідовність для сталевих деталей. Для алюмінію та оцинковки набір ванн інший — підкажемо під ваш метал.', 'field_show_products' => 1, 'field_background' => 'surface']],
  ['callout', ['field_label' => 'Порада технолога', 'field_text' => 'Між хімічними ваннами — промивка водою. Контролюйте pH та якість води портативними приладами з нашого каталогу: pH-метр AZ-86021, тестер AZ86031.']],
  ['metal_tiles', ['field_heading' => 'Препарати за металом']],
  ['faq', ['field_heading' => 'Часті питання технологів', 'field_background' => 'surface', 'field_items' => [
    $faq('Як перевірити якість фосфатного шару?', 'Після обробки FLUTEC 2100 поверхня заліза набуває синього, фіолетового або райдужного відтінку. Рівні райдужні переливи — ознака щільного шару. Якщо колір нерівномірний, перевірте концентрацію добавок.'),
    $faq('Яка температура потрібна для фосфатування?', 'FLUTEC 2100 працює від 30 до 70°C, оптимальний результат дає 45–55°C.'),
    $faq('Що робити із сильними масляними забрудненнями?', 'Додайте попередню стадію знежирення препаратами серії LOKOS перед фосфатуванням.'),
    $faq('Чи можна обробляти великі вироби без ванни?', 'Так. FLUTEC 2100 можна наносити вручну губкою або ганчіркою — це зручно для великогабаритних конструкцій.'),
  ]]],
  $cta('Не впевнені, який процес вам потрібен?', 'Опишіть метал, деталі й обсяги. Технолог ДХП запропонує препарати, режими та обладнання.'),
]);

$page('Порошкові фарби', '/poroshkovi-farby', [
  ['hero', ['field_eyebrow' => 'Dniprohimprom', 'field_heading' => 'Порошкові фарби за каталогом RAL',
    'field_text' => 'Високоякісне полімерне покриття для металевих виробів: стійкий захисний шар, що протистоїть механічним пошкодженням і корозії. Для зовнішніх і внутрішніх робіт.',
    'field_link' => $link('Запитати ціну', '/kontakty#zayavka')]],
  ['stat_strip', ['field_items' => [$stat('Полімеризація', '180–200°C'), $stat('Час запікання', '10–15 хв'), $stat('Витрата', '80–120 г/м²'), $stat('Застосування', 'зовні та всередині')]]],
  ['paint_showcase', ['field_heading' => 'Фарби з ціною', 'field_show_featured' => 1, 'field_show_ral' => 0]],
  ['paint_showcase', ['field_heading' => 'Популярні кольори RAL', 'field_intro' => 'Ціну на ці кольори уточнюйте в менеджера. Відтінок на екрані наближений — для точного підбору використовуйте фізичний віяло-каталог RAL.', 'field_show_featured' => 0, 'field_show_ral' => 1, 'field_background' => 'surface']],
  ['text_media', ['field_heading' => 'Проєктуємо власний завод порошкових фарб', 'field_text' => 'Завод з виробництва порошкових покриттів Дніпрохімпрому вже на етапі проєктування. Майбутнє фарбування ми бачимо у власних розробках.']],
  ['callout', ['field_label' => 'Фарба тримається на підготовленому металі', 'field_text' => 'Перед фарбуванням сталі — знежирення та фосфатування FLUTEC 2100 або FLUTEC 659.']],
  $cta('Підберемо фарбу й підготовку разом', 'Опишіть виріб і умови експлуатації. Запропонуємо колір, фактуру та препарати для підготовки.'),
]);

$page('Сервіс', '/servis', [
  ['hero', ['field_eyebrow' => 'Обладнання Gema', 'field_heading' => 'Сервіс, ремонт і налаштування обладнання Gema',
    'field_text' => 'Ремонтуємо ручні установки й пістолети, замінюємо зношені форсунки, втулки та електроди, допомагаємо налаштувати режими нанесення під ваші деталі й порошки.',
    'field_link' => $link('Заявка на сервіс', '#zayavka-servis')]],
  ['service_cards', ['field_heading' => 'Чим допомагаємо', 'field_items' => [
    $service('wrench', 'Діагностика й ремонт', 'Ручні установки OptiFlex, пістолети OptiSelect, блоки керування OptiStar, інжектори OptiFlow.'),
    $service('parts', 'Заміна зношених деталей', 'Форсунки, втулки інжекторів PTFE, електроди, шланги подачі порошку за артикулом Gema.'),
    $service('sliders', 'Налаштування режимів', 'Подача порошку, повітря та заряду під ваші деталі, щоб знизити витрату й кількість проходів.'),
    $service('check', 'Підбір обладнання', 'Порівняємо моделі OptiFlex Pro під частоту зміни кольору, обсяги та кабіну.'),
    $service('search', 'Аудит лінії підготовки', 'Перевіримо послідовність ванн, температури й концентрації, порадимо препарати ДХП.'),
    $service('beaker', 'Контроль ванн', 'pH-метр AZ-86021 і тестер якості води AZ86031 для щоденного контролю розчинів.'),
  ]]],
  ['steps', ['field_heading' => 'Від заявки до повернення обладнання', 'field_background' => 'surface', 'field_items' => [
    $step('Заявка', 'Опишіть несправність, модель і, якщо є, серійний номер.'),
    $step('Діагностика', 'Визначаємо причину та потрібні запчастини.'),
    $step('Погодження', 'Узгоджуємо вартість і строки до початку робіт.'),
    $step('Ремонт і перевірка', 'Ремонтуємо, перевіряємо роботу й повертаємо обладнання.'),
  ]]],
  ['lead_form', ['field_heading' => 'Опишіть, що сталося', 'field_text' => 'Вкажіть модель і симптоми: не заряджає, нерівна подача, зношена форсунка тощо.', 'field_anchor' => 'zayavka-servis', 'field_need' => 'service']],
]);

$page('Про компанію', '/pro-kompaniyu', [
  ['hero', ['field_eyebrow' => 'Дніпрохімпром · ДХП', 'field_heading' => 'Експерт з антикорозійного захисту та фарбувального обладнання',
    'field_text' => 'Наша спеціалізація охоплює повний цикл підготовки та покриття поверхонь: від препаратів власних рецептур — знежирення, пасивація, інгібітори — до впровадження обладнання для порошкового фарбування.',
    'field_link' => $link('Контакти', '/kontakty')]],
  ['card_grid', ['field_heading' => 'Чотири напрямки, одна система', 'field_columns' => '4', 'field_items' => [
    $card('Хімія власних рецептур', 'FLUTEC, FLUPASS, LOKOS, STANDART, FLUSTRIP: знежирення, фосфатування, активація, пасивація, зняття фарб.', '', '/khimiya'),
    $card('Гальванічні технології', 'Знежирення, травлення, цинкування, пасивація цинку, мідь-нікель-хром, анодування алюмінію.', '', '/katalog-khimiyi?direction=galvanika'),
    $card('Обладнання Gema', 'Ручні установки OptiFlex Pro, компоненти, автоматичні системи, кабіни та запчастини.', '', '/obladnannya-gema'),
    $card('Порошкові фарби', 'Фарби Dniprohimprom за каталогом RAL і власний завод порошкових покриттів на етапі проєктування.', '', '/poroshkovi-farby'),
  ]]],
  ['locations', ['field_heading' => 'Дві локації', 'field_background' => 'surface']],
  $cta('Працюймо разом', 'Розкажіть про ваше виробництво. Запропонуємо препарати, обладнання й фарби, що працюють як одна система.'),
]);

$page('Контакти', '/kontakty', [
  ['hero', ['field_heading' => 'Контакти', 'field_text' => 'Зателефонуйте, напишіть у Viber чи Telegram або залиште заявку — підберемо препарати, обладнання чи запчастини.']],
  ['contacts', []],
  ['locations', ['field_heading' => 'Адреси', 'field_background' => 'surface']],
  ['lead_form', ['field_heading' => 'Розкажіть про задачу', 'field_text' => 'Метал, деталі, обсяги, модель обладнання або артикул — що знаєте.', 'field_anchor' => 'zayavka']],
]);

\Drupal::configFactory()->getEditable('system.site')->set('page.front', '/node/' . $home->id())->save();
echo "Front page: /node/{$home->id()}\n";
