<script setup>
import { computed } from 'vue'

const props = defineProps({
  lencana: {
    type: String,
    required: true,
  },
  diperpanjangKali: {
    type: Number,
    default: 0,
  },
  ukuran: {
    type: String,
    default: 'kecil',
    validator: (v) => ['kecil', 'sedang'].includes(v),
  },
})

const konfigurasi = computed(() => {
  const norm = (props.lencana || '').toLowerCase().trim()

  switch (norm) {
    case 'sebagian':
      return {
        teks: 'Sebagian',
        kelas: 'bg-amber-50 text-amber-800 border-amber-300',
      }
    case 'ada_klaim_menunggu':
    case 'klaim_menunggu':
      return {
        teks: 'Ada klaim menunggu',
        kelas: 'bg-amber-50 text-amber-800 border-amber-300',
      }
    case 'diperpanjang': {
      const info = props.diperpanjangKali > 0 ? ` ${props.diperpanjangKali}×` : ''
      return {
        teks: `Diperpanjang${info}`,
        kelas: 'bg-sky-50 text-sky-800 border-sky-300',
      }
    }
    case 'ada_catatan':
    case 'catatan':
      return {
        teks: 'Ada catatan',
        kelas: 'bg-zinc-100 text-zinc-700 border-zinc-300',
      }
    default:
      return {
        teks: props.lencana,
        kelas: 'bg-zinc-100 text-zinc-700 border-zinc-200',
      }
  }
})
</script>

<template>
  <span
    :class="[
      'inline-flex items-center font-mono font-medium rounded border tracking-tight whitespace-nowrap',
      ukuran === 'kecil' && 'px-1.5 py-0.5 text-[11px]',
      ukuran === 'sedang' && 'px-2 py-0.5 text-xs',
      konfigurasi.kelas,
    ]"
  >
    {{ konfigurasi.teks }}
  </span>
</template>
