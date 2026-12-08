<?php

namespace Kgs\Hfp;

use Kgs\Bereichsrechte\BereichsPage;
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
   * Fotos für die Galerie der Gruppenseite:
   * - alle Bilder mit der Vorlage bildherausforderungsprojekt, also alles,
   *   was im Tab „Fotos“ hochgeladen wurde (alte, nicht ausgewählte
   *   Doppel-Uploads hat die Migration auf eine andere Vorlage gesetzt),
   * - dazu die alte Auswahl im Feld `gallery` (bis 2026).
   * Reihenfolge: Sortiernummer aus dem Tab, sonst Position in der alten
   * Auswahl; neu hochgeladene Fotos ohne Nummer kommen ans Ende.
   * Ohne Logo und ohne Bilder, die schon im Text oder bei einer Station stehen.
   */
  public function fotos(): Files
  {
    $auswahl = $this->content()->get('gallery')->toFiles();
    $schonGezeigt = $this->bilderImText();

    foreach ($this->stationen() as $station) {
      if ($foto = $station->foto()->toFile()) {
        $schonGezeigt[] = $foto->id();
      }
    }

    return $this->images()
      ->filter(
        fn(File $foto) => $auswahl->has($foto) ||
          $foto->template() === Hfp::TEMPLATE_FOTO,
      )
      ->filter(
        fn(File $foto) => $this->istLogo($foto) === false &&
          in_array($foto->id(), $schonGezeigt, true) === false,
      )
      ->sortBy(
        fn(File $foto) => match (true) {
          $foto->sort()->isNotEmpty() => $foto->sort()->toInt(),
          $auswahl->has($foto) => (int) $auswahl->indexOf($foto),
          default => PHP_INT_MAX,
        },
        'asc',
        'filename',
        'asc',
      );
  }

  /**
   * IDs der Bilder, die als Bildblock im Steckbrief-Text stehen.
   */
  protected function bilderImText(): array
  {
    $ids = [];

    foreach ($this->content()->get('text')->toBlocks() as $block) {
      if ($block->type() === 'image' && ($bild = $block->image()->toFile())) {
        $ids[] = $bild->id();
      }
    }

    return $ids;
  }

  /**
   * Absatz, der nur aus einem Edumaps-Link besteht (so fügen die Gruppen
   * ihren Link zu den Tagesfotos meist in den Text ein).
   */
  public const EDUMAPS_ABSATZ = '#<p>\s*<a href="(https?://[^"]*edumaps\.de[^"]*)"[^>]*>[^<]*</a>\s*</p>#i';

  /**
   * Steckbrief-Text ohne Bildblöcke, die nur das Logo wiederholen, und ohne
   * den Edumaps-Link, der stattdessen als Knopf erscheint.
   */
  public function steckbrief(): Blocks
  {
    $knopf = $this->externerLink()['url'] ?? null;
    $daten = [];

    foreach ($this->content()->get('text')->toBlocks() as $block) {
      if (
        $block->type() === 'image' &&
        $this->istLogo($block->content()->get('image')->toFile())
      ) {
        continue;
      }

      $eintrag = $block->toArray();

      if ($block->type() === 'text' && $knopf !== null) {
        $eintrag['content']['text'] = preg_replace_callback(
          static::EDUMAPS_ABSATZ,
          fn($treffer) => html_entity_decode($treffer[1]) === $knopf
            ? ''
            : $treffer[0],
          $eintrag['content']['text'] ?? '',
        );

        if (trim(strip_tags($eintrag['content']['text'])) === '') {
          continue;
        }
      }

      $daten[] = $eintrag;
    }

    return Blocks::factory($daten, ['parent' => $this]);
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
    $label = $this->content()->get('extern_label')->value();

    // Ohne eigenes Feld: Edumaps-Link aus dem Text übernehmen
    if (empty($url)) {
      $text = $this->content()->get('text')->value() ?? '';
      $bloecke = json_decode($text, true) ?: [];

      foreach ($bloecke as $block) {
        if (
          ($block['type'] ?? '') === 'text' &&
          preg_match(
            static::EDUMAPS_ABSATZ,
            $block['content']['text'] ?? '',
            $treffer,
          )
        ) {
          $url = html_entity_decode($treffer[1]);
          $label = 'Tagesfotos auf Edumaps';
          break;
        }
      }
    }

    if (empty($url)) {
      return null;
    }

    return [
      'url' => $url,
      'label' => $label ?: 'Tagesfotos ansehen',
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
