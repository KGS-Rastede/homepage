<?php
/**
 * Kachel einer HFP-Gruppe für die Jahresübersicht.
 * @var Kgs\Hfp\GruppePage $gruppe
 */
$logo = $gruppe->logo();
$letzte = $gruppe->jahrSeite()?->istUnterwegs()
  ? $gruppe->letzteStation()
  : null;
?>
<a href="<?= $gruppe->url() ?>"
  class="group flex flex-col overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm transition hover:shadow-md focus:outline-none focus:ring-4 focus:ring-slate-300/25 dark:border-slate-700 dark:bg-slate-800">
  <div class="aspect-square overflow-hidden bg-slate-100 dark:bg-slate-700">
    <?php if ($logo): ?>
      <?= $logo->crop(600, 600)->html([
        'alt' => '',
        'class' => 'h-full w-full object-cover',
        'loading' => 'lazy',
      ]) ?>
    <?php else: ?>
      <div class="flex h-full w-full items-center justify-center text-4xl font-semibold text-white" style="background-color: <?= $gruppe->farbe() ?>" aria-hidden="true">
        <?= $gruppe->initialen() ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="flex flex-1 flex-col p-3 sm:p-4">
    <h3 class="font-semibold leading-snug text-slate-900 group-hover:text-kgs-blue dark:text-white dark:group-hover:text-slate-300">
      <?= $gruppe->title()->esc() ?>
    </h3>

    <?php if ($gruppe->motto()->isNotEmpty()): ?>
      <p class="mt-1 line-clamp-2 text-sm text-slate-600 dark:text-slate-300">
        <?= $gruppe->motto()->esc() ?>
      </p>
    <?php endif; ?>

    <?php if ($letzte): ?>
      <p class="mt-auto pt-2 text-xs text-slate-500 dark:text-slate-400">
        Zuletzt in <?= $letzte->ort()->esc() ?>, <?= $letzte
  ->datum()
  ->toDate('d.m.') ?>
      </p>
    <?php endif; ?>
  </div>
</a>
