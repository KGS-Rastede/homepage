<?php

namespace Kgs\Bildausrichtung;

use claviska\SimpleImage;

/**
 * SimpleImage, das die EXIF-Drehung auch ohne PHP-Erweiterung `exif` kennt.
 */
class AusgerichtetesBild extends SimpleImage
{
  protected string|null $datei = null;

  public function fromFile(string $file): static
  {
    $this->datei = $file;
    return parent::fromFile($file);
  }

  public function getExif(): ?array
  {
    $exif = parent::getExif();

    if (empty($exif['Orientation']) && $this->datei !== null) {
      $drehung = static::orientierung($this->datei);
      return $drehung !== null ? ['Orientation' => $drehung] : $exif;
    }

    return $exif;
  }

  /**
   * Liest das EXIF-Kennzeichen „Orientation“ (1–8) aus einer JPEG-Datei.
   */
  public static function orientierung(string $datei): int|null
  {
    $f = @fopen($datei, 'rb');

    if ($f === false || fread($f, 2) !== "\xFF\xD8") {
      return null;
    }

    try {
      // Segmente bis zum Bildbeginn durchgehen und APP1 (Exif) suchen
      while (($kopf = fread($f, 4)) !== false && strlen($kopf) === 4) {
        if ($kopf[0] !== "\xFF" || $kopf[1] === "\xDA") {
          return null;
        }

        $laenge = unpack('n', substr($kopf, 2))[1] - 2;
        $daten = fread($f, $laenge);

        if ($kopf[1] === "\xE1" && str_starts_with($daten, "Exif\0\0")) {
          return static::ausTiff(substr($daten, 6));
        }
      }
    } finally {
      fclose($f);
    }

    return null;
  }

  protected static function ausTiff(string $tiff): int|null
  {
    $le = str_starts_with($tiff, 'II');
    $kurz = fn(int $pos) => unpack($le ? 'v' : 'n', substr($tiff, $pos, 2))[1];
    $lang = fn(int $pos) => unpack($le ? 'V' : 'N', substr($tiff, $pos, 4))[1];

    if (strlen($tiff) < 8) {
      return null;
    }

    $ifd = $lang(4);
    $anzahl = $kurz($ifd);

    for ($i = 0; $i < $anzahl; $i++) {
      $eintrag = $ifd + 2 + $i * 12;

      if ($eintrag + 12 > strlen($tiff)) {
        break;
      }

      if ($kurz($eintrag) === 0x0112) {
        $wert = $kurz($eintrag + 8);
        return $wert >= 1 && $wert <= 8 ? $wert : null;
      }
    }

    return null;
  }
}
