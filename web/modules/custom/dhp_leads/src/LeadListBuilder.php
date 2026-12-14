<?php

declare(strict_types=1);

namespace Drupal\dhp_leads;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;

/**
 * Admin list of leads, newest first.
 */
final class LeadListBuilder extends EntityListBuilder {

  protected $limit = 50;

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
    return ['created' => $this->t('Дата'), 'name' => $this->t('Ім’я'), 'phone' => $this->t('Телефон'), 'need' => $this->t('Що потрібно'), 'product' => $this->t('Товар')] + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    /** @var \Drupal\dhp_leads\Entity\Lead $entity */
    return [
      'created' => \Drupal::service('date.formatter')->format((int) $entity->get('created')->value, 'short'),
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
