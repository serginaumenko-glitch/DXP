<?php

/**
 * @file
 * Theme settings form for DXP.
 */

declare(strict_types=1);

use Drupal\Core\Extension\ThemeSettingsProvider;
use Drupal\Core\Form\FormStateInterface;

/**
 * Implements hook_form_FORM_ID_alter() for system_theme_settings.
 */
function dxp_form_system_theme_settings_alter(array &$form, FormStateInterface $form_state): void {
  $settings = \Drupal::service(ThemeSettingsProvider::class);
  $form['dxp_palette'] = [
    '#type' => 'details',
    '#title' => t('Палітра'),
    '#open' => TRUE,
    '#weight' => -10,
  ];
  $form['dxp_palette']['palette'] = [
    '#type' => 'select',
    '#title' => t('Палітра за замовчуванням'),
    '#options' => dxp_palettes(),
    '#default_value' => $settings->getSetting('palette', 'dxp') ?? 'steel',
    '#description' => t('Палітра, яку бачать відвідувачі, поки не оберуть іншу.'),
  ];
  $form['dxp_palette']['palette_switcher'] = [
    '#type' => 'checkbox',
    '#title' => t('Показувати відвідувачам перемикач палітри'),
    '#default_value' => $settings->getSetting('palette_switcher', 'dxp') ?? TRUE,
    '#description' => t('Кнопка «Палітра» в правому нижньому куті. Вибір відвідувача зберігається в його браузері.'),
  ];
}
