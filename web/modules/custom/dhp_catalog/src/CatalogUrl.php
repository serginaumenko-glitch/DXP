<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog;

use Drupal\Component\Utility\UrlHelper;

/**
 * Links to the catalog pages, their filters and the section hubs.
 *
 * These are landing pages (aliases below); old aliases are kept as
 * redirects (dhp_content deploy hooks). One place to change them.
 */
final class CatalogUrl {

  /**
   * The equipment catalog page.
   */
  public const EQUIPMENT = '/equipment-catalog';

  /**
   * The chemistry catalog page.
   */
  public const CHEMISTRY = '/chemistry-catalog';

  /**
   * Slug of the equipment category every spare part belongs to.
   */
  public const SPARE_PARTS_SLUG = 'zapchastini';

  /**
   * The equipment catalog filtered to spare parts.
   */
  public const SPARE_PARTS = self::EQUIPMENT . '?category=' . self::SPARE_PARTS_SLUG;

  /**
   * Section hub: Gema equipment.
   */
  public const EQUIPMENT_HUB = '/gema-equipment';

  /**
   * Section hub: chemistry.
   */
  public const CHEMISTRY_HUB = '/chemistry';

  /**
   * Section hub: powder paints.
   */
  public const PAINTS_HUB = '/powder-paints';

  /**
   * The equipment service page.
   */
  public const SERVICE = '/service';

  /**
   * The equipment catalog with filters, e.g. ['category' => 'slug'].
   *
   * @param array<string, string> $query
   *   Filter identifier => value.
   */
  public static function equipment(array $query = []): string {
    return self::build(self::EQUIPMENT, $query);
  }

  /**
   * The chemistry catalog with filters, e.g. ['metal' => 'zn'].
   *
   * @param array<string, string> $query
   *   Filter identifier => value.
   */
  public static function chemistry(array $query = []): string {
    return self::build(self::CHEMISTRY, $query);
  }

  /**
   * Path with an encoded query string.
   *
   * @param string $path
   *   The path.
   * @param array<string, string> $query
   *   The query.
   */
  private static function build(string $path, array $query): string {
    return $query ? $path . '?' . UrlHelper::buildQuery($query) : $path;
  }

}
