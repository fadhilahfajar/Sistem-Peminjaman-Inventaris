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
        kelas: 'bg-[#FBF5E6] text-[#8A5A0A] border-[#E6D4A8]',
      }
    case 'ada_klaim_menunggu':
    case 'klaim_menunggu':
      return {
        teks: 'Ada klaim menunggu',
        kelas: 'bg-[#FBF5E6] text-[#8A5A0A] border-[#E6D4A8]',
      }
    case 'diperpanjang': {
      const info = props.diperpanjangKali > 0 ? ` ${props.diperpanjangKali}×` : ''
      return {
        teks: `Diperpanjang${info}`,
        kelas: 'bg-[#EFF4F8] text-[#2E5A7D] border-[#CDDCE8]',
      }
    }
    case 'ada_catatan':
    case 'catatan':
      return {
        teks: 'Ada catatan',
        kelas: 'bg-[#EFEAE1] text-[#5E554A] border-[#E6E0D5]',
      }
    default:
      return {
        teks: props.lencana,
        kelas: 'bg-[#EFEAE1] text-[#5E554A] border-[#E6E0D5]',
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
