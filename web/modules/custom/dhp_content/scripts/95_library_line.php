<?php

/**
 * @file
 * The preparation line becomes one library block («Лінія підготовки сталі»).
 */

// /chemistry shows it in detail; the homepage line takes its steps from it.
use Drupal\layout_builder\SectionComponent;
use Drupal\node\Entity\Node;

require __DIR__ . '/helpers.php';

$line = $libraryLine();
echo "Library line: block {$line->id()}\n";
$aliases = \Drupal::service('path_alias.manager');
$blocks = \Drupal::entityTypeManager()->getStorage('block_content');
$load = fn(string $alias) => preg_match('#^/node/(\d+)$#', $aliases->getPathByAlias($alias), $m) ? Node::load($m[1]) : NULL;

// /chemistry: the inline line → the library line, detailed.
if ($node = $load('/chemistry')) {
  $sections = $layoutSections($node);
  $changed = FALSE;
  foreach ($sections as $section) {
    foreach ($section->getComponents() as $c) {
      if ($c->getPluginId() === 'inline_block:process_line') {
        $new = new SectionComponent($uuid->generate(), $c->getRegion(), [
          'id' => 'block_content:' . $line->uuid(),
          'label' => $line->label(),
          'label_display' => '0',
          'provider' => 'block_content',
          'status' => TRUE,
          'info' => '',
          'view_mode' => 'detailed',
          'context_mapping' => [],
        ]);
        $section->insertAfterComponent($c->getUuid(), $new);
        $section->removeComponent($c->getUuid());
        $changed = TRUE;
      }
    }
  }
  if ($changed) {
    $node->set('layout_builder__layout', $sections);
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Preparation line: library block');
    $node->save();
    echo "/chemistry: library line placed (detailed)\n";
  }
}

// Homepage: its own heading, intro and link; steps from the library line.
if ($node = $load('/home')) {
  foreach ($layoutSections($node) as $section) {
    foreach ($section->getComponents() as $c) {
      $rid = $c->get('configuration')['block_revision_id'] ?? NULL;
      if ($c->getPluginId() === 'inline_block:process_line' && $rid && ($block = $blocks->loadRevision($rid)) && $block->get('field_line')->isEmpty()) {
        $block->set('field_line', $line)->set('field_layout_mode', 'compact')->set('field_nodes', [])->setNewRevision(FALSE);
        $block->save();
        echo "/home: process line takes its steps from the library line\n";
      }
    }
  }
}

// Layout Builder Browser names the library category «Reusable …»: Ukrainian.
$locale = \Drupal::service('locale.storage');
$source = $locale->findString(['source' => 'Reusable @block_type_label', 'context' => '']) ?? $locale->createString([
  'source' => 'Reusable @block_type_label',
  'context' => '',
])->save();
$locale->createTranslation([
  'lid' => $source->lid,
  'language' => 'uk',
  'translation' => 'З бібліотеки: @block_type_label',
  'customized' => 1,
])->save();
\Drupal::service('cache_tags.invalidator')->invalidateTags(['locale']);
