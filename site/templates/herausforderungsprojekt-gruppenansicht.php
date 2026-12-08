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

<?php if ($jahr): ?>
  <div class="mt-2 border-b border-slate-200 pb-4 text-sm dark:border-slate-700">
    <a href="<?= $jahr->url() ?>" class="inline-flex items-center gap-1 font-medium text-kgs-blue hover:underline dark:text-slate-100">
      <i class="bi bi-arrow-left" aria-hidden="true"></i>
      <?= $jahr->title()->esc() ?>
    </a>
  </div>
<?php endif; ?>

<div class="mt-6 grid grid-cols-1 gap-8 md:grid-cols-3">
  <div class="md:order-last">
    <?php if ($logo): ?>
      <?= $logo->resize(800, 800)->html([
        'alt' => $logo
          ->alt()
          ->or('Logo von ' . $page->title())
          ->value(),
        'class' =>
          'mx-auto max-h-96 w-full max-w-xs rounded-lg border border-slate-200 object-cover md:max-w-none dark:border-slate-700',
      ]) ?>
    <?php else: ?>
      <div class="mx-auto flex aspect-square w-full max-w-xs items-center justify-center rounded-lg text-6xl font-semibold text-white md:max-w-none" style="background-color: <?= $page->farbe() ?>" aria-hidden="true">
        <?= $page->initialen() ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="space-y-4 md:col-span-2">
    <?php if ($page->motto()->isNotEmpty()): ?>
      <p class="text-xl font-medium leading-snug text-slate-900 dark:text-white">
        <?= $page->motto()->esc() ?>
      </p>
    <?php endif; ?>

    <?php foreach ($page->steckbrief() as $block): ?>
      <?php if ($block->type() === 'heading'): ?>
        <?php
        // Überschriften stehen bei den Gruppen meist für den Einleitungssatz
        ?>
        <p class="text-lg font-medium leading-relaxed text-slate-900 dark:text-white">
          <?= $block->text() ?>
        </p>
      <?php else: ?>
        <?= $block ?>
      <?php endif; ?>
    <?php endforeach; ?>

    <?php if ($extern): ?>
      <a href="<?= esc(
        $extern['url'],
        'attr',
      ) ?>" target="_blank" rel="noopener"
        class="mt-6 inline-flex items-center gap-2 rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 transition hover:border-slate-600 hover:text-kgs-blue focus:outline-none focus:ring-4 focus:ring-slate-300/25 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
        <?= esc($extern['label']) ?>
        <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
      </a>
    <?php endif; ?>
  </div>
</div>

<?php if ($stationen->count()): ?>
  <section aria-labelledby="hfp-stationen" class="mt-12">
    <h2 id="hfp-stationen" class="mb-4 text-2xl font-semibold">Stationen</h2>

    <ol class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white dark:divide-slate-700 dark:border-slate-700 dark:bg-slate-800">
      <?php foreach ($stationen as $station): ?>
        <li class="grid gap-x-6 gap-y-1 p-4 sm:grid-cols-[7rem_1fr_auto]">
          <time datetime="<?= $station
            ->datum()
            ->toDate(
              'Y-m-d',
            ) ?>" class="text-sm text-slate-500 tabular-nums dark:text-slate-400">
            <?= $station->datum()->toDate('d.m.Y') ?>
          </time>
          <div>
            <p class="font-semibold text-slate-900 dark:text-white"><?= $station
              ->ort()
              ->esc() ?></p>
            <?php if ($station->notiz()->isNotEmpty()): ?>
              <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                <?= $station->notiz()->escape()->nl2br() ?>
              </p>
            <?php endif; ?>
          </div>
          <?php if ($foto = $station->foto()->toFile()): ?>
            <?= $foto->crop(240, 180)->html([
              'alt' => $foto->alt()->or($station->ort())->value(),
              'class' => 'mt-2 w-32 rounded-md object-cover sm:mt-0',
              'loading' => 'lazy',
            ]) ?>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>
<?php endif; ?>

<?php if ($fotos->count()): ?>
  <section aria-labelledby="hfp-fotos" class="mt-12">
    <h2 id="hfp-fotos" class="mb-4 text-2xl font-semibold">Fotos</h2>
    <?php snippet('hfp/galerie', [
      'fotos' => $fotos,
      'titel' => $page->title()->value(),
    ]); ?>
  </section>
<?php endif; ?>

<?php if ($jahr && ($vorher || $nachher)): ?>
  <nav aria-label="Weitere Gruppen" class="mt-12 flex flex-wrap justify-between gap-4 border-t border-slate-200 pt-4 text-sm dark:border-slate-700">
    <div>
      <?php if ($vorher): ?>
        <a href="<?= $vorher->url() ?>" class="inline-flex items-center gap-1 font-medium text-kgs-blue hover:underline dark:text-slate-100">
          <i class="bi bi-arrow-left" aria-hidden="true"></i>
          <?= $vorher->title()->esc() ?>
        </a>
      <?php endif; ?>
    </div>
    <div>
      <?php if ($nachher): ?>
        <a href="<?= $nachher->url() ?>" class="inline-flex items-center gap-1 font-medium text-kgs-blue hover:underline dark:text-slate-100">
          <?= $nachher->title()->esc() ?>
          <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
      <?php endif; ?>
    </div>
  </nav>
<?php endif; ?>

<?php snippet('sidebar'); ?>

<?php endslot(); ?>
<?php endsnippet(); ?>
