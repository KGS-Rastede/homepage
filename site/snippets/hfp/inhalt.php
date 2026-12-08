<?php
/**
 * Textblöcke der HFP-Seiten (Projekt und Jahr) in ruhigem Satzspiegel.
 * Die allgemeinen Block-Snippets sind für ganzseitige Abschnitte gebaut
 * (Galerie mit py-32, Überschriften bis text-6xl, Zitat als Karte) und
 * reißen hier große Lücken. Diese Blöcke werden daher hier gesetzt, alle
 * anderen wie gewohnt.
 *
 * @var Kirby\Cms\Blocks $bloecke
 * @var string $titel  Fallback für Alternativtexte
 */
use Kirby\Cms\Html;

$groessen = [
  'h1' => 'text-3xl font-bold',
  'h2' => 'text-2xl font-semibold',
  'h3' => 'text-xl font-semibold',
];
?>

<div class="max-w-3xl space-y-6">
  <?php foreach ($bloecke as $block): ?>
    <?php switch ($block->type()):
      case 'heading':

        $ebene = in_array(
          $block->level()->value(),
          ['h2', 'h3', 'h4', 'h5', 'h6'],
          true,
        )
          ? $block->level()->value()
          : 'h2';
        $text = trim(strip_tags($block->text()->value()));
        if ($text === '') {
          break;
        }
        ?>
        <<?= $ebene ?> class="<?= $groessen[$ebene] ??
   'text-lg font-semibold' ?> pt-4 text-slate-900 dark:text-white"><?= $block->text() ?></<?= $ebene ?>>
        <?php break;

      case 'text': ?>
        <div class="prose max-w-none prose-a:text-kgs-blue dark:prose-invert dark:prose-a:text-kgs-lblue">
          <?= $block->text() ?>
        </div>
        <?php break;case 'quote': ?>
        <figure class="border-l-4 border-kgs-blue py-1 pl-5 dark:border-kgs-lblue">
          <blockquote class="text-lg italic text-slate-700 dark:text-slate-200">
            <?= $block->text() ?>
          </blockquote>
          <?php if ($block->citation()->isNotEmpty()): ?>
            <figcaption class="mt-2 text-sm text-slate-500 dark:text-slate-400">
              <?= $block->citation() ?>
            </figcaption>
          <?php endif; ?>
        </figure>
        <?php break;case 'gallery':
        snippet('hfp/galerie', [
          'fotos' => $block->images()->toFiles(),
          'titel' => $titel,
        ]);
        break;

      case 'image': ?>
        <div class="overflow-hidden rounded-lg">
          <?= $block ?>
        </div>
        <?php break;default:
        echo $block;
    endswitch; ?>
  <?php endforeach; ?>
</div>
