<?php
/**
 * Startseite des Herausforderungsprojekts: Erklärung, aktuelles Jahr, frühere Jahre.
 * @var Kgs\Hfp\ProjektPage $page
 */
$aktuell = $page->aktuellesJahr();
$archiv = $page->archivJahre();

snippet('default-page-layout', slots: true);
slot();
?>

<?php snippet('hfp/inhalt', [
  'bloecke' => $page->text()->toBlocks(),
  'titel' => $page->title()->value(),
]); ?>

<?php if ($aktuell): ?>
  <?php $anzahl = $aktuell->gruppen()->count(); ?>
  <section aria-labelledby="hfp-aktuell" class="mt-12">
    <article class="group grid overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm transition hover:shadow-md md:grid-cols-5 dark:border-slate-700 dark:bg-slate-800">
      <a href="<?= $aktuell->url() ?>" class="block aspect-[3/2] overflow-hidden bg-slate-200 md:col-span-2 md:aspect-auto md:min-h-64 dark:bg-slate-700" tabindex="-1" aria-hidden="true">
        <?php snippet('hfp/jahr-bild', ['jahr' => $aktuell]); ?>
      </a>

      <div class="flex flex-col justify-center gap-3 p-6 md:col-span-3 lg:p-8">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-600 dark:text-slate-300">
          <?php snippet('hfp/phase', ['jahr' => $aktuell]); ?>
          <?php if ($zeitraum = $aktuell->zeitraum()): ?>
            <span><?= $zeitraum ?></span>
          <?php endif; ?>
        </div>

        <h2 id="hfp-aktuell" class="text-2xl font-semibold text-slate-900 dark:text-white">
          <a href="<?= $aktuell->url() ?>" class="hover:text-kgs-blue dark:hover:text-slate-300">
            <?= $aktuell->title()->esc() ?>
          </a>
        </h2>

        <a href="<?= $aktuell->url() ?>" class="inline-flex w-fit items-center gap-2 text-sm font-semibold text-kgs-blue hover:underline dark:text-slate-100">
          <?= $anzahl > 0 ? "Alle {$anzahl} Gruppen ansehen" : 'Zum Jahr' ?>
          <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
    </article>
  </section>
<?php endif; ?>

<?php if ($archiv->count()): ?>
  <section aria-labelledby="hfp-archiv" class="mt-12">
    <h2 id="hfp-archiv" class="mb-4 text-2xl font-semibold">Frühere Jahre</h2>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($archiv as $jahr): ?>
        <a href="<?= $jahr->url() ?>"
          class="group overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm transition hover:shadow-md focus:outline-none focus:ring-4 focus:ring-slate-300/25 dark:border-slate-700 dark:bg-slate-800">
          <div class="aspect-[3/2] overflow-hidden bg-slate-200 dark:bg-slate-700">
            <?php snippet('hfp/jahr-bild', ['jahr' => $jahr]); ?>
          </div>
          <div class="p-4">
            <h3 class="font-semibold text-slate-900 group-hover:text-kgs-blue dark:text-white dark:group-hover:text-slate-300">
              <?= $jahr->title()->esc() ?>
            </h3>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
              <?= $jahr->gruppen()->count() ?> Gruppen
            </p>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php snippet('sidebar'); ?>
<?php
$blog = page('blogs');
$berichte = $blog
  ?->children()
  ->listed()
  ->filterBy('tags', 'Herausforderungsprojekt', ',')
  ->flip();
?>
<?php if ($berichte?->count()): ?>
  <?php snippet('related-blogs', [
    'relatedBlogsTitle' => 'Berichte aus dem Herausforderungsprojekt',
    'relatedBlogs' => $berichte->limit(3),
  ]); ?>
  <?php if ($berichte->count() > 3): ?>
    <a href="<?= $blog->url() ?>?tag=Herausforderungsprojekt" class="mt-2 inline-flex items-center gap-2 text-sm font-semibold text-kgs-blue hover:underline dark:text-slate-100">
      Alle <?= $berichte->count() ?> Berichte
      <i class="bi bi-arrow-right" aria-hidden="true"></i>
    </a>
  <?php endif; ?>
<?php endif; ?>

<?php endslot(); ?>
<?php endsnippet(); ?>
