<?php

namespace Kgs\Hfp;

/**
 * Gemeinsame Werte des Herausforderungsprojekts (HFP).
 *
 * Seitenstruktur: unterricht/herausforderungsprojekt (ProjektPage)
 *   → ein Jahr pro Durchgang (JahrPage)
 *     → eine Seite pro Gruppe (GruppePage)
 */
class Hfp
{
  public const TEMPLATE_PROJEKT = 'herausforderungsprojekt';
  public const TEMPLATE_JAHR = 'herausforderungsprojekt-jahrgang';
  public const TEMPLATE_GRUPPE = 'herausforderungsprojekt-gruppenansicht';
  public const TEMPLATE_FOTO = 'bildherausforderungsprojekt';

  /**
   * Teamfarben. Alle sind dunkel genug für weiße Schrift.
   * Muss mit den Optionen des Feldes `teamfarbe` in
   * site/blueprints/pages/herausforderungsprojekt-gruppenansicht.yml übereinstimmen.
   */
  public const FARBEN = [
    '#0e5499' => 'KGS-Blau',
    '#0f766e' => 'Petrol',
    '#15803d' => 'Grün',
    '#7c3aed' => 'Violett',
    '#be185d' => 'Magenta',
    '#b91c1c' => 'Rot',
    '#c2410c' => 'Orange',
    '#475569' => 'Schiefer',
  ];

  /**
   * Farbe Nummer $index aus der Palette (wiederholt sich reihum).
   */
  public static function farbe(int $index): string
  {
    $farben = array_keys(static::FARBEN);
    return $farben[$index % count($farben)];
  }

  public static function istFarbe(string $wert): bool
  {
    return preg_match('/^#[0-9a-f]{6}$/i', $wert) === 1;
  }

  /**
   * Phasen eines Jahres mit Bezeichnung für Panel und Website.
   */
  public const PHASEN = [
    'planung' => 'In Planung',
    'unterwegs' => 'Unterwegs',
    'abgeschlossen' => 'Abgeschlossen',
  ];
}
