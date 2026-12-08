<?php

/**
 * Einmalige Migration des Herausforderungsprojekts (HFP) auf das neue Modul
 * (site/plugins/hfp).
 *
 * Aufruf im Kirby-Wurzelverzeichnis:
 *   php scripts/hfp-migration.php --dry-run    # nur anzeigen
 *   php scripts/hfp-migration.php              # ausführen
 *   php scripts/hfp-migration.php [--dry-run] [content-Ordner]
 *
 * Vorher den aktuellen Stand vom Server holen (npm run pull-unterricht),
 * danach prüfen und wieder hochladen.
 *
 * Was passiert:
 * - Jahre: Feld `jahr` aus dem Ordnernamen setzen (z. B. herausforderungsprojekt-2024 → 2024)
 * - Gruppen: alte Teamfarben (bs-teamfarbe1, teamfarbe1, leer) durch Farben der
 *   Palette ersetzen, reihum nach Position. So bleibt die Website-Ansicht gleich.
 * - Gruppen: `kurzname` wird zum `motto`, wenn er ein echtes Motto ist
 *   (mindestens drei Wörter und deutlich anders als der Gruppenname)
 * - Gruppen: ein Edumaps-Link, der als eigener Absatz im Text steht, wird zum
 *   Knopf „Tagesfotos auf Edumaps“ (Felder extern_link/extern_label)
 * - Fotos: bisherige Auswahl (gallery) bekommt Sortiernummern für den neuen
 *   Foto-Tab; nicht ausgewählte Doppel-Uploads werden ausgeblendet (Vorlage
 *   bildherausforderungsprojekt-archiv), nicht gelöscht
 * - Projektseite: veraltete Abschnitte „Aktuell“, „Zeitplan“ (2023) und
 *   „Archiv“ aus dem Text entfernen; aktuelles Jahr und Archiv zeigt die Seite selbst
 * - Verwaiste Datei herausforderungsprojekt-jahrgang.txt in der Projektseite löschen
 *   (die Seite hat zusätzlich herausforderungsprojekt.txt, die gilt)
 *
 * Kann gefahrlos mehrfach laufen: Bereits migrierte Werte bleiben unverändert.
 */

use Kgs\Hfp\GruppePage;
use Kgs\Hfp\Hfp;
use Kgs\Hfp\JahrPage;

$root = dirname(__DIR__);
require $root . '/kirby/bootstrap.php';

$args    = array_slice($argv, 1);
$dryRun  = in_array('--dry-run', $args, true);
$ordner  = array_values(array_filter($args, fn ($a) => str_starts_with($a, '--') === false))[0] ?? null;

$roots = ['index' => $root];
if ($ordner !== null) {
    $roots['content'] = realpath($ordner) ?: exit("Content-Ordner nicht gefunden: $ordner\n");
}

$kirby = new Kirby(['roots' => $roots]);
$kirby->impersonate('kirby');

$projekt = $kirby->page('unterricht/herausforderungsprojekt');
if (!$projekt) {
    exit("Seite unterricht/herausforderungsprojekt nicht gefunden\n");
}

echo $dryRun ? "Probelauf, es wird nichts geändert.\n\n" : "Migration läuft.\n\n";

$aenderungen = 0;

/**
 * Vergleichsform eines Namens: nur Buchstaben und Ziffern, klein.
 */
$normal = fn (string $text) => preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($text));

