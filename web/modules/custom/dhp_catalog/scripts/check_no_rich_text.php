<?php

/**
 * @file
 * Fails if any editor entity has a formatted (HTML) text field.
 *
 * Usage (CI or locally), from the project root:
 * ddev drush php:script
 * web/modules/custom/dhp_catalog/scripts/check_no_rich_text.php.
 */

use Drupal\dhp_catalog\Hook\DhpCatalogHooks;

$found = \Drupal::classResolver(DhpCatalogHooks::class)->richTextFields();
if ($found) {
  fwrite(STDERR, "Formatted text fields found (editors must use plain fields):\n  " . implode("\n  ", $found) . "\n");
  exit(1);
}
echo "OK: no formatted text fields on node, paragraph, block_content, taxonomy_term.\n";
