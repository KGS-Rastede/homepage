<?php

namespace Kgs\Hfp;

use Kgs\Bereichsrechte\BereichsPage;
use Kirby\Cms\Block;
use Kirby\Cms\Blocks;
use Kirby\Cms\File;
use Kirby\Cms\Files;
use Kirby\Cms\Structure;
use Kirby\Cms\StructureObject;

/**
 * Eine Gruppe in einem Jahr des Herausforderungsprojekts.
 */
class GruppePage extends BereichsPage
{
  public function jahrSeite(): JahrPage|null
  {
    $parent = $this->parent();
    return $parent instanceof JahrPage ? $parent : null;
  }

  /**
   * Ortsfeste Projekte melden keine Stationen.
   */
  public function hatRoute(): bool
  {
    return $this->content()->get('ohne_route')->toBool() === false;
  }

  /**
   * Stationen chronologisch (älteste zuerst).
   */
  public function stationen(): Structure
  {
    return $this->content()
      ->get('stationen')
      ->toStructure()
      ->filter(
        fn(StructureObject $s) => $s->datum()->isNotEmpty() ||
          $s->ort()->isNotEmpty(),
      )
      ->sortBy('datum', 'asc');
  }

  public function letzteStation(): StructureObject|null
  {
    return $this->stationen()->last();
  }

  /**
   * Gibt es eine Station mit diesem Datum (Y-m-d)?
   */
  public function hatGemeldet(string $datum): bool
  {
    foreach ($this->stationen() as $station) {
      if ($station->datum()->toDate('Y-m-d') === $datum) {
        return true;
      }
    }

    return false;
  }

  /**
   * Teamfarbe als Hex-Wert. Ohne gültige Farbe (alte Werte wie
   * `bs-teamfarbe1`) gibt es eine Farbe aus der Palette nach Position.
   */
  public function farbe(): string
  {
    $wert = $this->content()->get('teamfarbe')->value();

    if (is_string($wert) && Hfp::istFarbe($wert)) {
      return strtolower($wert);
    }

    return Hfp::farbe($this->indexOf($this->siblings()) ?: 0);
  }

  public function logo(): File|null
  {
    return $this->content()->get('teamlogo')->toFile();
  }

  /**
   * Ist die Datei das Teamlogo? Viele Gruppen haben das Logo ein zweites Mal
   * hochgeladen, deshalb zählen auch Bilder mit denselben Abmessungen.
   */
  public function istLogo(File|null $datei): bool
  {
    $logo = $this->logo();

    if ($logo === null || $datei === null) {
      return false;
    }

    return $datei->id() === $logo->id() ||
      ($datei->width() === $logo->width() &&
        $datei->height() === $logo->height());
  }

  /**
   * Fotos der Galerie (ohne PDFs und ohne das Logo).
   */
  public function fotos(): Files
  {
    return $this->content()
      ->get('gallery')
      ->toFiles()
      ->filterBy('type', 'image')
      ->filter(fn(File $foto) => $this->istLogo($foto) === false);
  }

  /**
   * Steckbrief-Text ohne Bildblöcke, die nur das Logo wiederholen.
   */
  public function steckbrief(): Blocks
  {
    return $this->content()
      ->get('text')
      ->toBlocks()
      ->filter(
        fn(Block $block) => $block->type() !== 'image' ||
          $this->istLogo($block->content()->get('image')->toFile()) === false,
      );
  }

  /**
   * Initialen als Ersatz für ein fehlendes Logo, z. B. „DK“.
   */
  public function initialen(): string
  {
    $woerter = preg_split('/[\s\-]+/u', trim($this->title()->value())) ?: [];
    $woerter = array_values(
      array_filter(
        $woerter,
        fn($w) => in_array(
          mb_strtolower($w),
          ['die', 'der', 'das', 'the'],
          true,
        ) === false,
      ),
    );

    $initialen = '';
    foreach (array_slice($woerter, 0, 2) as $wort) {
      $initialen .= mb_strtoupper(mb_substr($wort, 0, 1));
    }

    return $initialen ?: '?';
  }

  /**
   * Externer Link (z. B. Edumaps) mit Beschriftung, oder null.
   */
  public function externerLink(): array|null
  {
    $url = $this->content()->get('extern_link')->value();

    if (empty($url)) {
      return null;
    }

    return [
      'url' => $url,
      'label' => $this->content()
        ->get('extern_label')
        ->or('Tagesfotos ansehen')
        ->value(),
    ];
  }

  /**
   * Kurzinfo für die Gruppenliste im Panel.
   */
  public function panelInfo(): string
  {
    if ($this->hatRoute() === false) {
      return 'ortsfestes Projekt';
    }

    $letzte = $this->letzteStation();

    if ($letzte === null) {
      return 'noch keine Station';
    }

    $text =
      $letzte->ort()->value() . ' (' . $letzte->datum()->toDate('d.m.') . ')';

    if (
      $this->jahrSeite()?->istUnterwegs() &&
      $this->hatGemeldet(date('Y-m-d')) === false
    ) {
      $text .= ' · heute fehlt noch';
    }

    return $text;
  }
}
