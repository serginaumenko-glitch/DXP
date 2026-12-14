<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;

/**
 * A label/value pair, e.g. "Робоча температура" / "30–70°C". Plain text.
 */
#[FieldType(
  id: 'spec_row',
  label: new TranslatableMarkup('Характеристика (назва + значення)'),
  description: new TranslatableMarkup('Рядок таблиці характеристик: назва і значення, без HTML.'),
  default_widget: 'spec_row_default',
  default_formatter: 'spec_row_table',
)]
final class SpecRowItem extends FieldItemBase {

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition): array {
    $properties['label'] = DataDefinition::create('string')->setLabel(new TranslatableMarkup('Назва'))->setRequired(TRUE);
    $properties['value'] = DataDefinition::create('string')->setLabel(new TranslatableMarkup('Значення'));
    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition): array {
    return [
      'columns' => [
        'label' => ['type' => 'varchar', 'length' => 120],
        'value' => ['type' => 'varchar', 'length' => 255],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function mainPropertyName(): string {
    return 'value';
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty(): bool {
    return trim((string) $this->get('label')->getValue()) === '' && trim((string) $this->get('value')->getValue()) === '';
  }

  /**
   * {@inheritdoc}
   */
  public function getConstraints(): array {
    $constraints = parent::getConstraints();
    $constraints[] = $this->getTypedDataManager()->getValidationConstraintManager()->create('ComplexData', [
      'label' => ['Length' => ['max' => 120]],
      'value' => ['Length' => ['max' => 255]],
    ]);
    return $constraints;
  }

}
