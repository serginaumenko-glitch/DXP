<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Renders all spec rows with the dxp:spec-table component.
 */
#[FieldFormatter(
  id: 'spec_row_table',
  label: new TranslatableMarkup('Таблиця характеристик'),
  field_types: ['spec_row'],
)]
final class SpecRowTableFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $rows = [];
    foreach ($items as $item) {
      $rows[] = [
        'label' => (string) $item->get('label')->getValue(),
        'value' => (string) $item->get('value')->getValue(),
      ];
    }
    if (!$rows) {
      return [];
    }
    return [
      0 => [
        '#type' => 'component',
        '#component' => 'dxp:spec-table',
        '#props' => ['rows' => $rows, 'caption' => (string) $this->fieldDefinition->getLabel()],
      ],
    ];
  }

}
