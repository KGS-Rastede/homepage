<?php

/**
 * Vorschaubilder richtig herum drehen, auch ohne PHP-Erweiterung `exif`.
 *
 * Handyfotos speichern die Drehung nur als EXIF-Kennzeichen. Browser beachten
 * es beim Original, Kirby beim Verkleinern aber nur, wenn PHP `exif` hat.
 * Ohne `exif` wären alle Vorschaubilder (crop, resize, srcset) gedreht.
 *
 * Dieser Treiber liest das Kennzeichen bei Bedarf selbst aus der JPEG-Datei.
 * Aktiviert über 'thumbs' => ['driver' => 'gd-ausgerichtet'] in site/config/config.php.
 */

use Kgs\Bildausrichtung\AusgerichtetesBild;
use Kgs\Bildausrichtung\GdAusgerichtet;
use Kirby\Image\Darkroom;

load(
  [
    'Kgs\\Bildausrichtung\\AusgerichtetesBild' => 'src/AusgerichtetesBild.php',
    'Kgs\\Bildausrichtung\\GdAusgerichtet' => 'src/GdAusgerichtet.php',
  ],
  __DIR__,
);

Darkroom::$types['gd-ausgerichtet'] = GdAusgerichtet::class;

Kirby::plugin('kgs/bildausrichtung', []);
