<?php
// Rebuilds the homepage layout from home.php (the prototype homepage).
// Keeps the node (ID, alias, front page); replaces its Layout Builder blocks.
use Drupal\node\Entity\Node;

require __DIR__ . '/helpers.php';

$path = \Drupal::service('path_alias.manager')->getPathByAlias('/home');
$node = preg_match('#^/node/(\d+)$#', $path, $m) ? Node::load($m[1]) : NULL;
if (!$node) {
  echo "No /home page, skipping (40_pages.php creates it)\n";
  return;
}
$blocks = require __DIR__ . '/home.php';
$node->set('layout_builder__layout', [['section' => $section($blocks)]]);
$node->setNewRevision(TRUE);
$node->setRevisionLogMessage('Homepage rebuilt from the prototype');
$node->save();
$recordUsage($node);

// Short description for the homepage paint card (only when empty).
foreach (\Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'powder_paint', 'field_ral_code' => '9005']) as $paint) {
  if ($paint->get('field_subtitle')->isEmpty()) {
    $paint->set('field_subtitle', 'Матова муарова фактура з ефектом «наждачки». Для зовнішніх і внутрішніх робіт.')->save();
    echo "RAL 9005: short description set\n";
  }
}

// The hero and process line link to /chemistry#process: anchor the Хімія
// page's process line (same revision, the layout keeps its reference).
$chem = \Drupal::service('path_alias.manager')->getPathByAlias('/chemistry');
if (preg_match('#^/node/(\d+)$#', $chem, $m) && ($chem_node = Node::load($m[1]))) {
  foreach ($chem_node->get('layout_builder__layout')->getSections() as $s) {
    foreach ($s->getComponents() as $c) {
      $rid = $c->get('configuration')['block_revision_id'] ?? NULL;
      if ($c->getPluginId() === 'inline_block:process_line' && $rid && ($block = \Drupal::entityTypeManager()->getStorage('block_content')->loadRevision($rid)) && $block->get('field_anchor')->isEmpty()) {
        $block->set('field_anchor', 'process')->setNewRevision(FALSE);
        $block->save();
        echo "/chemistry process line anchored as #process\n";
      }
    }
  }
}
\Drupal::configFactory()->getEditable('system.site')->set('page.front', '/node/' . $node->id())->save();
echo "/home -> node/{$node->id()} rebuilt (" . count($blocks) . " blocks)\n";
