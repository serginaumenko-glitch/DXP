<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\dhp_catalog\ProductData;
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
  public function __construct(array $configuration, $plugin_id, $plugin_definition, private readonly ProductData $products, private readonly SiteData $siteData) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get(ProductData::class), $container->get(SiteData::class));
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
    $c = fn(string $id, array $props, array $slots = []) => ['#type' => 'component', '#component' => $id, '#props' => $props, '#slots' => $slots];
    switch ($this->configuration['section']) {
      case 'hero':
        return $c('dxp:product-hero', $this->products->hero($node, $cache));

      case 'tabs':
        return $c('dxp:anchor-tabs', ['items' => $this->products->tabs($node, $cache)]);

      case 'line':
        $line = $this->products->linePosition($node, $cache);
        return $line ? $c('dxp:product-section', ['id' => 'liniya'], ['content' => $c('dxp:process-stepper', $line)]) : [];

      case 'body':
        $body = $this->products->body($node, $cache);
        return $body ? $c('dxp:product-section', ['id' => 'opys', 'title' => 'Опис'], ['content' => $c('dxp:product-body', $body)]) : [];

      case 'specs':
        $rows = $this->products->specs($node, $cache);
        $title = $node->bundle() === 'chemical' ? 'Параметри процесу' : 'Технічні характеристики';
        return $rows ? $c('dxp:product-section', ['id' => 'kharakterystyky', 'title' => $title], ['content' => $c('dxp:spec-table', ['rows' => $rows, 'caption' => $title])]) : [];

      case 'related':
        $build = [];
        foreach (ProductData::relatedFields($node->bundle()) as $field => [$anchor, $title]) {
          $cards = $this->products->related($node, $field, $cache);
          if (!$cards) {
            continue;
          }
          $grid = ['#type' => 'container', '#attributes' => ['class' => ['grid', 'gap-4', 'sm:grid-cols-2', 'lg:grid-cols-4']]];
          foreach ($cards as $i => $card) {
            $grid[$i] = $c($card['component'], $card['props']);
          }
          $build[$field] = $c('dxp:product-section', ['id' => $anchor, 'title' => $title], ['content' => $grid]);
        }
        return $build;

      case 'cta':
        $contacts = $this->siteData->contacts($cache);
        return $c('dxp:product-section', ['id' => 'zapyt'], ['content' => $c('dxp:cta-band', [
          'title' => $this->t('Запит ціни: @name', ['@name' => $node->label()])->__toString(),
          'text' => (string) $this->t('Опишіть задачу: метал, деталі, обсяги. Надішлемо пропозицію та технічні дані.'),
          'button_title' => (string) $this->t('Надіслати запит'),
          'button_url' => $this->products->requestUrl($node),
          'phone' => $contacts['main_phone'],
        ])]);
    }
    return [];
  }

}
