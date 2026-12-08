<?php

namespace Kgs\Hfp;

use Kgs\Bereichsrechte\BereichsPage;
use Kirby\Cms\Pages;

/**
 * Startseite des Herausforderungsprojekts (unterricht/herausforderungsprojekt).
 */
class ProjektPage extends BereichsPage
{
  /**
   * Alle veröffentlichten Jahre, das neueste zuerst.
   */
  public function jahre(): Pages
  {
    return $this->children()
      ->filterBy('intendedTemplate', Hfp::TEMPLATE_JAHR)
      ->sortBy(fn(JahrPage $jahr) => $jahr->jahrZahl(), 'desc');
  }

  /**
   * Das neueste Jahr. Sobald ein neues Jahr veröffentlicht ist,
   * rückt das bisherige automatisch ins Archiv.
   */
  public function aktuellesJahr(): JahrPage|null
  {
    return $this->jahre()->first();
  }

  public function archivJahre(): Pages
  {
    $aktuell = $this->aktuellesJahr();
    return $aktuell ? $this->jahre()->not($aktuell) : $this->jahre();
  }
}
