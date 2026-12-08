<?php
/**
 * Bild eines HFP-Jahres: das Titelbild, sonst ein Mosaik aus bis zu vier Teamlogos.
 * @var Kgs\Hfp\JahrPage $jahr
 * @var string $klasse  Größe/Form des Rahmens, z. B. 'aspect-[3/2]'
 */
$titelbild = $jahr->titelbildDatei();
$logos = $jahr->gruppen()->toArray(fn($g) => $g->logo());
$logos = array_slice(array_values(array_filter($logos)), 0, 4);
?>
<div class="<?= $klasse ??
  'aspect-[3/2]' ?> w-full overflow-hidden bg-slate-200">
  <?php if ($titelbild): ?>
    <img src="<?= $titelbild->crop(900, 600)->url() ?>"
      alt="<?= $titelbild->alt()->or($jahr->title())->esc() ?>"
      class="h-full w-full object-cover" loading="lazy">
  <?php elseif (count($logos) >= 4): ?>
    <div class="grid h-full w-full grid-cols-2 grid-rows-2">
      <?php foreach ($logos as $logo): ?>
        <img src="<?= $logo
          ->crop(450, 300)
          ->url() ?>" alt="" class="h-full w-full object-cover" loading="lazy">
      <?php endforeach; ?>
    </div>
  <?php elseif ($logos !== []): ?>
    <img src="<?= $logos[0]
      ->crop(900, 600)
      ->url() ?>" alt="" class="h-full w-full object-cover" loading="lazy">
  <?php else: ?>
    <div class="flex h-full w-full items-center justify-center bg-kgs-blue text-4xl font-bold text-white">
      <?= $jahr->jahrZahl() ?>
    </div>
  <?php endif; ?>
</div>
