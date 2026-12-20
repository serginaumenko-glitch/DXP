<?php

declare(strict_types=1);

namespace Drupal\dhp_site\Plugin\Layout;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Layout\LayoutDefault;
use Drupal\Core\Plugin\PluginFormInterface;

/**
 * DHP section layout: background, width and (two columns) column split.
 *
 * Editors only pick options; spacing and typography come from the theme.
 */
final class SectionLayout extends LayoutDefault implements PluginFormInterface {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return parent::defaultConfiguration() + [
      'background' => 'none',
      'width' => 'wrap',
      'split' => '60_40',
      'spacing' => 'normal',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildConfigurationForm($form, $form_state);
    $form['background'] = [
      '#type' => 'select',
      '#title' => $this->t('Фон'),
      '#options' => [
        'none' => $this->t('Без фону'),
        'surface' => $this->t('Білий з лініями зверху й знизу'),
        'hero' => $this->t('Темний'),
      ],
      '#default_value' => $this->configuration['background'],
    ];
    $form['width'] = [
      '#type' => 'select',
      '#title' => $this->t('Ширина'),
      '#options' => [
        'wrap' => $this->t('Стандартна'),
        'full' => $this->t('На всю ширину (для hero)'),
      ],
      '#default_value' => $this->configuration['width'],
    ];
    $form['spacing'] = [
      '#type' => 'select',
      '#title' => $this->t('Відступи'),
      '#options' => [
        'normal' => $this->t('Звичайні'),
        'compact' => $this->t('Компактні'),
        'none' => $this->t('Без відступів'),
      ],
      '#default_value' => $this->configuration['spacing'],
    ];
    if ($this->getPluginId() === 'dhp_two_col') {
      $form['split'] = [
        '#type' => 'select',
        '#title' => $this->t('Співвідношення колонок'),
        '#options' => [
          '60_40' => $this->t('60 / 40'),
          '50_50' => $this->t('50 / 50'),
          '40_60' => $this->t('40 / 60'),
        ],
        '#default_value' => $this->configuration['split'],
      ];
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state): void {
    parent::submitConfigurationForm($form, $form_state);
    foreach (['background', 'width', 'spacing', 'split'] as $key) {
      if ($form_state->hasValue($key)) {
        $this->configuration[$key] = $form_state->getValue($key);
      }
    }
  }

}
