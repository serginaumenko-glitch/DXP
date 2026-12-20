<?php

declare(strict_types=1);

namespace Drupal\dhp_site\Form;

use Drupal\Component\Utility\Crypt;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\Form\BaseFormIdInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\PrivateKey;
use Drupal\Core\Url;
use Drupal\dhp_site\Entity\Lead;
use Drupal\dhp_site\SiteData;
use Drupal\node\NodeInterface;

/**
 * The lead form (#request, #quote, #service-request).
 *
 * Saves a Lead and emails it to the company address (SiteData contacts).
 * Spam protection without contrib: a hidden trap field, a signed form
 * timestamp (minimum fill time) and a flood limit per IP.
 *
 * Build instances with \Drupal\dhp_site\LeadForms.
 */
final class LeadForm extends FormBase implements BaseFormIdInterface {

  use AutowireTrait;

  /**
   * Faster than this (seconds) is a bot.
   */
  private const MIN_SECONDS = 3;

  /**
   * Submissions per IP and window.
   */
  private const FLOOD_LIMIT = 5;

  /**
   * Flood window, seconds.
   */
  private const FLOOD_WINDOW = 3600;

  /**
   * Flood event name.
   */
  private const FLOOD_EVENT = 'dhp_site.lead';

  /**
   * Section anchor of this instance; part of the form ID.
   */
  protected string $anchor = SiteData::REQUEST_ANCHOR;

