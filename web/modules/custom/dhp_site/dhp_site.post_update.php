<?php

/**
 * @file
 * Post update functions for DHP Site.
 */

declare(strict_types=1);

/**
 * Takes over the leads (Заявки) from dhp_leads and uninstalls it.
 *
 * The dhp_lead entity type, its table and its data stay as they are; only
 * the providing module changes.
 */
function dhp_site_post_update_merge_dhp_leads(): string {
  $entity_type_manager = \Drupal::entityTypeManager();
  $entity_type_manager->clearCachedDefinitions();
  $field_manager = \Drupal::service('entity_field.manager');
  $field_manager->clearCachedFieldDefinitions();
  $repository = \Drupal::service('entity.last_installed_schema.repository');

  $entity_type = $entity_type_manager->getDefinition('dhp_lead');
  if ($repository->getLastInstalledDefinition('dhp_lead')) {
    // Same schema, new provider and class: only the stored definitions change.
    $repository->setLastInstalledDefinition($entity_type);
    $repository->setLastInstalledFieldStorageDefinitions('dhp_lead', $field_manager->getFieldStorageDefinitions('dhp_lead'));
  }
  else {
    \Drupal::entityDefinitionUpdateManager()->installEntityType($entity_type);
  }

  if (\Drupal::moduleHandler()->moduleExists('dhp_leads')) {
    \Drupal::service('module_installer')->uninstall(['dhp_leads'], FALSE);
    return 'Leads moved to dhp_site; dhp_leads uninstalled.';
  }
  return 'Leads moved to dhp_site.';
}

/**
 * Retires dhp_seo.
 *
 * The Organization data moved to dhp_site, product structured data to
 * dhp_catalog; /sitemap.xml now comes from Simple XML Sitemap (config).
 * dhp_seo stored nothing, so it is only uninstalled.
 */
function dhp_site_post_update_merge_dhp_seo(): string {
  if (!\Drupal::moduleHandler()->moduleExists('dhp_seo')) {
    return 'dhp_seo is not installed.';
  }
  \Drupal::service('module_installer')->uninstall(['dhp_seo'], FALSE);
  return 'dhp_seo uninstalled.';
}
