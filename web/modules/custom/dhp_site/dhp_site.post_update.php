<?php

/**
 * @file
 * Post update functions for DHP Site.
 */

declare(strict_types=1);

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\RevisionableStorageInterface;
use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionListInterface;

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

/**
 * Renames the section layouts dxp_one_col / dxp_two_col to dhp_*.
 *
 * Moves every stored use: the Layout Builder defaults and allowed layouts of
 * the view displays, the layout overrides of every entity revision (so old
 * revisions can still be restored) and unsaved Layout Builder drafts.
 */
function dhp_site_post_update_rename_layout_ids(): string {
  $map = ['dxp_one_col' => 'dhp_one_col', 'dxp_two_col' => 'dhp_two_col'];
  // The sections with the new layout IDs, or NULL when none was renamed.
  // Section::toArray() needs the layout plugin, which no longer exists under
  // the old ID, so a copy gets the new ID directly (Section has no setter).
  $rename = function (array $sections) use ($map): ?array {
    $changed = FALSE;
    $renamed = [];
    foreach ($sections as $section) {
      if (isset($map[$section->getLayoutId()])) {
        $section = (function (string $id): Section {
          $copy = clone $this;
          $copy->layoutId = $id;
          return $copy;
        })->call($section, $map[$section->getLayoutId()]);
        $changed = TRUE;
      }
      $renamed[] = $section;
    }
    return $changed ? $renamed : NULL;
  };
  $replace = function (SectionListInterface $list, array $sections): void {
    $list->removeAllSections();
    foreach ($sections as $section) {
      $list->appendSection($section);
    }
  };
  $etm = \Drupal::entityTypeManager();
  $log = [];

  // View displays: default layouts and the layouts editors may choose. Done
  // on the raw config: a display whose sections name a missing layout
  // cannot be loaded as an entity. The provider (dhp_site) stays the same,
  // so the dependencies do too.
  $config_factory = \Drupal::configFactory();
  foreach ($config_factory->listAll('core.entity_view_display.') as $name) {
    $config = $config_factory->getEditable($name);
    $changed = FALSE;
    $sections = $config->get('third_party_settings.layout_builder.sections') ?? [];
    foreach ($sections as $delta => $section) {
      if (isset($map[$section['layout_id'] ?? ''])) {
        $sections[$delta]['layout_id'] = $map[$section['layout_id']];
        $config->set('third_party_settings.layout_builder.sections', $sections);
        $changed = TRUE;
      }
    }
    $allowed_key = 'third_party_settings.layout_builder_restrictions.entity_view_mode_restriction.allowed_layouts';
    $allowed = $config->get($allowed_key);
    if (is_array($allowed)) {
      $renamed = array_map(fn($id) => $map[$id] ?? $id, $allowed);
      if ($renamed !== $allowed) {
        $config->set($allowed_key, $renamed);
        $changed = TRUE;
      }
    }
    if ($changed) {
      $config->save(TRUE);
      $log[] = 'Display ' . substr($name, strlen('core.entity_view_display.'));
    }
  }
  $etm->getStorage('entity_view_display')->resetCache();

  // Saving an entity compares its layout with the stored copy, which
  // Section::toArray() builds through the layout plugin: for this request
  // only (nothing is cached), the old IDs resolve to the new layouts.
  $layouts = \Drupal::service('plugin.manager.core.layout');
  $layouts->getDefinitions();
  (function () use ($map): void {
    foreach ($map as $old => $new) {
      $this->definitions[$old] = $this->definitions[$new];
    }
  })->call($layouts);

  // Layout overrides, in every revision. A changed layout is not a new
  // revision; landing pages have no Pathauto pattern, so aliases stay.
  $field = OverridesSectionStorage::FIELD_NAME;
  $map_by_type = \Drupal::service('entity_field.manager')->getFieldMapByFieldType('layout_section');
  foreach ($map_by_type as $entity_type_id => $fields) {
    if (!isset($fields[$field])) {
      continue;
    }
    $storage = $etm->getStorage($entity_type_id);
    $query = $storage->getQuery()->accessCheck(FALSE)->exists($field);
    $revisionable = $storage instanceof RevisionableStorageInterface && $etm->getDefinition($entity_type_id)->isRevisionable();
    $ids = $revisionable ? array_keys($query->allRevisions()->execute()) : $query->execute();
    $count = 0;
    foreach ($ids as $id) {
      $entity = $revisionable ? $storage->loadRevision($id) : $storage->load($id);
      $layout = $entity instanceof ContentEntityInterface ? $entity->get($field) : NULL;
      if (!$layout instanceof SectionListInterface || !($sections = $rename($layout->getSections()))) {
        continue;
      }
      $replace($layout, $sections);
      if ($revisionable) {
        $entity->setNewRevision(FALSE);
      }
      $entity->setSyncing(TRUE);
      $entity->save();
      $count++;
    }
    if ($count) {
      $log[] = "$entity_type_id: $count " . ($revisionable ? 'revisions' : 'entities');
    }
  }

  // Unsaved Layout Builder drafts.
  $expire = (int) \Drupal::getContainer()->getParameter('tempstore.expire');
  foreach (['overrides', 'defaults'] as $type) {
    $store = \Drupal::keyValueExpirable('tempstore.shared.layout_builder.section_storage.' . $type);
    $count = 0;
    foreach ($store->getAll() as $key => $value) {
      // LayoutTempstoreRepository::set(): ['section_storage' => $storage].
      $list = $value->data['section_storage'] ?? NULL;
      if ($list instanceof SectionListInterface && ($sections = $rename($list->getSections()))) {
        $replace($list, $sections);
        $store->setWithExpire($key, $value, $expire);
        $count++;
      }
    }
    if ($count) {
      $log[] = "Layout Builder drafts ($type): $count";
    }
  }

  return $log ? 'Renamed layouts in: ' . implode('; ', $log) . '.' : 'No dxp layouts stored.';
}
