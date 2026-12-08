<?php
/**
 * Ein Jahr des Herausforderungsprojekts mit allen Gruppen.
 * @var Kgs\Hfp\JahrPage $page
 */
$gruppen = $page->gruppen();

snippet('default-page-layout', slots: true);
slot();
?>

<div class="mt-4 flex flex-wrap items-center gap-3 text-sm text-slate-600 dark:text-slate-300">
  <?php snippet('hfp/phase', ['jahr' => $page]); ?>
  <?php if ($zeitraum = $page->zeitraum()): ?>
    <span><i class="bi bi-calendar-event" aria-hidden="true"></i> <?= $zeitraum ?></span>
  <?php endif; ?>
  <?php if ($gruppen->count()): ?>
    <span><i class="bi bi-people-fill" aria-hidden="true"></i> <?= $gruppen->count() ?> Gruppen</span>
  <?php endif; ?>
  <a href="<?= $page
    ->parent()
    ->url() ?>" class="ml-auto font-medium text-kgs-blue hover:underline dark:text-kgs-lblue">
    Alle Jahre
  </a>
</div>

<?= $page->text()->toBlocks() ?>

<?php if ($gruppen->count()): ?>
  <section aria-labelledby="hfp-gruppen" class="mt-10">
    <h2 id="hfp-gruppen" class="sr-only">Gruppen</h2>
    <div class="grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3 xl:grid-cols-4">
      <?php foreach ($gruppen as $gruppe): ?>
        <?php snippet('hfp/gruppen-kachel', ['gruppe' => $gruppe]); ?>
      <?php endforeach; ?>
    </div>
  </section>
<?php elseif ($page->phase() === 'planung'): ?>
  <p class="mt-10 rounded-xl bg-slate-50 p-6 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
    Die Gruppen stehen noch nicht fest. Sobald sie sich gefunden haben, stellen sie sich hier vor.
  </p>
<?php endif; ?>

<?php snippet('sidebar'); ?>

<?php endslot(); ?>
<?php endsnippet(); ?>
