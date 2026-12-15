<?php
// Rebuilds /powder-paints from paints.php (the prototype page) and frames the
// catalog pages' CTA in their main section (the band now frames itself).
use Drupal\node\Entity\Node;

require __DIR__ . '/helpers.php';

$aliases = \Drupal::service('path_alias.manager');
$node = preg_match('#^/node/(\d+)$#', $aliases->getPathByAlias('/powder-paints'), $m) ? Node::load($m[1]) : NULL;
if ($node) {
  $blocks = require __DIR__ . '/paints.php';
  $node->set('layout_builder__layout', [['section' => $section($blocks)]]);
  $node->setNewRevision(TRUE);
  $node->setRevisionLogMessage('«Порошкові фарби» rebuilt from the prototype');
  $node->save();
  $recordUsage($node);
  echo "/powder-paints -> node/{$node->id()} rebuilt (" . count($blocks) . " blocks)\n";
}

// A CTA band alone in a second, framed section: move it into the first one.
foreach (['/equipment-catalog', '/chemistry-catalog'] as $alias) {
  $page = preg_match('#^/node/(\d+)$#', $aliases->getPathByAlias($alias), $m) ? Node::load($m[1]) : NULL;
  $sections = $page ? $page->get('layout_builder__layout')->getSections() : [];
  if (count($sections) !== 2) {
    continue;
  }
  $components = $sections[1]->getComponents();
  $only_cta = count($components) === 1 && reset($components)->getPluginId() === 'inline_block:cta_band';
  if (!$only_cta) {
    continue;
  }
  $cta = reset($components);
  $sections[1]->removeComponent($cta->getUuid());
  $sections[0]->appendComponent($cta->setRegion('content'));
  $page->set('layout_builder__layout', [$sections[0]]);
  $page->setNewRevision(TRUE);
  $page->setRevisionLogMessage('CTA band moved into the main section');
  $page->save();
  echo "$alias: CTA band moved into the main section\n";
}
