<?php

declare(strict_types=1);

namespace Drupal\dhp_blocks\Hook;

use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\dhp_blocks\BlockData;
use Drupal\dhp_blocks\Builder\CatalogBuilder;
use Drupal\views\ViewExecutable;

/**
 * Renders DHP block types with components; simplifies the block form.
 */
final class DhpBlocksHooks {

  public function __construct(
    private readonly BlockData $blocks,
    private readonly CatalogBuilder $catalog,
    private readonly EntityTypeBundleInfoInterface $bundleInfo,
  ) {}

  /**
   * Implements hook_block_content_view().
   */
  #[Hook('block_content_view')]
  public function blockContentView(array &$build, BlockContentInterface $block, EntityViewDisplayInterface $display, string $view_mode): void {
    if (!$this->blocks->handles($block->bundle())) {
      return;
    }
    // Fields are not rendered one by one: the component is the output.
    foreach ($block->getFields() as $name => $field) {
      unset($build[$name]);
    }
    $build['dhp'] = $this->blocks->build($block, $view_mode);
  }

  /**
   * Implements hook_views_pre_view(): catalog texts on AJAX requests.
   */
  #[Hook('views_pre_view')]
  public function viewsPreView(ViewExecutable $view, string $display_id, array &$args): void {
    // $args is $view->args: on AJAX requests its first item is the block ID.
    if ($display_id === CatalogBuilder::DISPLAY) {
      $this->catalog->settings($view);
    }
  }

  /**
   * Implements hook_form_FORM_ID_alter() for the inline block form.
   *
   * For DHP block types, hides the block title inputs: the admin label is
   * taken from the heading, so editors do not type it twice.
   */
  #[Hook('form_layout_builder_add_block_alter')]
  #[Hook('form_layout_builder_update_block_alter')]
  public function inlineBlockFormAlter(array &$form, FormStateInterface $form_state): void {
    $block = $form['settings']['block_form']['#block'] ?? NULL;
    if (!$block instanceof BlockContentInterface || !$this->blocks->handles($block->bundle())) {
      return;
    }
    $type_label = (string) ($this->bundleInfo->getBundleInfo('block_content')[$block->bundle()]['label'] ?? $block->bundle());
    $form['settings']['#dhp_type_label'] = $type_label;
    $form['settings']['label_display']['#access'] = FALSE;
    $form['settings']['label_display']['#default_value'] = FALSE;
    $form['settings']['label']['#access'] = FALSE;
    $form['settings']['label']['#required'] = FALSE;
    $form['settings']['label']['#default_value'] = ($form['settings']['label']['#default_value'] ?? '') ?: $type_label;
    array_unshift($form['#validate'], [self::class, 'labelFromHeading']);
  }

  /**
   * Validate callback: sets the admin label from the heading field.
   *
   * Without a heading, the block type's name.
   */
  public static function labelFromHeading(array &$form, FormStateInterface $form_state): void {
    $values = $form_state->getValue(['settings', 'block_form']) ?? [];
    $heading = trim((string) ($values['field_heading'][0]['value'] ?? ''));
    $label = $heading ?: (string) ($form['settings']['#dhp_type_label'] ?? 'DHP');
    $form_state->setValue(['settings', 'label'], mb_substr($label, 0, 120));
  }

}
