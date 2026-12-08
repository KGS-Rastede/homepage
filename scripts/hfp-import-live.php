<?php

/**
 * Holt ein HFP-Jahr von der öffentlichen Website (kgs-rastede.de) in den
 * lokalen content-Ordner, ohne SFTP-Zugang. Gedacht für die lokale Vorschau.
 *
 * Aufruf im Kirby-Wurzelverzeichnis:
 *   php scripts/hfp-import-live.php 2026
 *   php scripts/hfp-import-live.php 2026 --ersetzen   # vorhandenes Jahr vorher löschen
 *
 * Übernommen werden: Text des Jahres, Gruppen mit Titel, Text, Logo und Fotos.
 * Nicht übernommen (nicht öffentlich sichtbar): Zeitraum, Teamfarben,
 * Kurznamen, Alternativtexte und alles im Entwurfsstatus.
 *
 * Wichtig: Die importierten Seiten bekommen neue UUIDs. Nicht per SFTP auf den
 * Server hochladen, das Original dort bleibt maßgeblich.
 */

use Kgs\Hfp\Hfp;
use Kirby\Cms\Page;
use Kirby\Filesystem\F;
use Kirby\Toolkit\Str;

$root = dirname(__DIR__);
require $root . '/kirby/bootstrap.php';

const BASIS = 'https://kgs-rastede.de/unterricht/herausforderungsprojekt/';

$args     = array_slice($argv, 1);
$ersetzen = in_array('--ersetzen', $args, true);
$jahr     = (int)(array_values(array_filter($args, fn ($a) => ctype_digit($a)))[0] ?? 0);

if ($jahr < 2020) {
    exit("Aufruf: php scripts/hfp-import-live.php 2026 [--ersetzen]\n");
}

$kirby = new Kirby(['roots' => ['index' => $root]]);
$kirby->impersonate('kirby');

$projekt = $kirby->page('unterricht/herausforderungsprojekt') ?? exit("Projektseite fehlt\n");
$slug    = 'herausforderungsprojekt-' . $jahr;

if ($vorhanden = $projekt->findPageOrDraft($slug)) {
    if ($ersetzen === false) {
        exit("$slug gibt es lokal schon. Mit --ersetzen wird es neu importiert.\n");
    }
    $vorhanden->delete(true);
}

/**
 * Seite laden und den Inhalt von <main> als DOM zurückgeben.
 */
function laden(string $url): DOMXPath
{
    $html = holen($url);
    $dom  = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
    libxml_clear_errors();
    return new DOMXPath($dom);
}

function holen(string $url): string
{
    usleep(300_000); // den Server nicht fluten
    $ctx  = stream_context_create(['http' => ['header' => "User-Agent: kgs-homepage-import\r\n", 'timeout' => 60]]);
    $data = @file_get_contents($url, false, $ctx);

    if ($data === false) {
        throw new RuntimeException("Konnte $url nicht laden");
    }

    return $data;
}

function innerHtml(DOMNode $knoten): string
{
    $html = '';
    foreach ($knoten->childNodes as $kind) {
        $html .= $knoten->ownerDocument->saveHTML($kind);
    }
    return trim($html);
}

/**
 * Bild herunterladen und an die Seite hängen. Gibt die Datei zurück.
 */
function bild(Page $seite, string $url): Kirby\Cms\File
{
    $name = basename(parse_url($url, PHP_URL_PATH));
    if ($datei = $seite->file(F::safeName($name))) {
        return $datei;
    }

    // Mit Endung, damit Kirby den Typ auch ohne fileinfo-Erweiterung erkennt
    $tmp = sys_get_temp_dir() . '/hfp-' . uniqid() . '-' . F::safeName($name);
    file_put_contents($tmp, holen($url));
    $datei = $seite->createFile(['source' => $tmp, 'filename' => $name], true);
    echo '    Bild ', $datei->filename(), "\n";
    return $datei;
}

/**
 * Text-, Überschriften- und Bildblöcke aus dem Seiteninhalt bauen.
 * $grenze: Knoten, ab dem nichts mehr zum Text gehört (Gruppenraster, Galerie).
 */
