<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Hook;

use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\Core\Field\FieldConfigInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\dhp_catalog\HtmlSourceCheck;

/**
 * Field rules for editors: length limits, unique articles, no HTML source.
 */
final class DhpCatalogHooks {

  use StringTranslationTrait;

  public function __construct(
    private readonly HtmlSourceCheck $htmlSourceCheck,
  ) {}

  /**
   * Implements hook_entity_bundle_field_info_alter().
   *
   * - Applies the dhp_catalog max_length third-party setting (core only
   *   limits single-line strings).
   * - Article numbers of spare parts are unique.
   */
  #[Hook('entity_bundle_field_info_alter')]
  public function entityBundleFieldInfoAlter(array &$fields, EntityTypeInterface $entity_type, string $bundle): void {
    foreach ($fields as $field) {
      if ($field instanceof FieldConfigInterface && ($max = $field->getThirdPartySetting('dhp_catalog', 'max_length'))) {
        $field->addPropertyConstraints('value', ['Length' => ['max' => (int) $max]]);
      }
    }
    if ($entity_type->id() === 'node' && $bundle === 'spare_part' && isset($fields['field_article'])) {
      $fields['field_article']->addConstraint('UniqueField');
    }
  }

  /**
   * Implements hook_runtime_requirements().
   *
   * Formatted text is fine; editing its HTML source is not.
   */
  #[Hook('runtime_requirements')]
  public function runtimeRequirements(): array {
    $found = $this->htmlSourceCheck->findings();
    return [
      'dhp_catalog_plain_text' => [
        'title' => $this->t('DHP: редагування HTML'),
        'value' => $found
          ? $this->t('Поля дозволяють формати з редагуванням HTML-коду')
          : $this->t('Редактори не можуть правити HTML-код'),
        'description' => $found
          ? $this->t('Приберіть кнопку «Source» з редактора формату або обмежте дозволені формати поля: @fields', ['@fields' => implode('; ', $found)])
          : NULL,
        'severity' => $found ? RequirementSeverity::Error : RequirementSeverity::OK,
      ],
    ];
  }

}
