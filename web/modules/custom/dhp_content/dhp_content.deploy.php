<?php

/**
 * @file
 * Deploy hooks: create the initial DHP content on a fresh site.
 *
 * Run with `drush deploy` after config import. Every step skips what
 * already exists, so it is safe on sites that have content.
 *
 * Drush runs deploy hooks in alphabetical order, but the steps depend on
 * each other in the order of this file. On a fresh site initial_content
 * therefore runs every later step itself, in order (_dhp_content_steps()); the
 * hooks then skip. Sites that ran the hooks one by one are not affected.
 */

declare(strict_types=1);

use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\Entity\RevisionableInterface;
use Drupal\dhp_catalog\TermSlug;
use Drupal\dhp_content\ContentImporter;

/**
 * Terms, menus and blocks, products and paints, landing pages.
 */
function dhp_content_deploy_initial_content(): string {
  $dir = __DIR__ . '/scripts';
  ob_start();
  _dhp_content_home_node();
  require $dir . '/10_model_terms.php';
  require $dir . '/20_menus_blocks.php';
  echo implode("\n", \Drupal::service(ContentImporter::class)->import()), "\n";
  require $dir . '/40_pages.php';
  $log = [trim((string) ob_get_clean())];
  // A fresh site: the later steps, in order (see the file docblock).
  $state = \Drupal::state();
  foreach (_dhp_content_steps() as $step) {
    $log[] = "$step:\n" . $step();
    $state->set('dhp_content.steps_done', [...$state->get('dhp_content.steps_done', []), $step]);
  }
  return implode("\n", $log);
}

/**
 * Homepage: rebuild its layout to match the prototype homepage.
 */
function dhp_content_deploy_home_prototype(): string {
  if ($skip = _dhp_content_skip(__FUNCTION__)) {
    return $skip;
  }
  ob_start();
  require __DIR__ . '/scripts/50_home.php';
  return trim((string) ob_get_clean());
}

/**
 * Catalogs as landing pages: the «Каталог» block replaces the view pages.
 */
function dhp_content_deploy_catalog_pages(): string {
  if ($skip = _dhp_content_skip(__FUNCTION__)) {
    return $skip;
  }
  ob_start();
  require __DIR__ . '/scripts/60_catalogs.php';
  return trim((string) ob_get_clean());
}

/**
 * Mega menu thumbnails for the Обладнання Gema categories.
 */
function dhp_content_deploy_menu_images(): string {
  if ($skip = _dhp_content_skip(__FUNCTION__)) {
    return $skip;
  }
  ob_start();
  require __DIR__ . '/scripts/70_menu_images.php';
  return trim((string) ob_get_clean());
}

/**
 * «Порошкові фарби» as in the prototype; catalog CTA in the main section.
 */
function dhp_content_deploy_powder_paints_prototype(): string {
  if ($skip = _dhp_content_skip(__FUNCTION__)) {
    return $skip;
  }
  ob_start();
  require __DIR__ . '/scripts/80_paints.php';
  return trim(ob_get_clean());
}

/**
 * «Хімія» as in the prototype: detailed process line, large metal tiles.
 */
function dhp_content_deploy_chemistry_prototype(): string {
  if ($skip = _dhp_content_skip(__FUNCTION__)) {
    return $skip;
  }
  ob_start();
  require __DIR__ . '/scripts/90_chemistry.php';
  return trim(ob_get_clean());
}

/**
 * The preparation line as one library block, shared by /chemistry and /home.
 */
function dhp_content_deploy_library_line(): string {
  if ($skip = _dhp_content_skip(__FUNCTION__)) {
    return $skip;
  }
  ob_start();
  require __DIR__ . '/scripts/95_library_line.php';
  return trim(ob_get_clean());
}

/**
 * Imported subtitles that captured the «Фото незабаром» placeholder text.
 *
 * The real text follows the product title: «Фото незабаром Gema · CH
 * OptiSpray AP01 Прикладний насос…» becomes «Прикладний насос…».
 */
