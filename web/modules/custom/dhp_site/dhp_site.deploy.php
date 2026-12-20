<?php

/**
 * @file
 * Deploy hooks for DHP Site (drush deploy, after config import).
 */

declare(strict_types=1);

use Drupal\simple_sitemap\Queue\QueueWorker;

/**
 * Generates the XML sitemap once Simple XML Sitemap is enabled.
 *
 * Cron keeps it up to date afterwards; until the first run /sitemap.xml
 * would be a 404.
 */
function dhp_site_deploy_generate_sitemap(): string {
  if (!\Drupal::moduleHandler()->moduleExists('simple_sitemap')) {
    return 'Simple XML Sitemap is not enabled.';
  }
  \Drupal::service('simple_sitemap.generator')->generate(QueueWorker::GENERATE_TYPE_BACKEND);
  return 'Sitemap generated.';
}
