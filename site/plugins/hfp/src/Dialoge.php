<?php

namespace Kgs\Hfp;

use Kirby\Cms\App;
use Kirby\Cms\Find;
use Kirby\Exception\InvalidArgumentException;
use Kirby\Panel\Ui\Buttons\ViewButton;
use Kirby\Toolkit\Str;

/**
 * Panel-Erweiterungen: Knöpfe oben auf Jahres- und Gruppenseiten
 * und die Dialoge dahinter. Alles in PHP, damit kein Vue-Build nötig ist.
 */
class Dialoge
{
  /**
   * Für die Erweiterung des Panel-Bereichs `site` (siehe index.php).
   */
  public static function area(): array
  {
    // Kirby ruft diese Funktionen per Closure::call() auf einem eigenen
    // Objekt auf. Deshalb normale Closures (nicht static::methode(...))
    // und Aufruf über den Klassennamen: static:: zeigte sonst auf Kirbys Klasse.
    return [
      'buttons' => [
        'hfp-gruppen' => fn($page = null) => Dialoge::gruppenKnopf($page),
        'hfp-station' => fn($page = null) => Dialoge::stationKnopf($page),
      ],
      'dialogs' => [
        'hfp.gruppen' => [
          'pattern' => 'pages/(:any)/hfp-gruppen',
          'load' => fn(string $id) => Dialoge::gruppenLaden($id),
          'submit' => fn(string $id) => Dialoge::gruppenAnlegen($id),
        ],
        'hfp.station' => [
          'pattern' => 'pages/(:any)/hfp-station',
          'load' => fn(string $id) => Dialoge::stationLaden($id),
          'submit' => fn(string $id) => Dialoge::stationSpeichern($id),
        ],
      ],
    ];
  }

  // ------------------------------------------------------------------
  // Knöpfe (Blueprint: buttons → hfp-gruppen, hfp-station)
  // ------------------------------------------------------------------

  public static function gruppenKnopf($page = null): ViewButton|null
  {
    if (
      $page instanceof JahrPage === false ||
      $page->permissions()->can('create') === false
    ) {
      return null;
    }

    return new ViewButton(
      dialog: $page->panel()->path() . '/hfp-gruppen',
      icon: 'users',
      text: 'Gruppen anlegen',
    );
  }

  public static function stationKnopf($page = null): ViewButton|null
  {
    $erlaubt = match (true) {
      $page instanceof JahrPage => $page->gruppenMitRoute()->count() > 0,
      $page instanceof GruppePage => $page->hatRoute() &&
        $page->permissions()->can('update'),
      default => false,
    };

    if ($erlaubt === false) {
      return null;
    }

    return new ViewButton(
      dialog: $page->panel()->path() . '/hfp-station',
      icon: 'pin',
      text: 'Station eintragen',
      theme: $page instanceof JahrPage && $page->istUnterwegs()
        ? 'positive-icon'
        : null,
    );
  }

  // ------------------------------------------------------------------
  // Mehrere Gruppen auf einmal anlegen
  // ------------------------------------------------------------------

  public static function gruppenLaden(string $id): array
  {
    static::jahr($id);

    return [
      'component' => 'k-form-dialog',
      'props' => [
        'fields' => [
          'namen' => [
            'label' => 'Gruppennamen',
            'type' => 'textarea',
            'buttons' => false,
            'required' => true,
            'help' =>
              'Ein Name pro Zeile. Gruppen, die es schon gibt, werden übersprungen. Jede Gruppe bekommt automatisch eine Teamfarbe.',
          ],
        ],
        'submitButton' => [
          'text' => 'Gruppen anlegen',
          'icon' => 'add',
        ],
        'value' => ['namen' => ''],
      ],
    ];
  }

  public static function gruppenAnlegen(string $id): array
  {
    $jahr = static::jahr($id);
    $namen =
      preg_split(
        '/\R/u',
        (string) App::instance()->request()->get('namen', ''),
      ) ?:
      [];
    $namen = array_unique(array_filter(array_map('trim', $namen)));

    if ($namen === []) {
      throw new InvalidArgumentException(
        message: 'Bitte mindestens einen Gruppennamen eintragen.',
      );
    }

    $index = $jahr->gruppen()->count();
    $angelegt = 0;
    $uebersprungen = [];

    foreach ($namen as $name) {
      $slug = Str::slug($name);

      if ($slug === '' || $jahr->childrenAndDrafts()->find($slug) !== null) {
        $uebersprungen[] = $name;
        continue;
      }

      $gruppe = $jahr->createChild([
        'slug' => $slug,
        'template' => Hfp::TEMPLATE_GRUPPE,
        'content' => [
          'title' => $name,
          'teamfarbe' => Hfp::farbe($index++),
        ],
      ]);

      // Direkt veröffentlichen und hinten anhängen
      $gruppe->changeStatus('listed');
      $angelegt++;
    }

    $meldung =
      $angelegt === 1 ? '1 Gruppe angelegt' : $angelegt . ' Gruppen angelegt';

    if ($uebersprungen !== []) {
      $meldung .= ', übersprungen: ' . implode(', ', $uebersprungen);
    }

    return [
      'message' => $meldung,
      'event' => 'page.create',
    ];
  }

