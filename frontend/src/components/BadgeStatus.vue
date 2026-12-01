<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: {
    type: String,
    required: true,
  },
  hariTerlambat: {
    type: Number,
    default: 0,
  },
  ukuran: {
    type: String,
    default: 'sedang',
    validator: (v) => ['kecil', 'sedang', 'besar'].includes(v),
  },
})

const konfigurasi = computed(() => {
  const norm = (props.status || '').toLowerCase().trim()

  switch (norm) {
    case 'dipesan':
      return {
        teks: 'Dipesan',
        kelas: 'bg-[#F5F1F8] text-[#66487D] border-[#DDD1E6]',
        dot: 'bg-[#7A5994]',
      }
    case 'dipinjam':
      return {
        teks: 'Dipinjam',
        kelas: 'bg-[#EFF4F8] text-[#2E5A7D] border-[#CBDCE8]',
        dot: 'bg-[#3C729C]',
      }
    case 'terlambat': {
      const infoHari = props.hariTerlambat > 0 ? ` (${props.hariTerlambat} hr)` : ''
      return {
        teks: `Terlambat${infoHari}`,
        kelas: 'bg-[#FDF1EF] text-[#B9382C] border-[#F2CFCB]',
        dot: 'bg-[#B9382C]',
      }
    }
    case 'menunggu_verifikasi':
    case 'menunggu verifikasi':
      return {
        teks: 'Menunggu Verifikasi',
        kelas: 'bg-[#FBF5E6] text-[#925E12] border-[#EBD9B2]',
        dot: 'bg-[#B4771B]',
      }
    case 'selesai':
      return {
        teks: 'Selesai',
        kelas: 'bg-[#EEF6F1] text-[#2F6F4E] border-[#C7E0D1]',
        dot: 'bg-[#2F6F4E]',
      }
    case 'dibatalkan':
    case 'batal':
      return {
        teks: 'Dibatalkan',
        kelas: 'bg-[#EFEAE1] text-[#5E554A] border-[#E6E0D5]',
        dot: 'bg-[#7B7266]',
      }
    default:
      return {
        teks: props.status,
        kelas: 'bg-[#EFEAE1] text-[#5E554A] border-[#E6E0D5]',
        dot: 'bg-[#7B7266]',
      }
  }
})
</script>

<template>
  <span
    :class="[
      'inline-flex items-center gap-1.5 font-medium rounded-md border whitespace-nowrap select-none tabular-nums',
      ukuran === 'kecil' && 'px-2 py-0.5 text-xs',
      ukuran === 'sedang' && 'px-2.5 py-1 text-xs',
      ukuran === 'besar' && 'px-3 py-1.5 text-xs md:text-sm',
      konfigurasi.kelas,
    ]"
  >
    <span
      :class="['w-1.5 h-1.5 rounded-full shrink-0', konfigurasi.dot]"
      aria-hidden="true"
    />
    <span>{{ konfigurasi.teks }}</span>
  </span>
</template>
