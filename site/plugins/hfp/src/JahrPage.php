<?php

namespace Kgs\Hfp;

use Kgs\Bereichsrechte\BereichsPage;
use Kirby\Cms\File;
use Kirby\Cms\Pages;

/**
 * Ein Durchgang des Herausforderungsprojekts, z. B. herausforderungsprojekt-2026.
 */
class JahrPage extends BereichsPage
{
  /**
   * Jahreszahl aus dem Feld `jahr`, sonst aus dem Ordnernamen.
   */
  public function jahrZahl(): int
  {
    $jahr = $this->content()->get('jahr')->toInt();

    if ($jahr > 0) {
      return $jahr;
    }

    preg_match('/(\d{4})/', $this->slug(), $treffer);
    return (int) ($treffer[1] ?? 0);
  }

  /**
   * Beginn bzw. Ende der Projektwochen als Unix-Zeitstempel, oder null.
   */
  public function startZeit(): int|null
  {
    return $this->content()->get('start')->toDate() ?: null;
  }

  public function endeZeit(): int|null
  {
    return $this->content()->get('ende')->toDate() ?: null;
  }

  /**
   * Phase des Jahres, berechnet aus Start und Ende:
   * planung, unterwegs oder abgeschlossen.
   *
   * (Nicht status() nennen: das ist in Kirby listed/unlisted/draft.)
   */
  public function phase(int|null $heute = null): string
  {
    $heute ??= strtotime('today');
    $start = $this->startZeit();
    $ende = $this->endeZeit();

    if ($start === null && $ende === null) {
      // Alte Jahre ohne Datum: abgeschlossen, sobald das Jahr vorbei ist
      return $this->jahrZahl() < (int) date('Y', $heute)
        ? 'abgeschlossen'
        : 'planung';
    }

    if ($start !== null && $heute < $start) {
      return 'planung';
    }

    if ($ende !== null && $heute > $ende) {
      return 'abgeschlossen';
    }

    if ($ende === null && $this->jahrZahl() < (int) date('Y', $heute)) {
      return 'abgeschlossen';
    }

    return 'unterwegs';
  }

  public function phaseLabel(): string
  {
    return Hfp::PHASEN[$this->phase()];
  }

  public function istUnterwegs(): bool
  {
    return $this->phase() === 'unterwegs';
  }

  /**
   * Zeitraum der Projektwochen, z. B. „12.06. – 24.06.2026“, oder leer.
   */
  public function zeitraum(): string
  {
    $start = $this->startZeit();
    $ende = $this->endeZeit();

    return match (true) {
      $start !== null && $ende !== null => date('d.m.', $start) .
        ' – ' .
        date('d.m.Y', $ende),
      $start !== null => 'ab ' . date('d.m.Y', $start),
      $ende !== null => 'bis ' . date('d.m.Y', $ende),
      default => '',
    };
  }

  /**
   * Alle Gruppen dieses Jahres in der Reihenfolge des Panels.
   */
  public function gruppen(): Pages
  {
    return $this->children()->filterBy(
      'intendedTemplate',
      Hfp::TEMPLATE_GRUPPE,
    );
  }

  /**
   * Gruppen, die unterwegs Stationen melden (ohne ortsfeste Projekte).
   */
  public function gruppenMitRoute(): Pages
  {
    return $this->gruppen()->filter(
      fn(GruppePage $gruppe) => $gruppe->hatRoute(),
    );
  }

  /**
   * Titelbild des Jahres für die Archivkachel.
   */
  public function titelbildDatei(): File|null
  {
    return $this->content()->get('titelbild')->toFile();
  }

  /**
   * Bild für Übersichten: das Titelbild, sonst das erste Gruppenlogo.
   */
  public function vorschaubild(): File|null
  {
    if ($titelbild = $this->titelbildDatei()) {
      return $titelbild;
    }

    foreach ($this->gruppen() as $gruppe) {
      if ($logo = $gruppe->logo()) {
        return $logo;
      }
    }

    return null;
  }

  /**
   * Tagesübersicht für das Panel als Markdown
   * (Blueprint: Info-Feld mit text: "{{ page.heuteInfo }}").
   *
   * Bewusst ein Info-Feld statt eines Stats-Bereichs: Feldbereiche lädt
   * das Panel nach jedem Dialog neu, Stats-Bereiche erst beim nächsten Aufruf.
   */
  public function heuteInfo(): string
  {
    if ($this->istUnterwegs() === false) {
      $zeitraum = $this->zeitraum() ?: 'Zeitraum noch nicht eingetragen';

      return sprintf(
        "**%s** · %s\n\nWährend der Projektwochen steht hier, welche Gruppen heute schon eine Station gemeldet haben.",
        $this->phaseLabel(),
        $zeitraum,
      );
    }

    $heute = date('Y-m-d');
    $gruppen = $this->gruppenMitRoute();

    if ($gruppen->count() === 0) {
      return '**Unterwegs** · Noch keine Gruppen mit Route.';
    }

    $offen = [];
    $gemeldet = [];

    foreach ($gruppen as $gruppe) {
      $letzte = $gruppe->letzteStation();
      $link = sprintf(
        '[%s](%s?tab=stationen)',
        $gruppe->title()->value(),
        $gruppe->panel()->url(),
      );

      if ($gruppe->hatGemeldet($heute)) {
        $gemeldet[] = sprintf('- %s: %s', $link, $letzte?->ort()->value());
      } elseif ($letzte !== null) {
        $offen[] = sprintf(
          '- %s: zuletzt %s am %s',
          $link,
          $letzte->ort()->value(),
          $letzte->datum()->toDate('d.m.'),
        );
      } else {
        $offen[] = sprintf('- %s: noch keine Station', $link);
      }
    }

    $teile = [
      sprintf(
        '**%d von %d Gruppen haben heute (%s) eine Station gemeldet.**',
        count($gemeldet),
        $gruppen->count(),
        date('d.m.'),
      ),
    ];

    if ($offen !== []) {
      $teile[] = "Noch offen:\n" . implode("\n", $offen);
    }

    if ($gemeldet !== []) {
      $teile[] = "Gemeldet:\n" . implode("\n", $gemeldet);
    }

    return implode("\n\n", $teile);
  }
}
