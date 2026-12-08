<?php
/**
 * Startseite des Herausforderungsprojekts: Erklärung, aktuelles Jahr, Archiv.
 * @var Kgs\Hfp\ProjektPage $page
 */
$aktuell = $page->aktuellesJahr();
$archiv = $page->archivJahre();

snippet('default-page-layout', slots: true);
slot();
?>

<?= $page->text()->toBlocks() ?>

<?php if ($aktuell): ?>
  <section aria-labelledby="hfp-aktuell" class="mt-12">
    <a href="<?= $aktuell->url() ?>"
      class="group grid overflow-hidden rounded-2xl bg-slate-50 shadow-sm ring-1 ring-slate-900/5 transition hover:shadow-lg md:grid-cols-2 dark:bg-slate-800">
      <?php snippet('hfp/jahr-bild', [
        'jahr' => $aktuell,
        'klasse' => 'aspect-[3/2] md:aspect-auto md:h-full',
      ]); ?>

      <div class="flex flex-col justify-center gap-4 p-6 lg:p-10">
        <p class="text-sm font-semibold uppercase tracking-wide text-kgs-blue dark:text-kgs-lblue">Aktuelles Jahr</p>
        <h2 id="hfp-aktuell" class="text-2xl font-bold text-slate-900 group-hover:text-slate-600 lg:text-3xl dark:text-slate-100">
          <?= $aktuell->title()->esc() ?>
        </h2>
        <div class="flex flex-wrap items-center gap-3 text-sm text-slate-600 dark:text-slate-300">
          <?php snippet('hfp/phase', ['jahr' => $aktuell]); ?>
          <?php if ($zeitraum = $aktuell->zeitraum()): ?>
            <span><i class="bi bi-calendar-event" aria-hidden="true"></i> <?= $zeitraum ?></span>
          <?php endif; ?>
          <?php if ($anzahl = $aktuell->gruppen()->count()): ?>
            <span><i class="bi bi-people-fill" aria-hidden="true"></i> <?= $anzahl ?> Gruppen</span>
          <?php endif; ?>
        </div>
        <span class="mt-2 inline-flex w-fit items-center gap-2 rounded-full bg-kgs-blue px-5 py-2 text-sm font-semibold text-white group-hover:bg-kgs-blue/90">
          <?= $aktuell->gruppen()->count()
            ? 'Zu den Gruppen'
            : 'Mehr erfahren' ?>
          <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </span>
      </div>
    </a>
  </section>
<?php endif; ?>

<?php if ($archiv->count()): ?>
  <section aria-labelledby="hfp-archiv" class="mt-12">
    <h2 id="hfp-archiv" class="border-t pt-4 text-2xl font-semibold">Archiv</h2>

    <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($archiv as $jahr): ?>
        <a href="<?= $jahr->url() ?>"
          class="group overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-900/5 transition hover:shadow-lg dark:bg-slate-800">
          <?php snippet('hfp/jahr-bild', ['jahr' => $jahr]); ?>
          <div class="p-4">
            <h3 class="text-lg font-semibold text-slate-900 group-hover:text-slate-600 dark:text-slate-100">
              <?= $jahr->title()->esc() ?>
            </h3>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
              <?= $jahr->gruppen()->count() ?> Gruppen<?= $jahr->zeitraum()
   ? ' · ' . $jahr->zeitraum()
   : '' ?>
            </p>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php snippet('sidebar'); ?>
<?php snippet('related-blogs', [
  'relatedBlogsTitle' => 'Berichte aus dem Herausforderungsprojekt',
  'relatedBlogs' => page('blogs')
    ?->children()
    ->listed()
    ->filterBy('tags', 'Herausforderungsprojekt', ',')
    ->flip(),
]); ?>

<?php endslot(); ?>
<?php endsnippet(); ?>
