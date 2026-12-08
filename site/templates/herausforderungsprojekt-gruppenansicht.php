<?php
/**
 * Eine Gruppe des Herausforderungsprojekts: Steckbrief, Stationen, Fotos.
 * @var Kgs\Hfp\GruppePage $page
 */
$jahr = $page->jahrSeite();
$logo = $page->logo();
$extern = $page->externerLink();
$stationen = $page->stationen();
$fotos = $page->fotos();
$gruppen = $jahr?->gruppen();
$vorher = $gruppen ? $page->prev($gruppen) : null;
$nachher = $gruppen ? $page->next($gruppen) : null;

snippet('default-page-layout', slots: true);
slot();
?>

<div style="--team: <?= $page->farbe() ?>">

  <section class="mt-4 flex flex-col gap-6 overflow-hidden rounded-2xl bg-(--team) p-6 text-white sm:flex-row sm:items-center lg:p-8">
    <div class="size-28 shrink-0 overflow-hidden rounded-2xl shadow-lg ring-4 ring-white/30 sm:size-36 <?= $logo
      ? 'bg-white'
      : 'bg-white/15' ?>">
      <?php if ($logo): ?>
        <img src="<?= $logo->crop(400, 400)->url() ?>"
          alt="<?= $logo
            ->alt()
            ->or('Logo von ' . $page->title())
            ->esc() ?>"
          class="h-full w-full object-cover">
      <?php else: ?>
        <div class="flex h-full w-full items-center justify-center text-4xl font-bold" aria-hidden="true">
          <?= $page->initialen() ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="flex flex-col gap-3">
      <?php if ($jahr): ?>
        <a href="<?= $jahr->url() ?>" class="text-sm font-semibold uppercase tracking-wide text-white/80 hover:text-white">
          <?= $jahr->title()->esc() ?>
        </a>
      <?php endif; ?>

      <p class="text-xl font-semibold leading-snug lg:text-2xl">
        <?= $page->motto()->or('Gruppe im Herausforderungsprojekt')->esc() ?>
      </p>

      <?php if ($extern): ?>
        <a href="<?= esc(
          $extern['url'],
          'attr',
        ) ?>" target="_blank" rel="noopener"
          class="inline-flex w-fit items-center gap-2 rounded-full bg-white px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-white/90">
          <?= esc($extern['label']) ?>
          <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
        </a>
      <?php endif; ?>
    </div>
  </section>

  <div class="mt-8">
    <?= $page->text()->toBlocks() ?>
  </div>

  <?php if ($stationen->count()): ?>
    <section aria-labelledby="hfp-stationen" class="mt-10">
      <h2 id="hfp-stationen" class="border-t pt-4 text-2xl font-semibold">Stationen</h2>

      <ol class="mt-6 space-y-6 border-l-4 border-(--team) pl-6">
        <?php foreach ($stationen as $station): ?>
          <li class="relative">
            <span class="absolute -left-[2.15rem] top-1 size-4 rounded-full border-4 border-white bg-(--team) dark:border-slate-900" aria-hidden="true"></span>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
              <div class="flex-1">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">
                  <time datetime="<?= $station
                    ->datum()
                    ->toDate('Y-m-d') ?>"><?= $station
  ->datum()
  ->toDate('d.m.Y') ?></time>
                </p>
                <p class="text-lg font-semibold text-slate-900 dark:text-slate-100"><?= $station
                  ->ort()
                  ->esc() ?></p>
                <?php if ($station->notiz()->isNotEmpty()): ?>
                  <p class="mt-1 text-slate-600 dark:text-slate-300"><?= $station
                    ->notiz()
                    ->escape()
                    ->nl2br() ?></p>
                <?php endif; ?>
              </div>
              <?php if ($foto = $station->foto()->toFile()): ?>
                <img src="<?= $foto->crop(320, 240)->url() ?>" alt="<?= $foto
  ->alt()
  ->or($station->ort())
  ->esc() ?>"
                  class="w-40 rounded-lg object-cover shadow-sm" loading="lazy">
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  <?php endif; ?>

  <?php if ($fotos->count()): ?>
    <section aria-labelledby="hfp-fotos" class="mt-10">
      <h2 id="hfp-fotos" class="mb-6 border-t pt-4 text-2xl font-semibold">Fotos</h2>
      <?php snippet('hfp/galerie', [
        'fotos' => $fotos,
        'titel' => $page->title()->value(),
      ]); ?>
    </section>
  <?php endif; ?>

  <?php if ($gruppen): ?>
    <nav aria-label="Weitere Gruppen" class="mt-12 grid grid-cols-1 gap-3 border-t pt-6 text-sm sm:grid-cols-3">
      <div>
        <?php if ($vorher): ?>
          <a href="<?= $vorher->url() ?>" class="font-medium text-kgs-blue hover:underline dark:text-kgs-lblue">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> <?= $vorher
              ->title()
              ->esc() ?>
          </a>
        <?php endif; ?>
      </div>
      <div class="sm:text-center">
        <a href="<?= $jahr->url() ?>" class="font-medium text-kgs-blue hover:underline dark:text-kgs-lblue">
          Alle Gruppen <?= $jahr->jahrZahl() ?>
        </a>
      </div>
      <div class="sm:text-right">
        <?php if ($nachher): ?>
          <a href="<?= $nachher->url() ?>" class="font-medium text-kgs-blue hover:underline dark:text-kgs-lblue">
            <?= $nachher
              ->title()
              ->esc() ?> <i class="bi bi-arrow-right" aria-hidden="true"></i>
          </a>
        <?php endif; ?>
      </div>
    </nav>
  <?php endif; ?>

</div>

<?php snippet('sidebar'); ?>

<?php endslot(); ?>
<?php endsnippet(); ?>