function dhp_content_deploy_placeholder_text(): string {
  if ($skip = _dhp_content_skip(__FUNCTION__)) {
    return $skip;
  }
  $log = [];
  $nodes = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => ['equipment', 'spare_part']]);
  foreach ($nodes as $node) {
    $changed = FALSE;
    foreach (['field_subtitle', 'field_compatibility_text'] as $field) {
      $value = $node->hasField($field) ? (string) $node->get($field)->value : '';
      if (!str_starts_with($value, 'Фото незабаром')) {
        continue;
      }
      $at = mb_strrpos($value, $node->label() . ' ');
      $node->set($field, $at === FALSE ? NULL : trim(mb_substr($value, $at + mb_strlen($node->label()))));
      $changed = TRUE;
    }
    if ($changed) {
      $node->save();
      $log[] = $node->label();
    }
  }
  return $log ? 'Fixed: ' . implode(', ', $log) : 'Nothing to fix';
}

/**
 * English URLs: aliases, anchors and stored links.
 *
 * Old aliases get 301 redirects (redirect module, auto_redirect). Runs after
 * config import, so the new pathauto patterns and view paths are in place.
 */
function dhp_content_deploy_english_urls(): string {
  if ($skip = _dhp_content_skip(__FUNCTION__)) {
    return $skip;
  }
  $etm = \Drupal::entityTypeManager();
  $log = [];

  // Landing page aliases (set by hand, not by pathauto).
  $pages = [
    '/golovna' => '/home',
    '/obladnannya-gema' => '/gema-equipment',
    '/khimiya' => '/chemistry',
    '/poroshkovi-farby' => '/powder-paints',
    '/servis' => '/service',
    '/pro-kompaniyu' => '/about',
    '/kontakty' => '/contacts',
  ];
  foreach ($pages as $old => $new) {
    foreach ($etm->getStorage('path_alias')->loadByProperties(['alias' => $old]) as $alias) {
      $alias->setAlias($new)->save();
      $log[] = "$old -> $new";
    }
  }

  // Links stored in menus, inline blocks and paragraphs: the landing page
  // path is mapped as a whole, then catalog paths and anchors.
  $replace = [
    '/katalog-obladnannya' => '/equipment-catalog',
    '/katalog-khimiyi' => '/chemistry-catalog',
    '#zayavka-servis' => '#service-request',
    '#zayavka' => '#request',
    '#pidbir' => '#compare',
  ];
  $fix = function (?string $uri) use ($pages, $replace): ?string {
    if ($uri === NULL || !str_starts_with($uri, 'internal:')) {
      return $uri;
    }
    $path = substr($uri, 9);
    $path = preg_replace_callback('#^/[a-z-]+(?=$|[?\#])#', fn($m) => $pages[$m[0]] ?? $m[0], $path);
    return 'internal:' . strtr($path, $replace);
  };
  $fields = \Drupal::service('entity_field.manager');
  foreach (['menu_link_content', 'block_content', 'paragraph'] as $et) {
    $link_fields = $anchor_fields = [];
    foreach ($fields->getFieldStorageDefinitions($et) as $name => $def) {
      if ($def->getType() === 'link') {
        $link_fields[] = $name;
      }
    }
    if ($et === 'block_content') {
      $anchor_fields[] = 'field_anchor';
    }
    $storage = $etm->getStorage($et);
    $count = 0;
    foreach ($storage->loadMultiple() as $entity) {
      if (!$entity instanceof FieldableEntityInterface) {
        continue;
      }
      $changed = FALSE;
      foreach ($link_fields as $name) {
        if (!$entity->hasField($name)) {
          continue;
        }
        foreach ($entity->get($name) as $item) {
          $uri = $item->get('uri')->getValue();
          $new = $fix($uri);
          if ($new !== $uri) {
            $item->set('uri', $new);
            $changed = TRUE;
          }
        }
      }
      foreach ($anchor_fields as $name) {
        if ($entity->hasField($name) && ($v = $entity->get($name)->value) && ($new = [
          'zayavka' => 'request',
          'zayavka-servis' => 'service-request',
        ][$v] ?? NULL)) {
          $entity->set($name, $new);
          $changed = TRUE;
        }
      }
      if ($changed) {
        // Same revision: layouts and paragraph parents keep their references.
        if ($entity instanceof RevisionableInterface) {
          $entity->setNewRevision(FALSE);
        }
        $entity->save();
        $count++;
      }
    }
    $log[] = "$et: $count updated";
  }

  // Product aliases from the new pathauto patterns (old ones redirect).
  $generator = \Drupal::service('pathauto.generator');
  $nodes = $etm->getStorage('node')->loadByProperties([
    'type' => ['equipment', 'chemical', 'spare_part', 'powder_paint'],
  ]);
  foreach ($nodes as $node) {
    $generator->updateEntityAlias($node, 'bulkupdate');
  }
  $log[] = count($nodes) . ' product aliases regenerated';

  // Catalog views are routes, not aliases: redirect the old paths by hand.
  if (\Drupal::moduleHandler()->moduleExists('redirect')) {
    $redirects = $etm->getStorage('redirect');
    foreach (['katalog-obladnannya' => '/equipment-catalog', 'katalog-khimiyi' => '/chemistry-catalog'] as $from => $to) {
      if (!$redirects->loadByProperties(['redirect_source__path' => $from])) {
        $redirects->create([
          'redirect_source' => $from,
          'redirect_redirect' => "internal:$to",
          'status_code' => 301,
          'language' => 'und',
        ])->save();
        $log[] = "redirect /$from -> $to";
      }
    }
  }

  return implode("\n", $log);
}

