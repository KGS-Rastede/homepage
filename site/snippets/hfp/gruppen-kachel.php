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
  class="group flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-900/5 transition hover:shadow-lg focus:outline-none focus-visible:ring-4 focus-visible:ring-kgs-blue/40 dark:bg-slate-800"
  style="--team: <?= $gruppe->farbe() ?>">

  <div class="relative aspect-square w-full overflow-hidden bg-slate-100">
    <?php if ($logo): ?>
      <img src="<?= $logo->crop(600, 600)->url() ?>"
        alt="<?= $logo
          ->alt()
          ->or('Logo von ' . $gruppe->title())
          ->esc() ?>"
        class="h-full w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
    <?php else: ?>
      <div class="flex h-full w-full items-center justify-center bg-(--team) text-5xl font-bold text-white" aria-hidden="true">
        <?= $gruppe->initialen() ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="flex flex-1 flex-col border-t-4 border-(--team) p-4">
    <h3 class="text-lg font-semibold leading-6 text-slate-900 group-hover:text-slate-600 dark:text-slate-100">
      <?= $gruppe->title()->esc() ?>
    </h3>

    <?php if ($gruppe->motto()->isNotEmpty()): ?>
      <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-600 dark:text-slate-300">
        <?= $gruppe->motto()->esc() ?>
      </p>
    <?php endif; ?>

    <?php if ($letzte): ?>
      <p class="mt-auto pt-3 text-xs font-medium text-slate-500 dark:text-slate-400">
        <i class="bi bi-geo-alt-fill text-(--team)" aria-hidden="true"></i>
        Zuletzt: <?= $letzte->ort()->esc() ?> · <?= $letzte
   ->datum()
   ->toDate('d.m.') ?>
      </p>
    <?php endif; ?>
  </div>
</a>
