<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog;

/**
 * The 5-step steel preparation line.
 *
 * A chemical sits on a step through its process term (field_line_step).
 * Used by the chemical pages and the «Лінія підготовки» block.
 */
final class ProcessLine {

  /**
   * Step titles, in order (step N is STEPS[N - 1]).
   */
  public const STEPS = ['Знежирення', 'Промивка', 'Фосфатування', 'Пасивація', 'Фарбування'];

  /**
   * The direction (chem_direction term) whose products belong to the line.
   *
   * Process terms are shared: «Пасивація» is a line step for FLUTEC-NANO but
   * not for the galvanic BLACK PASS, so the direction decides.
   */
  public const DIRECTION = 'Підготовка під фарбування';

  /**
   * The step of a step title, or NULL when the title is not a line step.
   */
  public static function stepOf(string $title): ?int {
    $i = array_search($title, self::STEPS, TRUE);
    return $i === FALSE ? NULL : $i + 1;
  }

  /**
   * Per step: what does it, its key parameter and a fallback link.
   *
   * The link is used when no product is picked for the step.
   */
  public const NOTES = [
    ['text' => 'Нейтральний знежирювач, STANDART', 'meta' => '45–55°C', 'url' => NULL],
    [
      'text' => 'Контроль pH портативним pH-метром',
      'meta' => 'вода',
      'url' => CatalogUrl::CHEMISTRY_HUB . '#process',
      'note' => 'Між хімічними ваннами — промивка водою. Контролюйте pH та якість води портативними приладами з нашого каталогу: pH-метр AZ-86021, тестер AZ86031.',
    ],
    ['text' => 'FLUTEC 2100 або FLUTEC 659', 'meta' => '0,4–1,0 г/м²', 'url' => NULL],
    ['text' => 'Безпромивна або FLUTEC-NANO', 'meta' => 'No-Rinse', 'url' => NULL],
    [
      'text' => 'OptiFlex Pro та порошкові фарби',
      'meta' => '180–200°C',
      'url' => CatalogUrl::EQUIPMENT_HUB,
      'card' => [
        'title' => 'Обладнання Gema та порошкові фарби',
        'text' => 'Полімеризація 180–200°C, 10–15 хв',
        'url' => CatalogUrl::EQUIPMENT_HUB,
      ],
    ],
  ];

}