/**
 * Catalog filter slugs come from term names: ?category=ruchni-ustanovki.
 *
 * Rewrites stored links that use the earlier field_slug values (Ukrainian
 * or English) to TermSlug. Runs after english_urls.
 */
function dhp_content_deploy_term_slugs(): string {
  if ($skip = _dhp_content_skip(__FUNCTION__)) {
    return $skip;
  }
  $old = [
    'category' => [
      'Ручні установки' => ['ruchni-ustanovky', 'manual'],
      'Компоненти' => ['komponenty', 'components'],
      'Автоматика' => ['avtomatyka', 'automation'],
      'Кабіни' => ['kabiny', 'booths'],
      'Запчастини' => ['zapchastyny', 'spare-parts'],
    ],
    'direction' => [
      'Підготовка під фарбування' => ['pidhotovka', 'pretreatment'],
      'Гальваніка' => ['galvanika', 'electroplating'],
      'Перед гарячим цинкуванням' => ['garyachyi-tsynk', 'hot-dip'],
      'Зняття фарб' => ['znyattya-farb', 'paint-stripping'],
    ],
  ];
  $term_slug = \Drupal::service(TermSlug::class);
  $map = [];
  foreach ($old as $key => $terms) {
    foreach ($terms as $name => $slugs) {
      foreach ($slugs as $slug) {
        $map[$key][$slug] = $term_slug->fromName($name);
      }
    }
  }
  $fix = function (string $uri) use ($map): string {
    return preg_replace_callback('#([?&])(category|direction)=([a-z0-9-]+)#', fn($m) => $m[1] . $m[2] . '=' . ($map[$m[2]][$m[3]] ?? $m[3]), $uri);
  };

  $etm = \Drupal::entityTypeManager();
  $fields = \Drupal::service('entity_field.manager');
  $log = [];
  foreach (['menu_link_content', 'block_content', 'paragraph'] as $et) {
    $link_fields = array_keys(array_filter($fields->getFieldStorageDefinitions($et), fn($d) => $d->getType() === 'link'));
    $count = 0;
    foreach ($etm->getStorage($et)->loadMultiple() as $entity) {
      if (!$entity instanceof FieldableEntityInterface) {
        continue;
      }
      $changed = FALSE;
      foreach ($link_fields as $name) {
        if (!$entity->hasField($name)) {
          continue;
        }
        foreach ($entity->get($name) as $item) {
          $uri = $item->get('uri')->getValue();
          if ($uri && ($new = $fix($uri)) !== $uri) {
            $item->set('uri', $new);
            $changed = TRUE;
          }
        }
      }
      if ($changed) {
        // Same revision: layouts and paragraph parents keep their references.
        if ($entity instanceof RevisionableInterface) {
          $entity->setNewRevision(FALSE);
        }
        $entity->save();
        $count++;
      }
    }
    $log[] = "$et: $count updated";
  }
  return implode("\n", $log);
}

