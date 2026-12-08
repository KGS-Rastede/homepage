<?php

namespace Kgs\Bildausrichtung;

use Kirby\Image\Darkroom\GdLib;

/**
 * Kirbys GD-Treiber, nur mit AusgerichtetesBild statt SimpleImage.
 */
class GdAusgerichtet extends GdLib
{
  public function process(string $file, array $options = []): array
  {
    // Ein 12-Megapixel-Handyfoto braucht in GD rund 50 MB, beim Drehen
    // doppelt so viel. 128 MB (PHP-Standard) reichen dafür nicht.
    if (static::inBytes(ini_get('memory_limit')) < 512 * 1024 * 1024) {
      @ini_set('memory_limit', '512M');
    }

    $options = $this->preprocess($file, $options);
    $mime = $this->mime($options);

    $image = new AusgerichtetesBild();
    $image->fromFile($file);
    $image->autoOrient();

    $image = $this->resize($image, $options);
    $image = $this->blur($image, $options);
    $image = $this->grayscale($image, $options);
    $image = $this->sharpen($image, $options);

    $image->toFile($file, $mime, $options);

    return $options;
  }

  protected static function inBytes(string|false $wert): int
  {
    $wert = trim((string) $wert);

    if ($wert === '' || $wert === '-1') {
      return PHP_INT_MAX;
    }

    $zahl = (int) $wert;

    return match (strtolower(substr($wert, -1))) {
      'g' => $zahl * 1024 ** 3,
      'm' => $zahl * 1024 ** 2,
      'k' => $zahl * 1024,
      default => $zahl,
    };
  }
}
