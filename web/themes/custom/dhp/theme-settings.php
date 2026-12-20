<?php

/**
 * @file
 * Theme settings form for DHP.
 */

declare(strict_types=1);

use Drupal\Core\Extension\ThemeSettingsProvider;
use Drupal\Core\Form\FormStateInterface;

/**
 * Implements hook_form_FORM_ID_alter() for system_theme_settings.
 */
function dhp_form_system_theme_settings_alter(array &$form, FormStateInterface $form_state): void {
  $settings = \Drupal::service(ThemeSettingsProvider::class);
  $form['dhp_palette'] = [
    '#type' => 'details',
    '#title' => t('Палітра'),
    '#open' => TRUE,
    '#weight' => -10,
  ];
  $form['dhp_palette']['palette'] = [
    '#type' => 'select',
    '#title' => t('Палітра за замовчуванням'),
    '#options' => dhp_palettes(),
    '#default_value' => $settings->getSetting('palette', 'dhp') ?? 'steel',
    '#description' => t('Палітра, яку бачать відвідувачі, поки не оберуть іншу.'),
  ];
  $form['dhp_palette']['palette_switcher'] = [
    '#type' => 'checkbox',
    '#title' => t('Показувати відвідувачам перемикач палітри'),
    '#default_value' => $settings->getSetting('palette_switcher', 'dhp') ?? TRUE,
    '#description' => t('Кнопка «Палітра» в правому нижньому куті. Вибір відвідувача зберігається в його браузері.'),
  ];
}
