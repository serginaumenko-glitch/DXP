<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Two plain text inputs: label and value.
 */
#[FieldWidget(
  id: 'spec_row_default',
  label: new TranslatableMarkup('Назва + значення'),
  field_types: ['spec_row'],
)]
final class SpecRowWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {
    $element += [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['container-inline'],
      ],
    ];
    $element['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Назва'),
      '#default_value' => $items[$delta]->label ?? '',
      '#maxlength' => 120,
      '#size' => 30,
      '#placeholder' => $this->t('Робоча температура'),
    ];
    $element['value'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Значення'),
      '#default_value' => $items[$delta]->value ?? '',
      '#maxlength' => 255,
      '#size' => 40,
      '#placeholder' => '30–70°C',
    ];
    return $element;
  }

}
