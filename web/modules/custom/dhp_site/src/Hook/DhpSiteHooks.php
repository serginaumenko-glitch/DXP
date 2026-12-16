<?php

declare(strict_types=1);

namespace Drupal\dhp_site\Hook;

use Drupal\Core\Entity\EntityFormInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\dhp_site\SiteData;
use Drupal\link\LinkItemInterface;
use Drupal\menu_link_content\MenuLinkContentInterface;

/**
 * Hook implementations for dhp_site.
 */
final class DhpSiteHooks {

  use StringTranslationTrait;

  /**
   * Fields added to menu links (mega-menu extras). Plain values only.
   */
  public const MENU_FIELDS = [
    'dhp_image',
    'dhp_overview_label',
    'dhp_promo_eyebrow',
    'dhp_promo_title',
    'dhp_promo_link',
  ];

  /**
   * Implements hook_entity_base_field_info().
   *
   * @return array<string, \Drupal\Core\Field\BaseFieldDefinition>
   *   Base fields.
   */
  #[Hook('entity_base_field_info')]
  public function entityBaseFieldInfo(EntityTypeInterface $entity_type): array {
    if ($entity_type->id() !== 'menu_link_content') {
      return [];
    }
    $fields = [];

    $fields['dhp_image'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel($this->t('Зображення'))
      ->setDescription($this->t('Мініатюра пункту в мега-меню (необов’язково).'))
      ->setSetting('target_type', 'media')
      ->setSetting('handler', 'default:media')
      ->setSetting('handler_settings', ['target_bundles' => ['image' => 'image']])
      ->setDisplayOptions('form', ['type' => 'media_library_widget', 'weight' => 20])
      ->setDisplayConfigurable('form', TRUE);

    $fields['dhp_overview_label'] = BaseFieldDefinition::create('string')
      ->setLabel($this->t('Назва посилання на розділ у мобільному меню'))
      ->setDescription($this->t('Лише для пунктів з підпунктами, наприклад «Усе обладнання». Порожнє поле: «Огляд розділу».'))
      ->setSetting('max_length', 60)
      ->setDisplayOptions('form', ['type' => 'string_textfield', 'weight' => 21])
      ->setDisplayConfigurable('form', TRUE);

    $fields['dhp_promo_eyebrow'] = BaseFieldDefinition::create('string')
      ->setLabel($this->t('Промо: надзаголовок'))
      ->setDescription($this->t('Дрібний текст над заголовком промо-блоку, наприклад «Gema · Швейцарія».'))
      ->setSetting('max_length', 60)
      ->setDisplayOptions('form', ['type' => 'string_textfield', 'weight' => 22])
      ->setDisplayConfigurable('form', TRUE);

    $fields['dhp_promo_title'] = BaseFieldDefinition::create('string')
      ->setLabel($this->t('Промо: заголовок'))
      ->setDescription($this->t('Заповнено: промо-блок праворуч у мега-меню. Порожньо: посилання промо показується смугою внизу.'))
      ->setSetting('max_length', 120)
      ->setDisplayOptions('form', ['type' => 'string_textfield', 'weight' => 23])
      ->setDisplayConfigurable('form', TRUE);

    $fields['dhp_promo_link'] = BaseFieldDefinition::create('link')
      ->setLabel($this->t('Промо: посилання'))
      ->setSetting('link_type', LinkItemInterface::LINK_GENERIC)
      ->setSetting('title', DRUPAL_REQUIRED)
      ->setDisplayOptions('form', ['type' => 'link_default', 'weight' => 24])
      ->setDisplayConfigurable('form', TRUE);

    return $fields;
  }

  /**
   * Implements hook_theme().
   *
   * @return array<string, array<string, mixed>>
   *   Theme hooks.
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      'dhp_site_header' => [
        'variables' => [
          'branding' => [],
          'contacts' => [],
          'menu' => [],
          'front_url' => '/',
          'search_url' => '/search',
          'consult_url' => SiteData::requestUrl(),
        ],
      ],
      'dhp_site_footer' => [
        'variables' => [
          'branding' => [],
          'contacts' => [],
          'columns' => [],
          'year' => '',
        ],
      ],
    ];
  }

  /**
   * Implements hook_form_BASE_FORM_ID_alter() for menu_link_content_form.
   *
   * Groups the mega-menu fields and shows them only for the main menu.
   */
  #[Hook('form_menu_link_content_form_alter')]
  public function menuLinkContentFormAlter(array &$form, FormStateInterface $form_state): void {
    $form_object = $form_state->getFormObject();
    $entity = $form_object instanceof EntityFormInterface ? $form_object->getEntity() : NULL;
    if (!$entity instanceof MenuLinkContentInterface) {
      return;
    }
    $is_main = $entity->getMenuName() === 'main';
    $form['dhp_mega'] = [
      '#type' => 'details',
      '#title' => $this->t('Мега-меню'),
      '#description' => $this->t('Додаткові поля для головного меню. Пункти другого рівня можуть мати зображення та опис (поле «Опис» вище).'),
      '#open' => FALSE,
      '#weight' => 20,
      '#access' => $is_main,
    ];
    foreach (self::MENU_FIELDS as $field) {
      if (isset($form[$field])) {
        $form[$field]['#group'] = 'dhp_mega';
        if (!$is_main) {
          $form[$field]['#access'] = FALSE;
        }
      }
    }
  }

}
