<?php
/**
 * Ein Jahr des Herausforderungsprojekts mit allen Gruppen.
 * @var Kgs\Hfp\JahrPage $page
 */
$gruppen = $page->gruppen();

snippet('default-page-layout', slots: true);
slot();
?>

<div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2 border-b border-slate-200 pb-4 text-sm text-slate-600 dark:border-slate-700 dark:text-slate-300">
  <?php snippet('hfp/phase', ['jahr' => $page]); ?>
  <?php if ($zeitraum = $page->zeitraum()): ?>
    <span><?= $zeitraum ?></span>
  <?php endif; ?>
  <?php if ($gruppen->count()): ?>
    <a href="#hfp-gruppen" class="font-medium text-kgs-blue hover:underline dark:text-slate-100">
      <?= $gruppen->count() ?> Gruppen
    </a>
  <?php endif; ?>
  <a href="<?= $page
    ->parent()
    ->url() ?>" class="ml-auto inline-flex items-center gap-1 font-medium text-kgs-blue hover:underline dark:text-slate-100">
    <i class="bi bi-arrow-left" aria-hidden="true"></i>
    Alle Jahre
  </a>
</div>

<?php snippet('hfp/inhalt', [
  'bloecke' => $page->text()->toBlocks(),
  'titel' => $page->title()->value(),
]); ?>

<?php if ($gruppen->count()): ?>
  <section aria-labelledby="hfp-gruppen" class="mt-12 scroll-mt-4">
    <h2 id="hfp-gruppen" class="mb-4 text-2xl font-semibold">Die Gruppen</h2>
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
      <?php foreach ($gruppen as $gruppe): ?>
        <?php snippet('hfp/gruppen-kachel', ['gruppe' => $gruppe]); ?>
      <?php endforeach; ?>
    </div>
  </section>
<?php elseif ($page->phase() === 'planung'): ?>
  <p class="mt-10 rounded-lg border border-slate-200 bg-slate-50 p-4 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
    Die Gruppen werden hier vorgestellt, sobald sie feststehen.
  </p>
<?php endif; ?>

<?php snippet('sidebar'); ?>

<?php endslot(); ?>
<?php endsnippet(); ?>