  // ------------------------------------------------------------------
  // Station eintragen (Tagesmaske)
  // ------------------------------------------------------------------

  public static function stationLaden(string $id): array
  {
    $seite = Find::page($id);
    $heute = date('Y-m-d');
    $fields = [];
    $value = [
      'datum' => $heute,
      'ort' => '',
      'notiz' => '',
    ];

    if ($seite instanceof JahrPage) {
      $options = [];
      $offen = null;

      foreach ($seite->gruppenMitRoute() as $gruppe) {
        $gemeldet = $gruppe->hatGemeldet($heute);
        $options[] = [
          'value' => $gruppe->slug(),
          'text' => $gruppe->title()->value() . ($gemeldet ? ' ✓' : ''),
        ];

        // Vorauswahl: erste Gruppe, die heute noch fehlt
        if ($gemeldet === false) {
          $offen ??= $gruppe->slug();
        }
      }

      $fields['gruppe'] = [
        'label' => 'Gruppe',
        'type' => 'select',
        'options' => $options,
        'required' => true,
        'empty' => false,
        'help' => '✓ = hat heute schon eine Station',
      ];

      $value['gruppe'] = $offen ?? ($options[0]['value'] ?? '');
    } elseif ($seite instanceof GruppePage === false) {
      throw new InvalidArgumentException(
        message: 'Stationen gibt es nur für Jahre und Gruppen des Herausforderungsprojekts.',
      );
    }

    $fields['datum'] = [
      'label' => 'Datum',
      'type' => 'date',
      'display' => 'DD.MM.YYYY',
      'time' => false,
      'required' => true,
      'width' => '1/2',
    ];
    $fields['ort'] = [
      'label' => 'Ort',
      'type' => 'text',
      'required' => true,
      'width' => '1/2',
      'help' => 'z. B. Campingplatz Otterndorf',
    ];
    $fields['notiz'] = [
      'label' => 'Notiz',
      'type' => 'textarea',
      'buttons' => false,
      'size' => 'small',
    ];

    return [
      'component' => 'k-form-dialog',
      'props' => [
        'fields' => $fields,
        'submitButton' => [
          'text' => 'Station speichern',
          'icon' => 'check',
        ],
        'value' => $value,
      ],
    ];
  }

  public static function stationSpeichern(string $id): array
  {
    $request = App::instance()->request();
    $seite = Find::page($id);

    $gruppe = match (true) {
      $seite instanceof GruppePage => $seite,
      $seite instanceof JahrPage => $seite
        ->gruppen()
        ->find((string) $request->get('gruppe')),
      default => null,
    };

    if ($gruppe instanceof GruppePage === false) {
      throw new InvalidArgumentException(
        message: 'Bitte eine Gruppe auswählen.',
      );
    }

    $zeit = strtotime((string) $request->get('datum'));
    $ort = trim((string) $request->get('ort'));

    if ($zeit === false) {
      throw new InvalidArgumentException(
        message: 'Bitte ein gültiges Datum eintragen.',
      );
    }

    if ($ort === '') {
      throw new InvalidArgumentException(message: 'Bitte einen Ort eintragen.');
    }

    // Frisch vom Datenträger lesen und nur anhängen, damit parallel
    // arbeitende Lehrkräfte sich nicht gegenseitig überschreiben.
    $eintraege = $gruppe->content()->get('stationen')->yaml();
    $eintraege[] = [
      'datum' => date('Y-m-d', $zeit),
      'ort' => $ort,
      'notiz' => trim((string) $request->get('notiz')),
    ];

    usort(
      $eintraege,
      fn($a, $b) => strcmp(
        (string) ($a['datum'] ?? ''),
        (string) ($b['datum'] ?? ''),
      ),
    );

    $gruppe->update(['stationen' => $eintraege]);

    return [
      'message' =>
        'Station für „' . $gruppe->title()->value() . '“ gespeichert',
      'event' => 'page.update',
    ];
  }

  // ------------------------------------------------------------------

  protected static function jahr(string $id): JahrPage
  {
    $seite = Find::page($id);

    if ($seite instanceof JahrPage === false) {
      throw new InvalidArgumentException(
        message: 'Gruppen können nur in einem Jahr angelegt werden.',
      );
    }

    return $seite;
  }
}
