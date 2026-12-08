<?php
/**
 * Phase eines HFP-Jahres als Etikett.
 * @var Kgs\Hfp\JahrPage $jahr
 */
$klasse = $jahr->istUnterwegs()
  ? 'border-green-700/30 bg-green-50 text-green-800 dark:border-green-400/30 dark:bg-green-950 dark:text-green-200'
  : 'border-slate-300 bg-white text-slate-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200'; ?>
<span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium <?= $klasse ?>">
  <?= $jahr->phaseLabel() ?>
</span>
