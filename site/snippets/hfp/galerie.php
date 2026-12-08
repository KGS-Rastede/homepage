<?php
/**
 * Fotoraster mit Großansicht (Blättern per Pfeiltasten, Knöpfen oder Wischen).
 * Nutzt Alpine.js (wird im Header geladen) und das native <dialog>.
 *
 * @var Kirby\Cms\Files $fotos
 * @var string $titel  Fallback für Alternativtexte
 */
$bilder = [];

foreach ($fotos as $foto) {
  $text = trim(
    implode(
      ' · ',
      array_filter([$foto->ort()->value(), $foto->beschreibung()->value()]),
    ),
  );

  $bilder[] = [
    'src' => $foto->thumb(['width' => 1600, 'quality' => 80])->url(),
    'alt' => $foto->alt()->or($titel)->value(),
    'text' => $text,
  ];
}

if ($bilder === []) {
  return;
}
?>

<div x-data="hfpGalerie(<?= esc(
  json_encode($bilder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
  'attr',
) ?>)"
  class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">

  <?php foreach ($fotos->values() as $index => $foto): ?>
    <button type="button" @click="oeffnen(<?= $index ?>)"
      class="group relative aspect-square overflow-hidden rounded-xl bg-slate-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-kgs-blue/40">
      <img src="<?= $foto->crop(500, 500)->url() ?>" alt="<?= esc(
  $bilder[$index]['alt'],
  'attr',
) ?>"
        class="h-full w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
      <?php if ($foto->ort()->isNotEmpty()): ?>
        <span class="absolute inset-x-0 bottom-0 bg-linear-to-t from-black/70 to-transparent px-2 pb-1.5 pt-6 text-left text-xs font-medium text-white">
          <?= $foto->ort()->esc() ?>
        </span>
      <?php endif; ?>
    </button>
  <?php endforeach; ?>

  <dialog x-ref="dialog" @close="offen = false" @click.self="schliessen()"
    @keydown.left.prevent="zurueck()" @keydown.right.prevent="weiter()"
    @touchstart.passive="startX = $event.touches[0].clientX"
    @touchend="wischen($event.changedTouches[0].clientX)"
    class="m-auto max-h-none max-w-none bg-transparent p-0 backdrop:bg-black/90">
    <figure class="flex h-dvh w-dvw flex-col items-center justify-center gap-3 p-4" @click.self="schliessen()">
      <img :src="bilder[i].src" :alt="bilder[i].alt" class="max-h-[80dvh] max-w-full rounded-lg object-contain shadow-2xl">
      <figcaption class="max-w-2xl text-center text-sm text-white">
        <span x-text="bilder[i].text"></span>
        <span class="ml-2 text-white/60" x-text="(i + 1) + ' / ' + bilder.length"></span>
      </figcaption>
    </figure>

    <button type="button" @click="schliessen()" aria-label="Schließen"
      class="absolute right-4 top-4 rounded-full bg-white/10 p-3 text-white hover:bg-white/25">
      <i class="bi bi-x-lg" aria-hidden="true"></i>
    </button>
    <template x-if="bilder.length > 1">
      <div>
        <button type="button" @click="zurueck()" aria-label="Vorheriges Foto"
          class="absolute left-2 top-1/2 -translate-y-1/2 rounded-full bg-white/10 p-3 text-white hover:bg-white/25 sm:left-4">
          <i class="bi bi-chevron-left" aria-hidden="true"></i>
        </button>
        <button type="button" @click="weiter()" aria-label="Nächstes Foto"
          class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full bg-white/10 p-3 text-white hover:bg-white/25 sm:right-4">
          <i class="bi bi-chevron-right" aria-hidden="true"></i>
        </button>
      </div>
    </template>
  </dialog>
</div>

<?php if (!isset($GLOBALS['hfpGalerieSkript'])):
  $GLOBALS['hfpGalerieSkript'] = true; ?>
  <script>
    // Muss vor dem Start von Alpine (defer im Header) registriert werden
    document.addEventListener('alpine:init', () => {
      Alpine.data('hfpGalerie', (bilder) => ({
        bilder,
        i: 0,
        offen: false,
        startX: null,
        oeffnen(index) {
          this.i = index;
          this.offen = true;
          this.$refs.dialog.showModal();
        },
        schliessen() {
          this.$refs.dialog.close();
        },
        weiter() {
          this.i = (this.i + 1) % this.bilder.length;
        },
        zurueck() {
          this.i = (this.i - 1 + this.bilder.length) % this.bilder.length;
        },
        wischen(endeX) {
          if (this.startX === null) return;
          const weg = endeX - this.startX;
          if (Math.abs(weg) > 50) weg < 0 ? this.weiter() : this.zurueck();
          this.startX = null;
        },
      }));
    });
  </script>
<?php
endif; ?>
