<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Renders all spec rows with the dhp:spec-strip component.
 */
#[FieldFormatter(
  id: 'spec_row_strip',
  label: new TranslatableMarkup('Плитки характеристик'),
  field_types: ['spec_row'],
)]
final class SpecRowStripFormatter extends SpecRowFormatterBase {

  /**
   * {@inheritdoc}
   */
  protected function component(): string {
    return 'dhp:spec-strip';
  }

  /**
   * {@inheritdoc}
   */
  protected function props(array $rows): array {
    return ['items' => $rows];
  }

}
