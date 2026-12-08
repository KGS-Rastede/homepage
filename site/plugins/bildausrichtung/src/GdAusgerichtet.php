<?php

namespace Kgs\Bildausrichtung;

use Kirby\Image\Darkroom\GdLib;
use Kirby\Image\Dimensions;
use Kirby\Image\Focus;
use Kirby\Image\Image;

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

  /**
   * Wie Kirbys preprocess(), aber mit den Abmessungen des gedrehten Fotos.
   * Kirby kennt die Drehung nur mit PHP-exif. Ohne würde ein Hochformatfoto
   * als Querformat gerechnet und nach dem Drehen verzerrt.
   */
  public function preprocess(string $file, array $options = []): array
  {
    $options = $this->options($options);
    $abmessungen = new Image($file)->dimensions();

    $drehung = function_exists('exif_read_data')
      ? null
      : AusgerichtetesBild::orientierung($file);

    if (in_array($drehung, [5, 6, 7, 8], true)) {
      $abmessungen = new Dimensions(
        $abmessungen->height(),
        $abmessungen->width(),
      );
    }

    $options['sourceWidth'] = $abmessungen->width();
    $options['sourceHeight'] = $abmessungen->height();

    $ziel = $abmessungen->thumb($options);

    $options['width'] = $ziel->width();
    $options['height'] = $ziel->height();
    $options['scaleWidth'] = Focus::ratio(
      $options['width'],
      $options['sourceWidth'],
    );
    $options['scaleHeight'] = Focus::ratio(
      $options['height'],
      $options['sourceHeight'],
    );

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
