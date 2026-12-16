<?php

declare(strict_types=1);

namespace Drupal\Tests\dhp_site\Unit;

use Drupal\dhp_site\Plural;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the Ukrainian plural forms.
 */
#[CoversClass(Plural::class)]
#[Group('dhp_site')]
final class PluralTest extends UnitTestCase {

  private const FORMS = ['препарат', 'препарати', 'препаратів'];

  /**
   * Numbers and the expected form.
   *
   * @return array<string, array{int, string}>
   *   Cases.
   */
  public static function numbers(): array {
    return [
      'zero' => [0, 'препаратів'],
      'one' => [1, 'препарат'],
      'two' => [2, 'препарати'],
      'four' => [4, 'препарати'],
      'five' => [5, 'препаратів'],
      'eleven' => [11, 'препаратів'],
      'twelve' => [12, 'препаратів'],
      'fourteen' => [14, 'препаратів'],
      'twenty-one' => [21, 'препарат'],
      'twenty-two' => [22, 'препарати'],
      'twenty-five' => [25, 'препаратів'],
      'hundred-one' => [101, 'препарат'],
      'hundred-eleven' => [111, 'препаратів'],
      'hundred-twelve' => [112, 'препаратів'],
      'hundred-twenty-two' => [122, 'препарати'],
      'negative' => [-3, 'препарати'],
    ];
  }

  /**
   * Tests the form for a number.
   */
  #[DataProvider('numbers')]
  public function testForm(int $n, string $expected): void {
    $this->assertSame($expected, Plural::form($n, self::FORMS));
  }

  /**
   * Tests the number with its form.
   */
  public function testCount(): void {
    $this->assertSame('3 препарати', Plural::count(3, self::FORMS));
    $this->assertSame('15 препаратів', Plural::count(15, self::FORMS));
  }

}
