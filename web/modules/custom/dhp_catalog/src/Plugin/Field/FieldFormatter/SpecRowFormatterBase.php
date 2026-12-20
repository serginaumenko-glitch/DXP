<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\dhp_catalog\Plugin\Field\FieldType\SpecRowItem;

/**
 * Renders all spec rows of a field with one dhp component.
 */
abstract class SpecRowFormatterBase extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $rows = SpecRowItem::rows($items);
    return $rows ? [0 => ['#type' => 'component', '#component' => $this->component(), '#props' => $this->props($rows)]] : [];
  }

  /**
   * The component ID.
   */
  abstract protected function component(): string;

  /**
   * The component props.
   *
   * @param list<array{label: string, value: string}> $rows
   *   The rows.
   *
   * @return array<string, mixed>
   *   Props.
   */
  abstract protected function props(array $rows): array;

}
