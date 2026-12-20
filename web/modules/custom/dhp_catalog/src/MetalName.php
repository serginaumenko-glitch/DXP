<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog;

/**
 * Short metal names for chips and filters.
 *
 * Metal terms carry full names («Сталь і залізо», «Цинк і оцинковка») for
 * the metal tiles; chips, their tooltips and the catalog filter show the
 * first part («Сталь», «Цинк»), as in the prototype.
 */
final class MetalName {

  /**
   * The name up to « і »: «Цинк і оцинковка» → «Цинк».
   */
  public static function short(string $name): string {
    return explode(' і ', $name, 2)[0];
  }

}