foreach ($projekt->childrenAndDrafts() as $jahr) {
    if ($jahr instanceof JahrPage === false) {
        continue;
    }

    $updateJahr = [];

    if ($jahr->content()->get('jahr')->isEmpty() && $jahr->jahrZahl() > 0) {
        $updateJahr['jahr'] = (string)$jahr->jahrZahl();
    }

    if ($updateJahr !== []) {
        echo $jahr->slug(), ': jahr = ', $updateJahr['jahr'], "\n";
        $dryRun || $jahr->update($updateJahr);
        $aenderungen++;
    }

    $index = 0;

    foreach ($jahr->childrenAndDrafts() as $gruppe) {
        if ($gruppe instanceof GruppePage === false) {
            continue;
        }

        $update = [];
        $farbe  = (string)$gruppe->content()->get('teamfarbe')->value();

        if (Hfp::istFarbe($farbe) === false) {
            $update['teamfarbe'] = Hfp::farbe($index);
        }

        $kurzname = trim((string)$gruppe->content()->get('kurzname')->value());

        // Nur echte Mottos übernehmen („Mit dem Rad nach Groningen“),
        // keine Varianten des Gruppennamens („4 1/2 Veganer“, „himmlische Helfer“)
        similar_text($normal($kurzname), $normal($gruppe->title()->value()), $aehnlichkeit);
        $woerter = count(preg_split('/\s+/u', $kurzname, -1, PREG_SPLIT_NO_EMPTY));

        if (
            $gruppe->content()->get('motto')->isEmpty() &&
            $woerter >= 3 &&
            $aehnlichkeit < 70
        ) {
            $update['motto'] = $kurzname;
        }

        // Edumaps-Link aus dem Text in das Feld extern_link verschieben.
        // Gesucht wird ein Absatz, der nur aus dem Link besteht.
        if ($gruppe->content()->get('extern_link')->isEmpty()) {
            $bloecke = json_decode((string)$gruppe->content()->get('text')->value(), true) ?: [];
            $muster  = '#<p>\s*<a href="(https?://[^"]*edumaps\.de[^"]*)"[^>]*>[^<]*</a>\s*</p>#i';

            foreach ($bloecke as $i => $block) {
                $html = $block['content']['text'] ?? '';

                if (($block['type'] ?? '') === 'text' && preg_match($muster, $html, $treffer)) {
                    $rest = trim(preg_replace($muster, '', $html, 1));
                    $bloecke[$i]['content']['text'] = $rest;

                    if (trim(strip_tags($rest)) === '') {
                        unset($bloecke[$i]);
                    }

                    $update['extern_link']  = html_entity_decode($treffer[1]);
                    $update['extern_label'] = 'Tagesfotos auf Edumaps';
                    $update['text']         = json_encode(array_values($bloecke), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }
            }
        }

        // Fotos: Der Tab „Fotos“ zeigt jetzt alle Bilder mit der Vorlage
        // bildherausforderungsprojekt. Die bisherige Auswahl (Feld gallery)
        // bekommt Sortiernummern in ihrer Reihenfolge; nicht ausgewählte
        // Bilder (meist Doppel-Uploads) bekommen die Vorlage
        // bildherausforderungsprojekt-archiv und verschwinden aus dem Tab.
        // Gelöscht wird nichts.
        $auswahl = $gruppe->content()->get('gallery')->toFiles();

        if ($auswahl->count() > 0) {
            $nr = 0;

            foreach ($auswahl as $foto) {
                $nr++;
                if ($foto->sort()->isEmpty() || $foto->template() !== Hfp::TEMPLATE_FOTO) {
                    echo '  ', $gruppe->slug(), '/', $foto->filename(), ": sort = $nr\n";
                    // Vorlage direkt in den Metadaten setzen: changeTemplate()
                    // würde das Bild zusätzlich neu berechnen
                    $dryRun || $foto->update(['sort' => $nr, 'template' => Hfp::TEMPLATE_FOTO]);
                    $aenderungen++;
                }
            }

            foreach ($gruppe->images()->filterBy('template', Hfp::TEMPLATE_FOTO) as $foto) {
                if ($auswahl->has($foto) === false && $foto->sort()->isEmpty()) {
                    echo '  ', $gruppe->slug(), '/', $foto->filename(), ": nicht ausgewählt, ins Archiv\n";
                    $dryRun || $foto->update(['template' => Hfp::TEMPLATE_FOTO . '-archiv']);
                    $aenderungen++;
                }
            }
        }

        if ($update !== []) {
            echo '  ', $jahr->slug(), '/', $gruppe->slug(), ': ';
            echo implode(', ', array_map(
                fn ($feld, $wert) => $feld . ' = ' . ($feld === 'text' ? '(Link entfernt)' : $wert),
                array_keys($update),
                $update
            )), "\n";

            $dryRun || $gruppe->update($update);
            $aenderungen++;
        }

        $index++;
    }
}

// Projektseite: veraltete Abschnitte entfernen. „Aktuell“ und „Zeitplan“
// stammen von 2023, das „Archiv“ zeigt die Seite jetzt selbst an.
// Ein Abschnitt reicht von seiner Überschrift bis vor die nächste.
$veraltet = ['aktuell', 'zeitplan', 'archiv'];
$bloecke  = json_decode((string)$projekt->content()->get('text')->value(), true) ?: [];
$behalten = [];
$weg      = false;

foreach ($bloecke as $block) {
    if (($block['type'] ?? '') === 'heading') {
        $titel = mb_strtolower(trim(strip_tags($block['content']['text'] ?? '')));
        $weg   = in_array($titel, $veraltet, true);
    }

    if ($weg === false) {
        $behalten[] = $block;
    }
}

// Trennlinie am Ende bleibt sonst allein stehen
while ($behalten !== [] && (end($behalten)['type'] ?? '') === 'line') {
    array_pop($behalten);
}

if (count($behalten) !== count($bloecke)) {
    echo 'Projektseite: ', count($bloecke) - count($behalten), " Blöcke in den Abschnitten Aktuell, Zeitplan, Archiv entfernen\n";
    $dryRun || $projekt->update([
        'text' => json_encode($behalten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    $aenderungen++;
}

$verwaist = $projekt->root() . '/' . Hfp::TEMPLATE_JAHR . '.txt';

if (is_file($verwaist) && is_file($projekt->root() . '/' . Hfp::TEMPLATE_PROJEKT . '.txt')) {
    echo "Verwaiste Datei löschen: ", Hfp::TEMPLATE_JAHR, ".txt\n";
    $dryRun || unlink($verwaist);
    $aenderungen++;
}

echo "\n", $aenderungen, $dryRun ? " Änderungen würden ausgeführt.\n" : " Änderungen ausgeführt.\n";
