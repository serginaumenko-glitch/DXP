<?php

declare(strict_types=1);

namespace Drupal\dhp_site;

/**
 * Ukrainian plural forms: 1 препарат, 3 препарати, 8 препаратів.
 *
 * The site texts are written in Ukrainian, so formatPlural() (which expects
 * an English source string) does not fit; this picks the form directly.
 */
final class Plural {

  /**
   * The form of a word for a number.
   *
   * @param int $n
   *   The number.
   * @param array{0: string, 1: string, 2: string} $forms
   *   Forms for one (1, 21), few (2–4, 22–24) and many (0, 5–20, 25…).
   *
   * @return string
   *   The form.
   */
  public static function form(int $n, array $forms): string {
    $n = abs($n);
    $tens = $n % 100;
    $ones = $n % 10;
    if ($ones === 1 && $tens !== 11) {
      return $forms[0];
    }
    if ($ones >= 2 && $ones <= 4 && ($tens < 12 || $tens > 14)) {
      return $forms[1];
    }
    return $forms[2];
  }

  /**
   * The number followed by its word form: «3 препарати».
   *
   * @param int $n
   *   The number.
   * @param array{0: string, 1: string, 2: string} $forms
   *   Forms for one, few and many.
   *
   * @return string
   *   The number and the form.
   */
  public static function count(int $n, array $forms): string {
    return $n . ' ' . self::form($n, $forms);
  }

}
