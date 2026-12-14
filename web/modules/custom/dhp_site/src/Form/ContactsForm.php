<?php

declare(strict_types=1);

namespace Drupal\dhp_site\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Company contacts: phones, email, messengers, locations, footer texts.
 *
 * Plain fields only (no HTML). Header, footer, the Контакти page and CTA
 * bands all read from this config, so a number is changed in one place.
 */
final class ContactsForm extends ConfigFormBase {

  private const CONFIG = 'dhp_site.contacts';

  /**
   * Number of location rows shown in the form.
   */
  private const LOCATION_ROWS = 3;

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'dhp_site_contacts';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return [self::CONFIG];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config(self::CONFIG);

    $form['phones'] = [
      '#type' => 'details',
      '#title' => $this->t('Телефони'),
      '#open' => TRUE,
    ];
    $form['phones']['main_phone'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Основний телефон'),
      '#description' => $this->t('Як показувати на сайті, наприклад +38 (068) 184-91-82. Посилання для дзвінка створюється автоматично.'),
      '#default_value' => $config->get('main_phone'),
      '#maxlength' => 32,
      '#required' => TRUE,
    ];
    $form['phones']['extra_phones'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Додаткові телефони'),
      '#description' => $this->t('Один номер на рядок.'),
      '#default_value' => implode("\n", $config->get('extra_phones') ?? []),
      '#rows' => 4,
    ];

    $form['online'] = [
      '#type' => 'details',
      '#title' => $this->t('Email і месенджери'),
      '#open' => TRUE,
    ];
    $form['online']['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email'),
      '#default_value' => $config->get('email'),
      '#required' => TRUE,
    ];
    $form['online']['viber'] = [
      '#type' => 'url',
      '#title' => $this->t('Посилання Viber'),
      '#description' => $this->t('Наприклад viber://chat?number=%2B380681849182. Порожнє поле: Viber не показується.'),
      '#default_value' => $config->get('viber'),
    ];
    $form['online']['telegram'] = [
      '#type' => 'url',
      '#title' => $this->t('Посилання Telegram'),
      '#description' => $this->t('Наприклад https://t.me/username. Порожнє поле: Telegram не показується.'),
      '#default_value' => $config->get('telegram'),
    ];

    $form['locations'] = [
      '#type' => 'details',
      '#title' => $this->t('Адреси'),
      '#open' => TRUE,
      '#tree' => TRUE,
    ];
    $locations = $config->get('locations') ?? [];
    for ($i = 0; $i < self::LOCATION_ROWS; $i++) {
      $form['locations'][$i] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['container-inline']],
      ];
      $form['locations'][$i]['label'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Адреса @n', ['@n' => $i + 1]),
        '#default_value' => $locations[$i]['label'] ?? '',
        '#maxlength' => 120,
        '#size' => 40,
      ];
      $form['locations'][$i]['map_url'] = [
        '#type' => 'url',
        '#title' => $this->t('Посилання на карту'),
        '#default_value' => $locations[$i]['map_url'] ?? '',
        '#size' => 40,
      ];
    }

    $form['footer'] = [
      '#type' => 'details',
      '#title' => $this->t('Підвал'),
      '#open' => TRUE,
    ];
    $form['footer']['footer_text'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Опис компанії'),
      '#description' => $this->t('1–2 речення під логотипом. Без HTML.'),
      '#default_value' => $config->get('footer_text'),
      '#rows' => 3,
      '#maxlength' => 300,
    ];
    $form['footer']['trademark_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Рядок про торгові марки'),
      '#default_value' => $config->get('trademark_text'),
      '#maxlength' => 200,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $phones = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $form_state->getValue('extra_phones')))));

    $locations = [];
    foreach ((array) $form_state->getValue('locations') as $row) {
      $label = trim((string) ($row['label'] ?? ''));
      if ($label !== '') {
        $locations[] = ['label' => $label, 'map_url' => trim((string) ($row['map_url'] ?? ''))];
      }
    }

    $this->config(self::CONFIG)
      ->set('main_phone', trim((string) $form_state->getValue('main_phone')))
      ->set('extra_phones', $phones)
      ->set('email', trim((string) $form_state->getValue('email')))
      ->set('viber', trim((string) $form_state->getValue('viber')))
      ->set('telegram', trim((string) $form_state->getValue('telegram')))
      ->set('locations', $locations)
      ->set('footer_text', trim((string) $form_state->getValue('footer_text')))
      ->set('trademark_text', trim((string) $form_state->getValue('trademark_text')))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
