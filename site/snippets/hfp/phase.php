<?php
/**
 * Phase eines HFP-Jahres als farbiges Etikett.
 * @var Kgs\Hfp\JahrPage $jahr
 */
$farben = [
  'planung' => 'bg-amber-100 text-amber-900 ring-amber-600/20',
  'unterwegs' => 'bg-green-100 text-green-900 ring-green-600/20',
  'abgeschlossen' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
]; ?>
<span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset <?= $farben[
  $jahr->phase()
] ?>">
  <?php if ($jahr->istUnterwegs()): ?>
    <span class="size-2 rounded-full bg-green-600" aria-hidden="true"></span>
  <?php endif; ?>
  <?= $jahr->phaseLabel() ?>
</span>
