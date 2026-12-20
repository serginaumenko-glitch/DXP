<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Builder;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\dhp_blocks\BlockFields;
use Drupal\dhp_catalog\ProcessLine;
use Drupal\node\NodeInterface;

/**
 * The preparation line («Лінія підготовки»): compact (one row) or detailed.
 *
 * Steps: the block's own (field_steps), else those of the library block it
 * points to (field_line), else the built-in ones (ProcessLine). Placed as a
 * library block, the display mode (compact / detailed) of the placement wins
 * over the block's «Вигляд».
 */
final class ProcessLineBuilder extends BlockBuilderBase {

  public function __construct(
    BlockFields $fields,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($fields);
  }

  /**
   * {@inheritdoc}
   */
  public function build(BlockContentInterface $block, CacheableMetadata $cache, string $view_mode): array {
    $steps = $this->steps($block, $cache);
    $mode = in_array($view_mode, ['compact', 'detailed'], TRUE) ? $view_mode : ($this->fields->str($block, 'field_layout_mode') ?: 'compact');
    return $mode === 'detailed' ? $this->detailed($steps, $cache) : $this->compact($steps, $cache);
  }

  /**
   * Detailed line: every step with its products and their metals.
   *
   * @param list<array<string, mixed>> $steps
   *   Steps from steps().
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects cacheability.
   *
   * @return array<string, mixed>
   *   Render array.
   */
  private function detailed(array $steps, CacheableMetadata $cache): array {
    $f = $this->fields;
    $metals = $f->topTerms('metal', $cache);
    foreach ($steps as $i => $step) {
      $steps[$i]['products'] = array_map(function (NodeInterface $node) use ($f, $metals, $cache): array {
        $has = $node->hasField('field_metals') ? array_map('intval', array_column($node->get('field_metals')->getValue(), 'target_id')) : [];
        return [
          'url' => $f->entityUrl($node, $cache),
          'code' => (string) $node->label(),
          'title' => $f->str($node, 'field_subtitle'),
          'metals' => array_map(fn($metal) => [
            'symbol' => $f->str($metal, 'field_symbol'),
            'name' => (string) $metal->label(),
            'on' => in_array((int) $metal->id(), $has, TRUE),
          ], $metals),
        ];
      }, $step['products']);
    }
    return $this->component('dxp:process-detail', ['steps' => $steps]);
  }

  /**
   * Compact line: one row of steps linking to their first product.
   *
   * @param list<array<string, mixed>> $steps
   *   Steps from steps().
   * @param \Drupal\Core\Cache\CacheableMetadata $cache
   *   Collects cacheability.
   *
   * @return array<string, mixed>
   *   Render array.
   */
  private function compact(array $steps, CacheableMetadata $cache): array {
    $compact = [];
    foreach ($steps as $step) {
      $first = $step['products'][0] ?? NULL;
      $compact[] = [
        'number' => $step['number'],
        'title' => $step['title'],
        'text' => $step['text'],
        'meta' => $step['meta'],
        'product' => implode(', ', array_map(fn(NodeInterface $n) => (string) $n->label(), array_slice($step['products'], 0, 3))),
        'url' => $first ? $this->fields->entityUrl($first, $cache) : ($step['card']['url'] ?? $step['url'] ?? NULL),
      ];
    }
    return $this->component('dxp:process-stepper', ['steps' => $compact, 'variant' => 'links']);
  }

