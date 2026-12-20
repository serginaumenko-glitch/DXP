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
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * One section of a product page, rendered with the dhp components.
 *
 * Placed in the Layout Builder default layouts of the product types; what a
 * section shows is up to the type (Product\ProductTypeInterface::section()).
 * Empty sections render nothing.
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

  /**
   * The sections, as offered in the block form.
   */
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
  public function __construct(array $configuration, $plugin_id, $plugin_definition, protected readonly ProductData $products) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get(ProductData::class));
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
    $build = $this->products->section((string) $this->configuration['section'], $node, $cache);
    $cache->applyTo($build);
    return $build;
  }

}
