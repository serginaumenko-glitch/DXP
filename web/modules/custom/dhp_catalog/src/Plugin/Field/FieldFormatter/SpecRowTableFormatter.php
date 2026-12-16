<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Renders all spec rows with the dxp:spec-table component.
 */
#[FieldFormatter(
  id: 'spec_row_table',
  label: new TranslatableMarkup('Таблиця характеристик'),
  field_types: ['spec_row'],
)]
final class SpecRowTableFormatter extends SpecRowFormatterBase {

  /**
   * {@inheritdoc}
   */
  protected function component(): string {
    return 'dxp:spec-table';
  }

  /**
   * {@inheritdoc}
   */
  protected function props(array $rows): array {
    return ['rows' => $rows, 'caption' => (string) $this->fieldDefinition->getLabel()];
  }

}
