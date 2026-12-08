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
  class="grid grid-cols-2 gap-2 sm:grid-cols-3 <?= count($bilder) % 3 === 0
    ? ''
    : 'lg:grid-cols-4' ?>">

  <?php foreach ($fotos->values() as $index => $foto): ?>
    <button type="button" @click="oeffnen(<?= $index ?>)"
      class="aspect-square overflow-hidden rounded-md bg-slate-100 transition hover:opacity-90 focus:outline-none focus-visible:ring-4 focus-visible:ring-slate-300 dark:bg-slate-700">
      <img src="<?= $foto->crop(500, 500)->url() ?>" alt="<?= esc(
  $bilder[$index]['alt'],
  'attr',
) ?>"
        class="h-full w-full object-cover" loading="lazy">
    </button>
  <?php endforeach; ?>

  <dialog x-ref="dialog" @close="offen = false" @click.self="schliessen()"
    @keydown.left.prevent="zurueck()" @keydown.right.prevent="weiter()"
    @touchstart.passive="startX = $event.touches[0].clientX"
    @touchend="wischen($event.changedTouches[0].clientX)"
    class="m-auto max-h-none max-w-none bg-transparent p-0 backdrop:bg-black/90">
    <figure class="flex h-dvh w-dvw flex-col items-center justify-center gap-3 p-4" @click.self="schliessen()">
      <div class="relative flex items-center justify-center">
        <img :src="bilder[i].src" :alt="bilder[i].alt" @load="laedt = false" @error="laedt = false"
          :class="laedt && 'invisible'" class="max-h-[80dvh] max-w-full object-contain">
        <span x-show="laedt" class="absolute size-8 animate-spin rounded-full border-2 border-white/30 border-t-white" aria-hidden="true"></span>
      </div>
      <figcaption class="max-w-2xl text-center text-sm text-white/90">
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
        laedt: false,
        startX: null,
        // Neues Bild erst zeigen, wenn es geladen ist, sonst blitzt das alte kurz auf
        zeige(index) {
          if (index !== this.i) {
            this.laedt = true;
            this.i = index;
          }
          [index + 1, index - 1].forEach((n) => {
            const nachbar = this.bilder[(n + this.bilder.length) % this.bilder.length];
            new Image().src = nachbar.src;
          });
        },
        oeffnen(index) {
          this.zeige(index);
          this.offen = true;
          this.$refs.dialog.showModal();
        },
        schliessen() {
          this.$refs.dialog.close();
        },
        weiter() {
          this.zeige((this.i + 1) % this.bilder.length);
        },
        zurueck() {
          this.zeige((this.i - 1 + this.bilder.length) % this.bilder.length);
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
