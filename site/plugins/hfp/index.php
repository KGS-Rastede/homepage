<?php

use Kgs\Hfp\Dialoge;
use Kgs\Hfp\GruppePage;
use Kgs\Hfp\Hfp;
use Kgs\Hfp\JahrPage;
use Kgs\Hfp\ProjektPage;
use Kirby\Cms\App as Kirby;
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
  'areas' => [
    'site' => fn() => Dialoge::area(),
  ],
  'hooks' => [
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
