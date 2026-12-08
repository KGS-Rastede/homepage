<?php

use Kgs\Hfp\Dialoge;
use Kgs\Hfp\GruppePage;
use Kgs\Hfp\Hfp;
use Kgs\Hfp\JahrPage;
use Kgs\Hfp\ProjektPage;
use Kirby\Cms\App as Kirby;
use Kirby\Cms\File;
use Kirby\Cms\Page;

/**
 * Herausforderungsprojekt (HFP): Jahre und Gruppen.
 *
 * - Page-Models für Projekt, Jahr und Gruppe (src/*Page.php)
 * - Panel: Knöpfe „Gruppen anlegen“ und „Station eintragen“ (src/Dialoge.php)
 * - Neues Jahr bekommt den Standardtext der Projektseite (Hook unten)
 *
 * Die Models erben von der Bereichsrechte-Seite, damit die Rolle `hfp`
 * weiterhin nur im eigenen Bereich arbeiten kann.
 */

load(
  [
    'Kgs\\Hfp\\Hfp' => 'src/Hfp.php',
    'Kgs\\Hfp\\ProjektPage' => 'src/ProjektPage.php',
    'Kgs\\Hfp\\JahrPage' => 'src/JahrPage.php',
    'Kgs\\Hfp\\GruppePage' => 'src/GruppePage.php',
    'Kgs\\Hfp\\Dialoge' => 'src/Dialoge.php',
  ],
  __DIR__,
);

Kirby::plugin('kgs/hfp', [
  'pageModels' => [
    Hfp::TEMPLATE_PROJEKT => ProjektPage::class,
    Hfp::TEMPLATE_JAHR => JahrPage::class,
    Hfp::TEMPLATE_GRUPPE => GruppePage::class,
  ],
  'fileMethods' => [
    // Zeile unter dem Foto im Tab „Fotos“: Ort, oder Hinweis, wenn das Foto
    // nicht auf der Website erscheint (alte Doppel-Uploads, Logo, Bild im Text)
    'hfpInfo' => function () {
      $gruppe = $this->parent();

      if (
        $gruppe instanceof GruppePage &&
        $gruppe->fotos()->has($this) === false
      ) {
        return 'Nicht auf der Website';
      }

      return $this->content()->get('ort')->value() ?? '';
    },
  ],
  'areas' => [
    'site' => fn() => Dialoge::area(),
  ],
  'hooks' => [
    // Neues Foto im Tab „Fotos“: ans Ende der Reihenfolge stellen, damit
    // Panel und Website dieselbe Reihenfolge zeigen
    'file.create:after' => function (File $file) {
      if (
        $file->template() !== Hfp::TEMPLATE_FOTO ||
        $file->sort()->isNotEmpty() ||
        $file->parent() instanceof GruppePage === false
      ) {
        return;
      }

      $letzte = $file
        ->siblings(false)
        ->filterBy('template', Hfp::TEMPLATE_FOTO)
        ->map(fn(File $foto) => $foto->sort()->toInt())
        ->values();

      $nr = ($letzte === [] ? 0 : max($letzte)) + 1;
      $file
        ->kirby()
        ->impersonate('kirby', fn() => $file->update(['sort' => $nr]));
    },
    // Neues Jahr: Standardtext aus der Projektseite übernehmen,
    // {jahr} wird durch die Jahreszahl ersetzt.
    'page.create:after' => function (Page $page) {
      if (
        $page instanceof JahrPage === false ||
        $page->content()->get('text')->isNotEmpty()
      ) {
        return;
      }

      $vorlage = $page
        ->parent()
        ?->content()
        ->get('jahrestext_vorlage')
        ->value();

      if (empty($vorlage)) {
        return;
      }

      $text = str_replace('{jahr}', (string) $page->jahrZahl(), $vorlage);
      $page
        ->kirby()
        ->impersonate('kirby', fn() => $page->update(['text' => $text]));
    },
  ],
]);
