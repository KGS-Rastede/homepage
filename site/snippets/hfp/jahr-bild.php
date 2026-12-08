<?php
/**
 * Vorschaubild eines HFP-Jahres, ohne Bild die Jahreszahl.
 * @var Kgs\Hfp\JahrPage $jahr
 */
$bild = $jahr->vorschaubild(); ?>
<?php if ($bild): ?>
  <img src="<?= $bild
    ->crop(900, 600)
    ->url() ?>" alt="" class="h-full w-full object-cover" loading="lazy">
<?php else: ?>
  <div class="flex h-full w-full items-center justify-center bg-slate-100 text-5xl font-semibold text-slate-300 dark:bg-slate-700 dark:text-slate-500">
    <?= $jahr->jahrZahl() ?>
  </div>
<?php endif; ?>
