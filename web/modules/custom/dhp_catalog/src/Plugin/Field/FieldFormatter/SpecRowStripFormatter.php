<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Renders all spec rows with the dxp:spec-strip component.
 */
#[FieldFormatter(
  id: 'spec_row_strip',
  label: new TranslatableMarkup('Плитки характеристик'),
  field_types: ['spec_row'],
)]
final class SpecRowStripFormatter extends FormatterBase {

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
        '#component' => 'dxp:spec-strip',
        '#props' => ['items' => $rows],
      ],
    ];
  }

}
