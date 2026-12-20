<?php

declare(strict_types=1);

namespace Drupal\dhp_site\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\dhp_site\SiteData;

/**
 * Admin-only demo of every dhp component with sample data (/dhp/styleguide).
 */
final class StyleguideController implements ContainerInjectionInterface {

  use AutowireTrait;

  public function __construct(
    private readonly SiteData $siteData,
  ) {}

  /**
   * Builds the page.
   *
   * @return array<string, mixed>
   *   Render array.
   */
  public function __invoke(): array {
    $contacts = $this->siteData->contacts(new CacheableMetadata());
    $metals = [
      ['symbol' => 'Fe', 'name' => 'Сталь'],
      ['symbol' => 'Al', 'name' => 'Алюміній'],
      ['symbol' => 'Zn', 'name' => 'Цинк'],
    ];
    $steps = [
      ['title' => 'Знежирення', 'text' => 'Нейтральний знежирювач, STANDART', 'meta' => '45–55°C', 'url' => '#'],
      ['title' => 'Промивка', 'text' => 'Контроль pH портативним pH-метром', 'meta' => 'вода', 'url' => '#'],
      [
        'title' => 'Фосфатування',
        'text' => 'FLUTEC 2100 або FLUTEC 659',
        'meta' => '0,4–1,0 г/м²',
        'url' => '#',
        'product' => 'FLUTEC 2100',
      ],
      ['title' => 'Пасивація', 'text' => 'NO-RINSE або FLUTEC-NANO', 'meta' => 'без промивки', 'url' => '#'],
      ['title' => 'Фарбування', 'text' => 'Обладнання Gema', 'meta' => '180–200°C', 'url' => '#'],
    ];

    $c = fn(string $id, array $props) => ['#type' => 'component', '#component' => 'dhp:' . $id, '#props' => $props];
    $grid = fn(string $cols, array $items) => [
      '#type' => 'container',
      '#attributes' => ['class' => ['grid', 'gap-4', ...explode(' ', $cols)]],
    ] + $items;

    $sections = [
      'hero' => $c('hero', [
        'eyebrow' => 'Хімія власних рецептур · обладнання Gema',
        'title' => 'Покриття тримається, коли метал підготовлено правильно',
        'lead' => 'Знежирення, фосфатування й пасивація від ДХП, гальванічні процеси, порошкові фарби та швейцарське обладнання Gema.',
        'primary' => ['title' => 'Підібрати процес', 'url' => '#'],
        'secondary' => ['title' => 'Обладнання Gema', 'url' => '#'],
        'stats' => [
          ['label' => 'Метали', 'value' => 'Fe · Al · Zn'],
          ['label' => 'Полімеризація', 'value' => '180–200°C'],
          ['label' => 'Фосфатний шар', 'value' => '0,4–1 г/м²'],
        ],
      ]),
    ];

    $blocks = [
      'section-heading' => $c('section-heading', [
        'eyebrow' => 'Напрямки',
        'title' => 'Усе для лінії фарбування з одних рук',
        'intro' => 'Вступний текст секції.',
        'link_title' => 'Усі напрямки',
        'link_url' => '#',
      ]),
      'direction-card' => $grid('sm:grid-cols-2 lg:grid-cols-4', [
        $c('direction-card', [
          'url' => '#',
          'title' => 'Обладнання Gema',
          'text' => 'Ручні установки OptiFlex, пістолети, автоматика',
          'footnote' => 'OptiFlex · OptiCenter · MagicCylinder',
          'count' => '25',
        ]),
        $c('direction-card', [
          'url' => '#',
          'title' => 'Хімія підготовки',
          'text' => 'Знежирення, фосфатування, пасивація',
          'footnote' => 'FLUTEC · FLUPASS · NEUTRAL',
          'image_fit' => 'cover',
        ]),
      ]),
      'product-card' => $grid('sm:grid-cols-2 lg:grid-cols-4', [
        $c('product-card', [
          'url' => '#',
          'title' => 'OptiFlex Pro B',
          'subtitle' => 'Ручна установка з вібростолом, забір з коробки',
          'origin' => 'Gema · CH',
          'badge' => 'Хіт',
          'specs' => [
            ['label' => 'Забір', 'value' => 'з коробки'],
            ['label' => 'Інжектор', 'value' => 'OptiFlow IG07'],
            ['label' => 'Пістолет', 'value' => 'OptiSelect Pro GM04'],
          ],
        ]),
        $c('product-card', [
          'url' => '#',
          'title' => 'OptiFlex Pro F',
          'subtitle' => 'Ручна установка з баком 50 л',
          'origin' => 'Gema · CH',
          'specs' => [['label' => 'Бак', 'value' => '50 л']],
        ]),
      ]),
      'part-card' => $grid('sm:grid-cols-2 lg:grid-cols-4', [
        $c('part-card', [
          'url' => '#',
          'title' => 'Плоскощільова форсунка NF27',
          'article' => '1010752',
          'type' => 'Форсунки',
          'compatibility' => 'Пістолети OptiSelect',
        ]),
        $c('part-card', [
          'url' => '#',
          'title' => 'Плоскощільова форсунка NF27',
          'article' => '1010752',
          'type' => 'Форсунки',
          'compatibility' => 'Пістолети OptiSelect',
          'variant' => 'tile',
        ]),
      ]),
      'chemical-card' => $grid('sm:grid-cols-2 lg:grid-cols-3', [
        $c('chemical-card', [
          'url' => '#',
          'code' => 'FLUTEC 2100',
          'process' => 'Фосфатування',
          'title' => 'Універсальний препарат для фосфатування',
          'text' => 'Очищення та аморфний фосфатний шар за одну стадію.',
          'metals' => $metals,
          'methods' => 'розпилення · занурення · вручну',
        ]),
      ]),
      'process-stepper (links)' => $c('process-stepper', ['steps' => $steps]),
      'process-stepper (position)' => $c('process-stepper', [
        'steps' => $steps,
        'variant' => 'position',
        'active' => 3,
        'label' => 'Місце в лінії підготовки',
      ]),
      'spec-strip' => $c('spec-strip', [
        'items' => [
          ['label' => 'Забір', 'value' => 'з коробки, вібростіл'],
          ['label' => 'Інжектор', 'value' => 'OptiFlow IG07'],
          ['label' => 'Пістолет', 'value' => 'OptiSelect Pro GM04'],
        ],
      ]),
      'spec-table' => $c('spec-table', [
        'caption' => 'Технічні характеристики',
        'rows' => [
          ['label' => 'Виробник', 'value' => 'Gema Switzerland GmbH'],
          ['label' => 'Робоча температура', 'value' => '30–70°C'],
          ['label' => 'Шар', 'value' => '0,4–1,0 г/м²'],
        ],
      ]),
      'callout' => $c('callout', ['text' => 'Якщо змінюєте колір більше 3–4 разів на день, обирайте забір з коробки.']),
      'faq' => $c('faq', [
        'items' => [
          [
            'question' => 'Як перевірити фосфатний шар?',
            'answer' => 'Візуально: синій або райдужний відтінок. Точно: зважуванням зразка.',
          ],
          ['question' => 'Яка робоча температура?', 'answer' => '30–70°C, оптимально 45–55°C.'],
        ],
      ]),
      'cta-band' => $c('cta-band', [
        'title' => 'Не впевнені, який процес вам потрібен?',
        'text' => 'Опишіть метал, деталі й обсяги. Технолог ДХП запропонує рішення.',
        'phone' => $contacts['main_phone'],
      ]),
      'location-card' => $grid('sm:grid-cols-2', array_map(fn($l) => $c('location-card', $l), $contacts['locations'])),
      'ral-chip' => $grid('grid-cols-2 sm:grid-cols-4 lg:grid-cols-8', [
        $c('ral-chip', ['code' => 'RAL 9016', 'name' => 'Транспортний білий', 'hex' => '#F1F0EA']),
        $c('ral-chip', ['code' => 'RAL 7016', 'name' => 'Антрацит', 'hex' => '#383E42']),
        $c('ral-chip', ['code' => 'RAL 3005', 'name' => 'Винно-червоний', 'hex' => '#5E2129']),
      ]),
      'paint-card' => $c('paint-card', [
        'title' => 'Чорна порошкова фарба',
        'ral' => 'RAL 9005',
        'finish' => 'муар',
        'hex' => '#0A0A0A',
        'bullets' => [['text' => 'Фактура: матове муар'], ['text' => 'Висока адгезія до металу']],
        'price' => '220',
      ]),
      'gallery' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['max-w-xl']],
        'g' => $c('gallery', ['images' => [], 'origin' => 'Gema · Швейцарія']),
      ],
      'copy-button' => $c('copy-button', ['value' => '1010752', 'label' => 'Скопіювати артикул']),
    ];

    $build = $sections;
    $build['tabs'] = $c('anchor-tabs', [
      'items' => array_map(fn($k) => [
        'title' => $k,
        'anchor' => 'sg-' . preg_replace('/\W+/', '-', $k),
      ], array_keys($blocks)),
    ]);
    $build['list'] = ['#type' => 'container', '#attributes' => ['class' => ['wrap', 'grid', 'gap-16', 'py-12']]];
    foreach ($blocks as $name => $element) {
      $build['list'][$name] = [
        '#type' => 'container',
        '#attributes' => ['id' => 'sg-' . preg_replace('/\W+/', '-', $name), 'class' => ['scroll-mt-40']],
        'label' => ['#markup' => '<p class="eyebrow mb-4 text-muted">dhp:' . $name . '</p>'],
        'component' => $element,
      ];
    }
    return $build;
  }

}
