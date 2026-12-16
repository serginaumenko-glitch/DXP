<?php

declare(strict_types=1);

namespace Drupal\dhp_site\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\ContentEntityDeleteForm;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\dhp_site\LeadListBuilder;

/**
 * A submitted request (заявка) from the lead form.
 *
 * Admin pages under /admin/content/leads; the routes come from the route
 * provider.
 */
#[ContentEntityType(
  id: 'dhp_lead',
  label: new TranslatableMarkup('Заявка'),
  label_collection: new TranslatableMarkup('Заявки'),
  entity_keys: ['id' => 'id', 'uuid' => 'uuid', 'label' => 'name'],
  handlers: [
    'list_builder' => LeadListBuilder::class,
    'form' => ['delete' => ContentEntityDeleteForm::class],
    'route_provider' => ['html' => AdminHtmlRouteProvider::class],
  ],
  links: [
    'canonical' => '/admin/content/leads/{dhp_lead}',
    'delete-form' => '/admin/content/leads/{dhp_lead}/delete',
    'collection' => '/admin/content/leads',
  ],
  admin_permission: 'administer dhp leads',
  base_table: 'dhp_lead',
)]
final class Lead extends ContentEntityBase {

  /**
   * Options of «Що потрібно».
   */
  public const NEEDS = [
    'price' => 'Ціна та наявність',
    'chemistry' => 'Підбір хімії для підготовки поверхні',
    'equipment' => 'Обладнання Gema: підбір і ціна',
    'parts' => 'Запчастини Gema за артикулом',
    'paint' => 'Порошкова фарба',
    'service' => 'Сервіс і ремонт',
    'other' => 'Інше',
  ];

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);
    $fields['name'] = self::stringField('Ім’я', 120)->setRequired(TRUE);
    $fields['phone'] = self::stringField('Телефон', 40)->setRequired(TRUE);
    $fields['email'] = BaseFieldDefinition::create('email')
      ->setLabel('Email')
      ->setDisplayOptions('view', ['label' => 'inline', 'type' => 'basic_string']);
    $fields['need'] = BaseFieldDefinition::create('list_string')
      ->setLabel('Що потрібно')
      ->setSetting('allowed_values', self::NEEDS)
      ->setDisplayOptions('view', ['label' => 'inline', 'type' => 'list_default']);
    $fields['product'] = self::stringField('Товар', 255);
    $fields['message'] = BaseFieldDefinition::create('string_long')
      ->setLabel('Повідомлення')
      ->setDisplayOptions('view', ['label' => 'above', 'type' => 'basic_string']);
    $fields['page'] = self::stringField('Сторінка', 512);
    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel('Надіслано')
      ->setDisplayOptions('view', ['label' => 'inline', 'type' => 'timestamp']);
    return $fields;
  }

  /**
   * Plain value of a field ('' when empty).
   */
  public function value(string $field): string {
    return trim((string) $this->get($field)->value);
  }

  /**
   * Label of «Що потрібно» ('' when not chosen).
   */
  public function needLabel(): string {
    $need = $this->value('need');
    return $need === '' ? '' : (self::NEEDS[$need] ?? $need);
  }

  /**
   * A single-line text field shown inline.
   */
  private static function stringField(string $label, int $max_length): BaseFieldDefinition {
    return BaseFieldDefinition::create('string')
      ->setLabel($label)
      ->setSetting('max_length', $max_length)
      ->setDisplayOptions('view', ['label' => 'inline', 'type' => 'string']);
  }

}
