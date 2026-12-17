<?php

declare(strict_types=1);

namespace Drupal\Tests\dhp_content\Unit;

use Drupal\dhp_content\ContentImporter;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests telling product shots on white from photos.
 */
#[CoversClass(ContentImporter::class)]
#[Group('dhp_content')]
final class CutoutTest extends UnitTestCase {

  /**
   * Temporary images, removed after the test.
   *
   * @var string[]
   */
  private array $files = [];

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    array_map('unlink', array_filter($this->files, 'is_file'));
    parent::tearDown();
  }

  /**
   * Tests images with a white, a dark and a partly white border.
   */
  public function testIsCutout(): void {
    $this->assertTrue(ContentImporter::isCutout($this->image([255, 255, 255], 0)), 'A product on white.');
    $this->assertTrue(ContentImporter::isCutout($this->image([240, 242, 245], 0)), 'Near white counts as white.');
    $this->assertFalse(ContentImporter::isCutout($this->image([60, 70, 80], 0)), 'A photo.');
    $this->assertFalse(ContentImporter::isCutout($this->image([255, 255, 255], 50)), 'White on the left half only.');
    $this->assertFalse(ContentImporter::isCutout(__FILE__), 'Not an image.');
  }

  /**
   * A 200×150 JPEG: a dark object in the middle on the given background.
   *
   * @param int[] $background
   *   RGB of the background.
   * @param int $dark_percent
   *   The right part of the image (in %) that is dark instead.
   */
  private function image(array $background, int $dark_percent): string {
    $image = imagecreatetruecolor(200, 150);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, ...$background));
    $dark = (int) imagecolorallocate($image, 30, 30, 30);
    imagefilledrectangle($image, 60, 40, 140, 110, $dark);
    if ($dark_percent) {
      imagefilledrectangle($image, 200 - 2 * $dark_percent, 0, 199, 149, $dark);
    }
    $path = $this->files[] = (string) tempnam(sys_get_temp_dir(), 'cutout');
    imagejpeg($image, $path, 95);
    return $path;
  }

}
