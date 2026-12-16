<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\dhp_catalog\ProductData;
use Drupal\dhp_leads\Form\LeadForm;
use Drupal\dhp_site\SiteData;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * One section of a product page, rendered with the dxp components.
 *
 * Used in the Layout Builder default layouts of equipment, chemical and
 * spare_part. Empty sections render nothing.
 */
#[Block(
  id: 'dhp_product_section',
  admin_label: new TranslatableMarkup('DHP: розділ товару'),
  category: new TranslatableMarkup('DHP'),
  context_definitions: [
    'node' => new EntityContextDefinition('entity:node', new TranslatableMarkup('Товар')),
  ],
)]
final class ProductSectionBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public const SECTIONS = [
    'hero' => 'Верх сторінки (фото, назва, характеристики, кнопки)',
    'tabs' => 'Навігація по розділах',
    'line' => 'Місце в лінії підготовки (хімія)',
    'body' => 'Опис',
    'specs' => 'Характеристики / параметри',
    'related' => 'Пов’язані товари',
    'cta' => 'Запит ціни',
  ];

  /**
   * {@inheritdoc}
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, protected readonly ProductData $products, protected readonly SiteData $siteData, protected readonly FormBuilderInterface $formBuilder) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get(ProductData::class), $container->get(SiteData::class), $container->get('form_builder'));
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return ['section' => 'hero'];
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $form['section'] = [
      '#type' => 'select',
      '#title' => $this->t('Розділ'),
      '#options' => self::SECTIONS,
      '#default_value' => $this->configuration['section'],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['section'] = $form_state->getValue('section');
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $node = $this->getContextValue('node');
    if (!$node instanceof NodeInterface) {
      return [];
    }
    $cache = CacheableMetadata::createFromObject($node);
    $build = $this->buildSection($node, $cache);
    $cache->applyTo($build);
    return $build;
  }

  /**
   * Builds the configured section.
   *
   * @return array<string|int, mixed>
   *   Render array (empty when there is nothing to show).
   */
  private function buildSection(NodeInterface $node, CacheableMetadata $cache): array {
    $c = fn(string $id, array $props, array $slots = []) => [
      '#type' => 'component',
      '#component' => $id,
      '#props' => $props,
      '#slots' => $slots,
    ];
    switch ($this->configuration['section']) {
      case 'hero':
        return $c('dxp:product-hero', $this->products->hero($node, $cache));

      case 'tabs':
        // Spare part and chemical pages, as in the prototype: no section tabs.
        if ($this->compact($node) || $this->chemical($node) || $this->paint($node)) {
          return [];
        }
        return $c('dxp:anchor-tabs', ['items' => $this->products->tabs($node, $cache)]);

      case 'line':
        $line = $this->products->linePosition($node, $cache);
        return $line ? $c('dxp:product-section', ['id' => 'liniya', 'band' => $this->chemical($node) ? 'top' : NULL], ['content' => $c('dxp:process-stepper', $line)]) : [];

      case 'body':
        $body = $this->products->body($node, $cache);
        $body_section = $body ? $c('dxp:product-section', [
          'id' => 'description',
          'title' => 'Опис',
          'inline' => $this->twoCol($node) || $this->chemical($node),
        ], ['content' => $c('dxp:product-body', $body)]) : [];
        if ($this->chemical($node)) {
          // Chemical: description beside the process parameters.
          $rows = $this->products->specs($node, $cache, TRUE);
          if (!$body_section && !$rows) {
            return [];
          }
          return $c('dxp:product-main', [
            'aside_title' => 'Параметри процесу',
            'aside_note' => 'Точні концентрації залежать від обладнання й води. Технолог підбере режим під вашу лінію.',
            'wide_aside' => TRUE,
          ], array_filter([
            'content' => $body_section ?: NULL,
            'aside' => $rows ? $c('dxp:spec-table', ['rows' => $rows, 'caption' => 'Параметри процесу']) : NULL,
          ]));
        }
        if (!$this->twoCol($node)) {
          return $body_section;
        }
        // Equipment: description, specs and compatible parts beside a sticky
        // consultation card.
        $contacts = $this->siteData->contacts($cache);
        $main = ['body' => $body_section, 'specs' => $this->specsSection($node, $cache, TRUE)];
        $related = ProductData::relatedFields($node->bundle());
        $first = array_key_first($related);
        $main['parts'] = $first ? $this->relatedSection($node, $first, $related[$first], $cache, TRUE) : [];
        // Empty sections are not render arrays: SDC rejects them in a slot.
        $main = array_filter($main);
        if (!$main) {
          return [];
        }
        return $c('dxp:product-main', [
          'aside_title' => (string) $this->t('Підберемо комплектацію @name під вашу дільницю', ['@name' => $node->label()]),
          'phone' => $contacts['main_phone'],
          'messengers' => implode(' · ', array_filter([
            $contacts['viber'] ? 'Viber' : '',
            $contacts['telegram'] ? 'Telegram' : '',
          ])),
        ], ['content' => $main]);

      case 'specs':
        // Equipment: in the main column; spare part: in the hero.
        return $this->twoCol($node) || $this->compact($node) || $this->chemical($node) ? [] : $this->specsSection($node, $cache, FALSE);

      case 'related':
        $build = [];
        $fields = ProductData::relatedFields($node->bundle());
        if ($this->twoCol($node)) {
          // The first one is in the main column.
          array_shift($fields);
        }
        foreach ($fields as $field => $info) {
          $build[$field] = $this->relatedSection($node, $field, $info, $cache, FALSE);
        }
        if ($this->paint($node)) {
          $chips = $this->products->otherPaints($node, $cache);
          if ($chips) {
            $grid = [
              '#type' => 'container',
              '#attributes' => ['class' => ['grid', 'grid-cols-2', 'gap-3', 'sm:grid-cols-4', 'lg:grid-cols-8']],
            ];
            foreach ($chips as $i => $chip) {
              $grid[$i] = $c($chip['component'], $chip['props']);
            }
            $build['others'] = $c('dxp:product-section', [
              'id' => 'other-colours',
              'title' => 'Інші кольори',
              'band' => 'surface',
              'eyebrow' => 'Порошкові фарби',
              'link' => ['title' => 'Усі фарби', 'url' => '/powder-paints'],
            ], ['content' => $grid]);
          }
        }
        if ($this->compact($node)) {
          $cards = $this->products->otherParts($node, $cache);
          if ($cards) {
            $grid = [
              '#type' => 'container',
              '#attributes' => ['class' => ['grid', 'gap-3', 'sm:grid-cols-2', 'lg:grid-cols-3']],
            ];
            foreach ($cards as $i => $card) {
              $grid[$i] = $c($card['component'], $card['props']);
            }
            $build['others'] = $c('dxp:product-section', [
              'id' => 'other-parts',
              'title' => 'Інші запчастини Gema',
              'band' => 'surface',
              'eyebrow' => 'Запчастини',
              'link' => ['title' => 'Усі запчастини', 'url' => '/equipment-catalog?category=zapchastini'],
            ], ['content' => $grid]);
          }
        }
        return array_filter($build);

      case 'cta':
        // Spare part: the hero button goes to the contacts form.
        if ($this->compact($node)) {
          return [];
        }
        $contacts = $this->siteData->contacts($cache);
        if ($this->paint($node)) {
          return $c('dxp:product-section', ['id' => 'quote', 'band' => 'form'], [
            'content' => $c('dxp:lead-section', [
              'eyebrow' => 'Замовлення фарби',
              'heading' => $node->label() . ' RAL ' . $node->get('field_ral_code')->value,
              'text' => 'Вкажіть потрібний обсяг у кг — підтвердимо наявність, ціну та строки відвантаження.',
            ], ['form' => $this->formBuilder->getForm(LeadForm::class, 'quote', 'paint', 'RAL ' . $node->get('field_ral_code')->value . ' ' . $node->label())]),
          ]);
        }
        if ($this->twoCol($node) || $this->chemical($node)) {
          $chem = $this->chemical($node);
          return $c('dxp:product-section', ['id' => 'quote', 'band' => 'form'], [
            'content' => $c('dxp:lead-section', [
              'eyebrow' => $chem ? 'Ціна та технічні дані' : 'Запит ціни',
              'heading' => $node->label(),
              'text' => $chem ? 'Надішлемо ціну, технічну документацію та рекомендації щодо режиму для вашого металу.' : 'Надішлемо комерційну пропозицію з комплектацією та строками поставки.',
            ], ['form' => $this->formBuilder->getForm(LeadForm::class, 'quote', 'price', $node->label())]),
          ]);
        }
        return $c('dxp:product-section', ['id' => 'quote'], [
          'content' => $c('dxp:cta-band', [
            'title' => $this->t('Запит ціни: @name', ['@name' => $node->label()])->__toString(),
            'text' => (string) $this->t('Опишіть задачу: метал, деталі, обсяги. Надішлемо пропозицію та технічні дані.'),
            'button_title' => (string) $this->t('Надіслати запит'),
            'button_url' => $this->products->requestUrl($node),
            'phone' => $contacts['main_phone'],
          ]),
        ]);
    }
    return [];
  }

  /**
   * Equipment pages: main column with a sticky aside, as in the prototype.
   */
  private function twoCol(NodeInterface $node): bool {
    return $node->bundle() === 'equipment';
  }

  /**
   * Spare part pages: compact layout, as in the prototype.
   */
  private function compact(NodeInterface $node): bool {
    return $node->bundle() === 'spare_part';
  }

  /**
   * Chemical pages: description beside the parameters, as in the prototype.
   */
  private function chemical(NodeInterface $node): bool {
    return $node->bundle() === 'chemical';
  }

  /**
   * Powder paint pages.
   */
  private function paint(NodeInterface $node): bool {
    return $node->bundle() === 'powder_paint';
  }

  /**
   * The specs section, or [] when the product has no specs.
   */
  private function specsSection(NodeInterface $node, CacheableMetadata $cache, bool $inline): array {
    $rows = $this->products->specs($node, $cache);
    $title = $node->bundle() === 'chemical' ? 'Параметри процесу' : 'Технічні характеристики';
    return $rows ? [
      '#type' => 'component',
      '#component' => 'dxp:product-section',
      '#props' => ['id' => 'specs', 'title' => $title, 'inline' => $inline],
      '#slots' => [
        'content' => [
          '#type' => 'component',
          '#component' => 'dxp:spec-table',
          '#props' => ['rows' => $rows, 'caption' => $title],
        ],
      ],
    ] : [];
  }

  /**
   * A related-products section.
   *
   * Inline (in the main column, two per row) or a full-width band.
   */
  private function relatedSection(NodeInterface $node, string $field, array $info, CacheableMetadata $cache, bool $inline): array {
    [$anchor, $title] = $info;
    $cards = $this->products->related($node, $field, $cache);
    if (!$cards) {
      return [];
    }
    $classes = $inline ? ['grid', 'gap-3', 'sm:grid-cols-2'] : ($this->chemical($node) ? [
      'grid',
      'gap-4',
      'sm:grid-cols-2',
      'lg:grid-cols-3',
    ] : [
      'grid',
      'gap-5',
      'sm:grid-cols-2',
      'lg:grid-cols-4',
    ]);
    $grid = ['#type' => 'container', '#attributes' => ['class' => $classes]];
    foreach ($cards as $i => $card) {
      $grid[$i] = ['#type' => 'component', '#component' => $card['component'], '#props' => $card['props']];
    }
    $link = $this->products->relatedLink($node, $field, $cache);
    return [
      '#type' => 'component',
      '#component' => 'dxp:product-section',
      '#props' => [
        'id' => $anchor,
        'title' => $title,
        'inline' => $inline,
        'band' => ($this->twoCol($node) && !$inline) || $this->chemical($node) ? 'surface' : ($this->compact($node) ? 'plain' : NULL),
        'eyebrow' => match (TRUE) {
        $this->twoCol($node) && !$inline => $this->products->categoryLabel($node, $cache),
        $this->compact($node) => 'Сумісне обладнання',
        $this->chemical($node) => 'Система',
        default => NULL,
        },
        'link' => $this->twoCol($node) ? $link : NULL,
      ],
      '#slots' => ['content' => $grid],
    ];
  }

}