function bloecke(DOMXPath $x, Page $seite, DOMNode|null $grenze): array
{
    $bloecke = [];
    $knoten  = $x->query('//main//article[contains(@class,"prose")] | //main//h2[not(contains(@class,"sr-only"))] | //main//h3 | //main//img');

    foreach ($knoten as $k) {
        if ($grenze && istNach($k, $grenze)) {
            break;
        }
        if ($k->nodeName === 'img' && $k->parentNode->nodeName === 'article') {
            continue;
        }

        $block = match ($k->nodeName) {
            'article' => ['type' => 'text', 'content' => ['text' => innerHtml($k)]],
            'h2', 'h3' => ['type' => 'heading', 'content' => ['level' => $k->nodeName, 'text' => trim($k->textContent)]],
            'img'     => ['type' => 'image', 'content' => [
                'location' => 'kirby',
                'image'    => [bild($seite, $k->getAttribute('src'))->uuid()->toString()],
                'alt'      => $k->getAttribute('alt'),
            ]],
        };

        if (($block['content']['text'] ?? 'x') === '') {
            continue;
        }

        $bloecke[] = $block + ['id' => Str::uuid(), 'isHidden' => false];
    }

    return $bloecke;
}

/**
 * Steht $a im Dokument hinter $b (oder in $b)?
 */
function istNach(DOMNode $a, DOMNode $b): bool
{
    $xp = new DOMXPath($a->ownerDocument);
    foreach ($xp->query('preceding::* | ancestor::*', $a) as $vorher) {
        if ($vorher->isSameNode($b)) {
            return true;
        }
    }
    return false;
}

// ---- Jahr ----

echo "Lade $slug …\n";
$x       = laden(BASIS . $slug);
$titel   = trim($x->query('//title')->item(0)?->textContent ?? '');
$titel   = trim(explode('|', $titel)[0]) ?: 'Herausforderungsprojekt ' . $jahr;
$links   = $x->query('//main//a[contains(@href,"/' . $slug . '/")]');
$raster  = $links->item(0)?->parentNode;

$jahrSeite = $projekt->createChild([
    'slug'     => $slug,
    'template' => Hfp::TEMPLATE_JAHR,
    'content'  => ['title' => $titel, 'jahr' => (string)$jahr],
]);

$jahrSeite = $jahrSeite->update([
    'text' => json_encode(bloecke($x, $jahrSeite, $raster), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
]);
$jahrSeite = $jahrSeite->changeStatus('unlisted');
echo "Jahr angelegt: $titel\n";

// ---- Gruppen ----

$nummer = 0;

foreach ($links as $link) {
    $url  = $link->getAttribute('href');
    $logo = $x->query('.//img', $link)->item(0)?->getAttribute('src');
    $name = trim($x->query('.//h3', $link)->item(0)?->textContent ?? basename($url));

    echo "  Gruppe $name\n";

    $g      = laden($url);
    $galerie = $g->query('//main//h2[contains(@class,"sr-only")]')->item(0);

    $gruppe = $jahrSeite->createChild([
        'slug'     => basename($url),
        'template' => Hfp::TEMPLATE_GRUPPE,
        'content'  => ['title' => $name, 'teamfarbe' => Hfp::farbe($nummer)],
    ]);

    $daten = ['text' => json_encode(bloecke($g, $gruppe, $galerie), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];

    if ($logo) {
        $daten['teamlogo'] = [bild($gruppe, $logo)->uuid()->toString()];
    }

    // Galerie: das Raster direkt nach der unsichtbaren Überschrift
    $fotos = [];
    if ($galerie) {
        foreach ($g->query('following-sibling::div[1]//img', $galerie) as $img) {
            $fotos[] = bild($gruppe, $img->getAttribute('src'))->uuid()->toString();
        }
    }
    $daten['gallery'] = $fotos;

    $gruppe->update($daten)->changeStatus('listed', ++$nummer);
}

echo "\nFertig: $nummer Gruppen. Danach: php scripts/hfp-migration.php\n";
