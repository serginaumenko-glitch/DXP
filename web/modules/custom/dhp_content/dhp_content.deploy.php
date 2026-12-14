<?php

/**
 * @file
 * Deploy hooks: create the initial DHP content on a fresh site.
 *
 * Run with `drush deploy` after config import. Every step skips what
 * already exists, so it is safe on sites that have content.
 */

declare(strict_types=1);

use Drupal\dhp_content\ContentImporter;

/**
 * Terms, menus and blocks, products and paints, landing pages.
 */
function dhp_content_deploy_initial_content(): string {
  $dir = __DIR__ . '/scripts';
  ob_start();
  require $dir . '/10_model_terms.php';
  require $dir . '/20_menus_blocks.php';
  echo implode("\n", \Drupal::service(ContentImporter::class)->import()), "\n";
  require $dir . '/40_pages.php';
  return trim((string) ob_get_clean());
}
