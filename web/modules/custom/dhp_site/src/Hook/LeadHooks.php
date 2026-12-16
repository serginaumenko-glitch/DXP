<?php

declare(strict_types=1);

namespace Drupal\dhp_site\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Url;
use Drupal\dhp_site\Entity\Lead;

/**
 * The lead email (sent by the lead form).
 */
final class LeadHooks {

  /**
   * Implements hook_mail().
   */
  #[Hook('mail')]
  public function mail(string $key, array &$message, array $params): void {
    $lead = $params['lead'] ?? NULL;
    if ($key !== 'lead' || !$lead instanceof Lead) {
      return;
    }
    $product = $lead->value('product');
    $message['subject'] = 'Нова заявка з сайту: ' . $lead->label() . ($product !== '' ? ' — ' . $product : '');
    $rows = [
      'Ім’я' => $lead->value('name'),
      'Телефон' => $lead->value('phone'),
      'Email' => $lead->value('email'),
      'Що потрібно' => $lead->needLabel(),
      'Товар' => $product,
      'Сторінка' => $lead->value('page'),
    ];
    foreach (array_filter($rows) as $label => $value) {
      $message['body'][] = "$label: $value";
    }
    if (($text = $lead->value('message')) !== '') {
      $message['body'][] = "\nПовідомлення:\n$text";
    }
    $message['body'][] = "\nУсі заявки: " . Url::fromRoute('entity.dhp_lead.collection', [], ['absolute' => TRUE])->toString();
  }

}
