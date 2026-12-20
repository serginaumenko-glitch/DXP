<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog\Hook;

use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\FieldConfigInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Field rules for editors: length limits, unique articles.
 */
final class DhpCatalogHooks {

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

}
