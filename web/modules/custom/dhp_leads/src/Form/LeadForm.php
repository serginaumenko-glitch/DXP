<?php

declare(strict_types=1);

namespace Drupal\dhp_leads\Form;

use Drupal\Component\Utility\Crypt;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\PrivateKey;
use Drupal\Core\Url;
use Drupal\dhp_leads\Entity\Lead;
use Drupal\dhp_site\SiteData;

/**
 * The lead form (#request, #service-request).
 *
 * Spam protection without contrib: a hidden trap field, a signed form
 * timestamp (min. fill time) and a flood limit per IP.
 */
final class LeadForm extends FormBase {

  use AutowireTrait;

  private const MIN_SECONDS = 3;
  private const FLOOD_LIMIT = 5;
  private const FLOOD_WINDOW = 3600;

  public function __construct(
    private readonly FloodInterface $flood,
    private readonly MailManagerInterface $mailManager,
    private readonly PrivateKey $privateKey,
    private readonly SiteData $siteData,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'dhp_lead_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param string $anchor
   *   Section anchor, used for the redirect after submit.
   * @param string|null $need
   *   Preselected «Що потрібно».
   */
  public function buildForm(array $form, FormStateInterface $form_state, string $anchor = 'request', ?string $need = NULL): array {
    $product = mb_substr(trim((string) $this->getRequest()->query->get('product', '')), 0, 255);
    $form['#attributes']['class'][] = 'dhp-lead-form';
    $form['#cache']['contexts'][] = 'url.query_args:product';
    $form_state->set('anchor', $anchor);

    $form['name'] = ['#type' => 'textfield', '#title' => $this->t('Ім’я'), '#required' => TRUE, '#maxlength' => 120, '#attributes' => ['autocomplete' => 'name']];
    $form['phone'] = ['#type' => 'tel', '#title' => $this->t('Телефон'), '#required' => TRUE, '#maxlength' => 40, '#attributes' => ['autocomplete' => 'tel', 'placeholder' => '+38 (0__) ___-__-__']];
    $form['email'] = ['#type' => 'email', '#title' => $this->t('Email'), '#maxlength' => 254, '#attributes' => ['autocomplete' => 'email']];
    $form['need'] = ['#type' => 'select', '#title' => $this->t('Що потрібно'), '#options' => Lead::NEEDS, '#empty_option' => $this->t('— Оберіть —'), '#default_value' => $product ? NULL : $need];
    if ($product) {
      $form['product'] = ['#type' => 'textfield', '#title' => $this->t('Товар'), '#default_value' => $product, '#maxlength' => 255];
    }
    $form['message'] = ['#type' => 'textarea', '#title' => $this->t('Повідомлення'), '#rows' => 4, '#maxlength' => 2000, '#description' => $this->t('Метал, деталі, обсяги, модель обладнання або артикул — що знаєте.')];

    // Trap: hidden from people, filled in by bots.
    $form['website'] = ['#type' => 'textfield', '#title' => 'Website', '#attributes' => ['tabindex' => '-1', 'autocomplete' => 'off'], '#wrapper_attributes' => ['class' => ['dhp-trap'], 'aria-hidden' => 'true']];
    $ts = (string) time();
    $form['ts'] = ['#type' => 'hidden', '#value' => $ts . '.' . $this->sign($ts)];

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Надіслати заявку')];
    $form['actions']['note'] = ['#markup' => '<p class="dhp-lead-note">' . $this->t('Ми зателефонуємо, щоб уточнити деталі.') . '</p>'];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $spam = (string) $form_state->getValue('website') !== '';
    [$ts, $sig] = array_pad(explode('.', (string) $this->getRequest()->request->get('ts', '')), 2, '');
    if (!ctype_digit($ts) || !hash_equals($this->sign($ts), $sig) || time() - (int) $ts < self::MIN_SECONDS) {
      $spam = TRUE;
    }
    if ($spam) {
      $form_state->setErrorByName('', $this->t('Не вдалося надіслати заявку. Спробуйте ще раз або зателефонуйте нам.'));
      return;
    }
    if (!$this->flood->isAllowed('dhp_leads.submit', self::FLOOD_LIMIT, self::FLOOD_WINDOW)) {
      $form_state->setErrorByName('', $this->t('Забагато заявок з вашої адреси. Спробуйте пізніше або зателефонуйте нам.'));
      return;
    }
    $digits = preg_replace('/\D+/', '', (string) $form_state->getValue('phone'));
    if (strlen($digits) < 9 || strlen($digits) > 15) {
      $form_state->setErrorByName('phone', $this->t('Вкажіть номер телефону, наприклад +38 068 184 91 82.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->flood->register('dhp_leads.submit', self::FLOOD_WINDOW);
    $page = $this->getRequest()->getPathInfo();
    $lead = Lead::create([
      'name' => trim((string) $form_state->getValue('name')),
      'phone' => trim((string) $form_state->getValue('phone')),
      'email' => trim((string) $form_state->getValue('email')),
      'need' => $form_state->getValue('need') ?: NULL,
      'product' => trim((string) $form_state->getValue('product', '')),
      'message' => trim((string) $form_state->getValue('message')),
      'page' => $page,
    ]);
    $lead->save();

    $to = $this->siteData->contacts(new CacheableMetadata())['email'];
    if ($to) {
      $this->mailManager->mail('dhp_leads', 'lead', $to, 'uk', ['lead' => $lead], $lead->get('email')->value ?: NULL);
    }
    $this->messenger()->addStatus($this->t('Дякуємо! Заявку отримано — зателефонуємо найближчим часом.'));
    $form_state->setRedirectUrl(Url::fromUserInput($page, ['fragment' => $form_state->get('anchor') ?: 'request']));
  }

  /**
   * HMAC of the form timestamp.
   */
  private function sign(string $ts): string {
    return Crypt::hmacBase64('dhp_lead:' . $ts, $this->privateKey->get());
  }

}
