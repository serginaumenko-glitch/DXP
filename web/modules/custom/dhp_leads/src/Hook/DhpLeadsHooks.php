<?php

declare(strict_types=1);

namespace Drupal\dhp_leads\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Url;

/**
 * Lead email.
 */
final class DhpLeadsHooks {

  /**
   * Implements hook_mail().
   */
  #[Hook('mail')]
  public function mail(string $key, array &$message, array $params): void {
    if ($key !== 'lead') {
      return;
    }
    /** @var \Drupal\dhp_leads\Entity\Lead $lead */
    $lead = $params['lead'];
    $need = $lead->get('need')->value;
    $message['subject'] = 'Нова заявка з сайту: ' . $lead->label() . ($lead->get('product')->value ? ' — ' . $lead->get('product')->value : '');
    $rows = [
      'Ім’я' => $lead->label(),
      'Телефон' => $lead->get('phone')->value,
      'Email' => $lead->get('email')->value,
      'Що потрібно' => $need ? ($lead::NEEDS[$need] ?? $need) : '',
      'Товар' => $lead->get('product')->value,
      'Сторінка' => $lead->get('page')->value,
    ];
    foreach (array_filter($rows) as $label => $value) {
      $message['body'][] = "$label: $value";
    }
    if ($text = $lead->get('message')->value) {
      $message['body'][] = "\nПовідомлення:\n$text";
    }
    $message['body'][] = "\nУсі заявки: " . Url::fromRoute('entity.dhp_lead.collection', [], ['absolute' => TRUE])->toString();
  }

}