/**
 * «Яку OptiFlex Pro обрати»: the comparison table lists the OptiFlex models.
 *
 * The block was created without them, so it rendered nothing.
 */
function dhp_content_deploy_comparison_models(): string {
  if ($skip = _dhp_content_skip(__FUNCTION__)) {
    return $skip;
  }
  $etm = \Drupal::entityTypeManager();
  $data = json_decode((string) file_get_contents(__DIR__ . '/content/products.json'), TRUE, flags: JSON_THROW_ON_ERROR);
  $models = [];
  foreach (array_column(array_slice($data['comparison'] ?? [], 1), 0) as $title) {
    $found = $etm->getStorage('node')->loadByProperties(['type' => 'equipment', 'title' => $title]);
    if ($found) {
      $models[] = ['target_id' => (int) reset($found)->id()];
    }
  }
  $log = [];
  foreach ($etm->getStorage('block_content')->loadByProperties(['type' => 'comparison']) as $block) {
    if ($block->get('field_nodes')->isEmpty()) {
      $block->set('field_nodes', $models);
      $block->save();
      $log[] = "«{$block->label()}»: " . count($models) . ' models';
    }
  }
  return $log ? implode("\n", $log) : 'Nothing to fill';
}

/**
 * «Обладнання Gema» as in the prototype.
 *
 * Light hero, section images, model thumbnails in the comparison table, the
 * dark automation band; product shots on white are shown whole.
 */
function dhp_content_deploy_gema_prototype(): string {
  if ($skip = _dhp_content_skip(__FUNCTION__)) {
    return $skip;
  }
  ob_start();
  require __DIR__ . '/scripts/97_gema.php';
  return trim((string) ob_get_clean());
}

/**
 * The homepage as node/1: created first, before any product.
 *
 * Config sets the front page to /node/1 (system.site). 40_pages.php fills
 * the page with its blocks.
 */
function _dhp_content_home_node(): void {
  $storage = \Drupal::entityTypeManager()->getStorage('node');
  if (\Drupal::service('path_alias.manager')->getPathByAlias('/home') !== '/home' || $storage->getQuery()->accessCheck(FALSE)->range(0, 1)->execute()) {
    return;
  }
  $home = $storage->create([
    'type' => 'landing_page',
    'title' => 'Головна',
    'status' => 1,
    'path' => ['alias' => '/home', 'pathauto' => 0],
  ]);
  $home->save();
  echo "Homepage: node/{$home->id()}\n";
}

/**
 * Why a step must not run now, NULL when it may.
 *
 * On a fresh site Drush calls some steps before initial_content (alphabetical
 * order): they wait for it, it runs them. Afterwards their own hooks skip.
 */
function _dhp_content_skip(string $step): ?string {
  if (in_array($step, \Drupal::state()->get('dhp_content.steps_done', []), TRUE)) {
    return 'Already run by initial_content.';
  }
  $has_pages = \Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type', 'landing_page')->range(0, 1)->execute();
  return $has_pages ? NULL : 'No content yet: initial_content runs this step.';
}

/**
 * The steps after initial_content, in the order they must run.
 *
 * @return list<callable-string>
 *   Deploy hook function names.
 */
function _dhp_content_steps(): array {
  return [
    'dhp_content_deploy_home_prototype',
    'dhp_content_deploy_catalog_pages',
    'dhp_content_deploy_menu_images',
    'dhp_content_deploy_powder_paints_prototype',
    'dhp_content_deploy_chemistry_prototype',
    'dhp_content_deploy_library_line',
    'dhp_content_deploy_placeholder_text',
    'dhp_content_deploy_english_urls',
    'dhp_content_deploy_term_slugs',
    'dhp_content_deploy_comparison_models',
    'dhp_content_deploy_gema_prototype',
  ];
}
