<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Hook;

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\Core\Field\FieldConfigInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Hook implementations for dhp_catalog.
 */
final class DhpCatalogHooks {

  use StringTranslationTrait;

  /**
   * Entity types editors fill in; none may have a formatted text field.
   */
  public const PLAIN_ENTITY_TYPES = ['node', 'paragraph', 'block_content', 'taxonomy_term'];

  /**
   * Formatted (HTML) text field types.
   */
  public const RICH_TEXT_TYPES = ['text', 'text_long', 'text_with_summary'];

  public function __construct(
    private readonly EntityFieldManagerInterface $entityFieldManager,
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
    foreach ($fields as $name => $field) {
      if ($field instanceof FieldConfigInterface && ($max = $field->getThirdPartySetting('dhp_catalog', 'max_length'))) {
        $field->addPropertyConstraints('value', ['Length' => ['max' => (int) $max]]);
      }
    }
    if ($entity_type->id() === 'node' && $bundle === 'spare_part' && isset($fields['field_article'])) {
      $fields['field_article']->addConstraint('UniqueField');
    }
  }

  /**
   * Formatted text fields editors can fill in (should be none).
   *
   * @return list<string>
   *   "entity_type.bundle.field (type)" strings.
   */
  public function richTextFields(): array {
    $found = [];
    foreach ($this->entityFieldManager->getFieldMap() as $entity_type => $fields) {
      if (!in_array($entity_type, self::PLAIN_ENTITY_TYPES, TRUE)) {
        continue;
      }
      foreach ($fields as $name => $info) {
        if (in_array($info['type'], self::RICH_TEXT_TYPES, TRUE)) {
          foreach ($info['bundles'] as $bundle) {
            // A field hidden from the edit form (e.g. the core term
            // Description base field) cannot be filled in by editors.
            $form = EntityFormDisplay::load("$entity_type.$bundle.default");
            if ($form && !$form->getComponent($name)) {
              continue;
            }
            $found[] = "$entity_type.$bundle.$name ({$info['type']})";
          }
        }
      }
    }
    return $found;
  }

  /**
   * Implements hook_runtime_requirements().
   */
  #[Hook('runtime_requirements')]
  public function runtimeRequirements(): array {
    $found = $this->richTextFields();
    return [
      'dhp_catalog_plain_text' => [
        'title' => $this->t('DHP: поля без HTML'),
        'value' => $found ? $this->t('Знайдено поля з форматованим текстом') : $this->t('Усі поля редакторів без HTML'),
        'description' => $found ? implode(', ', $found) : NULL,
        'severity' => $found ? RequirementSeverity::Error : RequirementSeverity::OK,
      ],
    ];
  }

}