  /**
   * Steps of the line.
   *
   * @return list<array{number: string, title: string, text: ?string, meta: ?string, products: list<\Drupal\node\NodeInterface>, note: ?string, card: ?array, url?: ?string}>
   *   Steps; products are the viewable nodes of the step.
   */
  private function steps(BlockContentInterface $block, CacheableMetadata $cache): array {
    $f = $this->fields;
    $source = $block;
    $line = $block->hasField('field_line') ? $block->get('field_line')->entity : NULL;
    if ($block->get('field_steps')->isEmpty() && $line instanceof BlockContentInterface && !$line->get('field_steps')->isEmpty() && $f->viewable([$line], $cache)) {
      $source = $line;
    }

    $steps = [];
    foreach ($f->paragraphs($source, 'field_steps', $cache) as $i => $p) {
      $link = $f->link($p, 'field_link', $cache);
      $image = $f->images($p, 'field_image', 'thumbnail', $cache)[0] ?? NULL;
      $title = $f->str($p, 'field_title');
      $builtin = ProcessLine::stepOf($title);
      $steps[] = [
        'number' => sprintf('%02d', $i + 1),
        'title' => $title,
        // A step with neither products nor a link (e.g. «Промивка») links
        // where the built-in step of the same name does.
        'url' => $builtin ? ProcessLine::NOTES[$builtin - 1]['url'] : NULL,
        'text' => $f->str($p, 'field_text') ?: NULL,
        'meta' => $f->str($p, 'field_value') ?: NULL,
        'products' => $this->products($p, $cache),
        'note' => $f->str($p, 'field_answer') ?: NULL,
        'card' => $link ? [
          'title' => $link['title'],
          'text' => $f->str($p, 'field_note') ?: NULL,
          'url' => $link['url'],
          'image' => $image['src'] ?? NULL,
        ] : NULL,
      ];
    }
    return $steps ?: $this->builtInSteps($block, $cache);
  }

  /**
   * The built-in line (ProcessLine).
   *
   * Products: picked in the block (by their process step), else every
   * product of the step when «show products» is on.
   *
   * @return list<array<string, mixed>>
   *   Steps.
   */
  private function builtInSteps(BlockContentInterface $block, CacheableMetadata $cache): array {
    $by_step = [];
    foreach ($this->products($block, $cache) as $node) {
      if ($step = $this->lineStep($node)) {
        $by_step[$step][] = $node;
      }
    }
    if (!$by_step && $this->fields->bool($block, 'field_show_products')) {
      $cache->addCacheTags(['node_list:chemical', 'taxonomy_term_list:chem_process']);
      $storage = $this->entityTypeManager->getStorage('node');
      $ids = $storage->getQuery()
        ->accessCheck(TRUE)
        ->condition('type', 'chemical')
        ->condition('status', 1)
        ->condition('field_process.entity.field_line_step', 0, '>')
        ->sort('title')
        ->execute();
      foreach ($this->fields->viewable($storage->loadMultiple($ids), $cache) as $node) {
        if ($node instanceof NodeInterface && ($step = $this->lineStep($node))) {
          $by_step[$step][] = $node;
        }
      }
    }

    $image = $this->fields->images($block, 'field_image', 'thumbnail', $cache)[0] ?? NULL;
    $steps = [];
    foreach (ProcessLine::STEPS as $i => $title) {
      $note = ProcessLine::NOTES[$i];
      $steps[] = [
        'number' => sprintf('%02d', $i + 1),
        'title' => $title,
        'text' => $note['text'],
        'meta' => $note['meta'],
        'products' => $by_step[$i + 1] ?? [],
        'note' => $note['note'] ?? NULL,
        'card' => isset($note['card']) ? $note['card'] + ['image' => $image['src'] ?? NULL] : NULL,
        'url' => $note['url'],
      ];
    }
    return $steps;
  }

  /**
   * Viewable product nodes picked in field_nodes.
   *
   * @return list<\Drupal\node\NodeInterface>
   *   Nodes.
   */
  private function products(ContentEntityInterface $entity, CacheableMetadata $cache): array {
    return array_values(array_filter($this->fields->references($entity, 'field_nodes', $cache), fn($n) => $n instanceof NodeInterface));
  }

  /**
   * Line step of a paint preparation chemical, or 0.
   *
   * The step is the process term's field_line_step.
   */
  private function lineStep(FieldableEntityInterface $node): int {
    // Process terms are shared with galvanics (BLACK PASS is «Пасивація»):
    // only paint preparation products are on the line.
    $direction = $node->hasField('field_direction') ? $node->get('field_direction')->entity : NULL;
    if (!$direction || $direction->label() !== ProcessLine::DIRECTION) {
      return 0;
    }
    $process = $node->hasField('field_process') ? $node->get('field_process')->entity : NULL;
    return $process instanceof FieldableEntityInterface && $process->hasField('field_line_step') ? (int) $process->get('field_line_step')->value : 0;
  }

}
