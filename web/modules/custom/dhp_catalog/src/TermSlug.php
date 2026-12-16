<?php

declare(strict_types=1);

namespace Drupal\dhp_catalog;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\pathauto\AliasCleanerInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Catalog filter slugs (?category=, ?direction=, ?metal=) from term names.
 *
 * Transliterated like pathauto aliases: «Ручні установки» → ruchni-ustanovki.
 * Filters still accept term IDs; slugs are what links use.
 */
final class TermSlug {

  /**
   * Slugs by vocabulary and term ID, per request.
   *
   * @var array<string, array<int, string>>
   */
  private array $maps = [];

  public function __construct(
    private readonly AliasCleanerInterface $aliasCleaner,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * The slug of a term name.
   */
  public function fromName(string $name): string {
    return $this->aliasCleaner->cleanString($name);
  }

  /**
   * The slug of a term.
   */
  public function of(TermInterface $term): string {
    return $this->fromName((string) $term->label());
  }

  /**
   * Slugs of a vocabulary, keyed by term ID.
   *
   * @return array<int, string>
   *   Slugs.
   */
  public function map(string $vid): array {
    if (!isset($this->maps[$vid])) {
      $this->maps[$vid] = [];
      // The tree gives names without loading every term.
      foreach ($this->entityTypeManager->getStorage('taxonomy_term')->loadTree($vid) as $term) {
        $this->maps[$vid][(int) $term->tid] = $this->fromName((string) $term->name);
      }
    }
    return $this->maps[$vid];
  }

  /**
   * The term ID for a slug, NULL when no term matches.
   */
  public function find(string $vid, string $slug): ?int {
    $id = array_search($slug, $this->map($vid), TRUE);
    return $id === FALSE ? NULL : $id;
  }

}