  public function __construct(
    protected readonly FloodInterface $flood,
    protected readonly MailManagerInterface $mailManager,
    protected readonly PrivateKey $privateKey,
    protected readonly SiteData $siteData,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getBaseFormId(): string {
    return 'dhp_lead_form';
  }

  /**
   * {@inheritdoc}
   *
   * One ID per anchor, so two lead forms on a page do not process each
   * other's submissions.
   */
  public function getFormId(): string {
    $suffix = preg_replace('/[^a-z0-9_]+/', '_', strtolower($this->anchor));
    return $suffix === SiteData::REQUEST_ANCHOR ? 'dhp_lead_form' : 'dhp_lead_form__' . $suffix;
  }

  /**
   * Sets the section anchor (before the form is built).
   */
  public function forAnchor(string $anchor): static {
    $this->anchor = $anchor;
    return $this;
  }

  /**
   * Builds the lead form.
   *
   * @param array $form
   *   The form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param string|null $need
   *   Preselected «Що потрібно».
   * @param string|null $product_name
   *   Product the request is about (when not in ?product=).
   *
   * @return array
   *   The form.
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?string $need = NULL, ?string $product_name = NULL): array {
    $product = mb_substr(trim((string) $this->getRequest()->query->get('product', '')), 0, 255) ?: (string) $product_name;
    $form['#attributes']['class'][] = 'dhp-lead-form';
    $form['#cache']['contexts'][] = 'url.query_args:product';

    $form['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Ім’я'),
      '#required' => TRUE,
      '#maxlength' => 120,
      '#attributes' => ['autocomplete' => 'name', 'placeholder' => $this->t('Як до вас звертатися')],
    ];
    $form['phone'] = [
      '#type' => 'tel',
      '#title' => $this->t('Телефон'),
      '#required' => TRUE,
      '#maxlength' => 40,
      '#attributes' => ['autocomplete' => 'tel', 'placeholder' => '+380'],
    ];
    $form['need'] = [
      '#type' => 'select',
      '#title' => $this->t('Що потрібно'),
    ] + $this->needOptions($form, $product, $need);
    if ($product !== '') {
      // Shown in the «need» option already; kept for the lead, not editable.
      $form['product'] = ['#type' => 'value', '#value' => $product];
    }
    $form['message'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Деталі <span class="font-normal text-muted">(необов’язково)</span>'),
      '#rows' => 3,
      '#maxlength' => 2000,
      '#attributes' => ['placeholder' => $this->t('Метал, розміри деталей, обсяг на місяць, артикул')],
    ];

    // Trap: hidden from people (dhp.css), filled in by bots.
    $form['website'] = [
      '#type' => 'textfield',
      '#title' => 'Website',
      '#attributes' => ['tabindex' => '-1', 'autocomplete' => 'off'],
      '#wrapper_attributes' => ['class' => ['dhp-trap'], 'aria-hidden' => 'true'],
    ];
    $ts = (string) time();
    $form['ts'] = ['#type' => 'hidden', '#value' => $ts . '.' . $this->sign($ts)];

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Надіслати заявку')];
    $form['actions']['note'] = ['#markup' => '<p class="dhp-lead-note">' . $this->t('Ми зателефонуємо, щоб уточнити деталі') . '</p>'];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if ($this->isSpam($form_state)) {
      $form_state->setErrorByName('', $this->t('Не вдалося надіслати заявку. Спробуйте ще раз або зателефонуйте нам.'));
      return;
    }
    if (!$this->flood->isAllowed(self::FLOOD_EVENT, self::FLOOD_LIMIT, self::FLOOD_WINDOW)) {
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
    $this->flood->register(self::FLOOD_EVENT, self::FLOOD_WINDOW);
    $page = $this->getRequest()->getPathInfo();
    $lead = Lead::create([
      'name' => trim((string) $form_state->getValue('name')),
      'phone' => trim((string) $form_state->getValue('phone')),
      'need' => $form_state->getValue('need') ?: NULL,
      'product' => trim((string) $form_state->getValue('product', '')),
      'message' => trim((string) $form_state->getValue('message')),
      'page' => $page,
    ]);
    $lead->save();

    $to = $this->siteData->contacts(new CacheableMetadata())['email'];
    if ($to) {
      $this->mailManager->mail('dhp_site', 'lead', $to, 'uk', ['lead' => $lead]);
    }
    $this->messenger()->addStatus($this->t('Дякуємо! Заявку отримано — зателефонуємо найближчим часом.'));
    $form_state->setRedirectUrl(Url::fromUserInput($page, ['fragment' => $this->anchor]));
  }

  /**
   * The «Що потрібно» options and default.
   *
   * «Price and availability» of the product or page comes first; there is
   * no «other».
   *
   * @param array $form
   *   The form, for its cache contexts.
   * @param string $product
   *   The product from the query or the caller.
   * @param string|null $need
   *   Preselected need.
   *
   * @return array{'#options': array<string, string>, '#default_value': string}
   *   Element properties.
   */
  private function needOptions(array &$form, string $product, ?string $need): array {
    $options = array_diff_key(Lead::NEEDS, ['other' => TRUE]);
    $node = $this->getRouteMatch()->getParameter('node');
    $subject = $product ?: ($need && $node instanceof NodeInterface ? (string) $node->label() : '');
    if ($subject !== '') {
      $options['price'] .= ': ' . $subject;
      $form['#cache']['contexts'][] = 'route';
    }
    else {
      unset($options['price']);
    }
    $default = $product !== '' ? 'price' : $need;
    return [
      '#options' => $options,
      '#default_value' => isset($options[$default]) ? $default : array_key_first($options),
    ];
  }

  /**
   * Whether the submission looks automated: trap filled, too fast or forged.
   */
  private function isSpam(FormStateInterface $form_state): bool {
    if ((string) $form_state->getValue('website') !== '') {
      return TRUE;
    }
    // The element's #value is the new timestamp: read the submitted one.
    [$ts, $sig] = array_pad(explode('.', (string) ($form_state->getUserInput()['ts'] ?? '')), 2, '');
    return !ctype_digit($ts) || !hash_equals($this->sign($ts), $sig) || time() - (int) $ts < self::MIN_SECONDS;
  }

  /**
   * HMAC of the form timestamp.
   */
  private function sign(string $ts): string {
    return Crypt::hmacBase64('dhp_lead:' . $ts, $this->privateKey->get());
  }

}
