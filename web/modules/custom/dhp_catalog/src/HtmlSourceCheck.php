<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog;

use Drupal\Core\Entity\Display\EntityFormDisplayInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\filter\FilterFormatInterface;

/**
 * Finds formatted text fields on which editors could edit HTML source.
 *
 * Formatted text (text, text_long, text_with_summary) is allowed, but every
 * text format an editor can pick on it must keep HTML out of their hands:
 * a CKEditor 5 toolbar without «Source» (sourceEditing), or no editor and
 * HTML escaped (like «Простий текст»). An editor-less format that renders
 * HTML is a raw-HTML textarea and counts as source editing.
 */
final class HtmlSourceCheck {

  /**
   * Entity types editors fill in.
   */
  public const ENTITY_TYPES = ['node', 'paragraph', 'block_content', 'taxonomy_term'];

  /**
   * Formatted (text-format) field types.
   */
  public const FORMATTED_TYPES = ['text', 'text_long', 'text_with_summary'];

  public function __construct(
    private readonly EntityFieldManagerInterface $entityFieldManager,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Formatted fields editors can fill in that allow a source-editing format.
   *
   * A field without «allowed formats» allows every enabled format.
   *
   * @return list<string>
   *   «entity_type.bundle.field: Format, Format» strings.
   */
  public function findings(): array {
    $source_formats = $this->sourceFormats();
    if (!$source_formats) {
      return [];
    }
    $found = [];
    foreach ($this->entityFieldManager->getFieldMap() as $entity_type => $fields) {
      if (!in_array($entity_type, self::ENTITY_TYPES, TRUE)) {
        continue;
      }
      foreach ($fields as $name => $info) {
        if (!in_array($info['type'], self::FORMATTED_TYPES, TRUE)) {
          continue;
        }
        foreach ($info['bundles'] as $bundle) {
          if (!$this->onForm($entity_type, $bundle, $name)) {
            continue;
          }
          $definition = $this->entityFieldManager->getFieldDefinitions($entity_type, $bundle)[$name] ?? NULL;
          $allowed = $definition ? (array) ($definition->getSetting('allowed_formats') ?? []) : [];
          $bad = $allowed ? array_intersect_key($source_formats, array_flip($allowed)) : $source_formats;
          if ($bad) {
            $found[] = "$entity_type.$bundle.$name: " . implode(', ', $bad);
          }
        }
      }
    }
    return $found;
  }

  /**
   * Enabled text formats that let editors edit HTML source.
   *
   * @return array<string, string>
   *   Format ID => label.
   */
  public function sourceFormats(): array {
    $editors = $this->entityTypeManager->hasDefinition('editor') ? $this->entityTypeManager->getStorage('editor') : NULL;
    $formats = [];
    /** @var \Drupal\filter\FilterFormatInterface $format */
    foreach ($this->entityTypeManager->getStorage('filter_format')->loadByProperties(['status' => TRUE]) as $id => $format) {
      $editor = $editors?->load($id);
      if ($editor ? $this->hasSourceButton($editor->get('settings')) : !$this->escapesHtml($format)) {
        $formats[(string) $id] = (string) $format->label();
      }
    }
    return $formats;
  }

  /**
   * Whether an editor toolbar has the «Source» button.
   *
   * @param array<string, mixed>|null $settings
   *   Editor settings.
   */
  private function hasSourceButton(?array $settings): bool {
    return in_array('sourceEditing', $settings['toolbar']['items'] ?? [], TRUE);
  }

  /**
   * Whether a format shows text as typed (HTML escaped).
   */
  private function escapesHtml(FilterFormatInterface $format): bool {
    $filters = $format->filters();
    return $filters->has('filter_html_escape') && !empty($filters->get('filter_html_escape')->getConfiguration()['status']);
  }

  /**
   * Whether the field is on the default edit form of the bundle.
   *
   * A field hidden from the form (e.g. the core term Description) cannot be
   * filled in by editors.
   */
  private function onForm(string $entity_type, string $bundle, string $field): bool {
    $form = $this->entityTypeManager->getStorage('entity_form_display')->load("$entity_type.$bundle.default");
    return !$form instanceof EntityFormDisplayInterface || $form->getComponent($field) !== NULL;
  }

}
