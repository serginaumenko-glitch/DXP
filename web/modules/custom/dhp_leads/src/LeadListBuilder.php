<?php

declare(strict_types=1);

namespace Drupal\dhp_leads;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Admin list of leads, newest first.
 */
final class LeadListBuilder extends EntityListBuilder {

  /**
   * {@inheritdoc}
   */
  protected $limit = 50;

  public function __construct(EntityTypeInterface $entity_type, EntityStorageInterface $storage, protected readonly DateFormatterInterface $dateFormatter) {
    parent::__construct($entity_type, $storage);
  }

  /**
   * {@inheritdoc}
   */
  public static function createInstance(ContainerInterface $container, EntityTypeInterface $entity_type): static {
    return new static($entity_type, $container->get('entity_type.manager')->getStorage($entity_type->id()), $container->get('date.formatter'));
  }

  /**
   * {@inheritdoc}
   */
  protected function getEntityIds(): array {
    return $this->getStorage()->getQuery()->accessCheck(TRUE)->sort('created', 'DESC')->pager($this->limit)->execute();
  }

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    return [
      'created' => $this->t('Дата'),
      'name' => $this->t('Ім’я'),
      'phone' => $this->t('Телефон'),
      'need' => $this->t('Що потрібно'),
      'product' => $this->t('Товар'),
    ] + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    /** @var \Drupal\dhp_leads\Entity\Lead $entity */
    return [
      'created' => $this->dateFormatter->format((int) $entity->get('created')->value, 'short'),
      'name' => $entity->toLink(),
      'phone' => $entity->get('phone')->value,
      'need' => $entity->get('need')->value ? ($entity::NEEDS[$entity->get('need')->value] ?? '') : '',
      'product' => $entity->get('product')->value,
    ] + parent::buildRow($entity);
  }

  /**
   * {@inheritdoc}
   */
  public function render(): array {
    $build = parent::render();
    $build['table']['#empty'] = $this->t('Заявок ще немає.');
    return $build;
  }

}
