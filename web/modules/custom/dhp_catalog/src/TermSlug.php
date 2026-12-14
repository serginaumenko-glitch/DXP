<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog;

use Drupal\taxonomy\TermInterface;

/**
 * Catalog filter slugs (?category=, ?direction=) made from term names.
 *
 * Transliterated like pathauto aliases: «Ручні установки» → ruchni-ustanovki.
 */
final class TermSlug {

  /**
   * The slug of a term name.
   */
  public static function fromName(string $name): string {
    return \Drupal::service('pathauto.alias_cleaner')->cleanString($name);
  }

  /**
   * The slug of a term.
   */
  public static function of(TermInterface $term): string {
    return self::fromName($term->label());
  }

  /**
   * Slugs of a vocabulary, keyed by term ID.
   *
   * @return array<int, string>
   *   Slugs.
   */
  public static function map(string $vid): array {
    $map = &drupal_static(__METHOD__, []);
    if (!isset($map[$vid])) {
      $map[$vid] = [];
      foreach (\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => $vid]) as $term) {
        $map[$vid][(int) $term->id()] = self::of($term);
      }
    }
    return $map[$vid];
  }

  /**
   * The term ID for a slug, NULL when no term matches.
   */
  public static function find(string $vid, string $slug): ?int {
    $id = array_search($slug, self::map($vid), TRUE);
    return $id === FALSE ? NULL : $id;
  }

}
