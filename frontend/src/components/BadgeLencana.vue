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
        kelas: 'bg-[#FFF7ED] text-[#C2410C] border-[#FED7AA]',
      }
    case 'ada_klaim_menunggu':
    case 'klaim_menunggu':
      return {
        teks: 'Ada klaim menunggu',
        kelas: 'bg-[#FFF7ED] text-[#C2410C] border-[#FED7AA]',
      }
    case 'diperpanjang': {
      const info = props.diperpanjangKali > 0 ? ` ${props.diperpanjangKali}×` : ''
      return {
        teks: `Diperpanjang${info}`,
        kelas: 'bg-[#E9EEFD] text-[#1840BD] border-[#C7D6FA]',
      }
    }
    case 'ada_catatan':
    case 'catatan':
      return {
        teks: 'Ada catatan',
        kelas: 'bg-[#F3F4F6] text-[#565B64] border-[#E5E7EB]',
      }
    default:
      return {
        teks: props.lencana,
        kelas: 'bg-[#F3F4F6] text-[#565B64] border-[#E5E7EB]',
      }
  }
})
</script>

<template>
  <span
    :class="[
      'inline-flex items-center font-medium rounded-lg border whitespace-nowrap',
      ukuran === 'kecil' && 'px-2 py-0.5 text-[11px]',
      ukuran === 'sedang' && 'px-2.5 py-1 text-xs',
      konfigurasi.kelas,
    ]"
  >
    {{ konfigurasi.teks }}
  </span>
</template>
