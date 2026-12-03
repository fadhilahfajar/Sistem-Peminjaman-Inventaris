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
        kelas: 'bg-[#F5F3FF] text-[#5B21B6] border-[#DDD6FE]',
        dot: 'bg-[#6D28D9]',
      }
    case 'dipinjam':
      return {
        teks: 'Dipinjam',
        kelas: 'bg-[#E9EEFD] text-[#1840BD] border-[#C7D6FA]',
        dot: 'bg-[#1F4FE0]',
      }
    case 'terlambat': {
      const infoHari = props.hariTerlambat > 0 ? ` (${props.hariTerlambat} hr)` : ''
      return {
        teks: `Terlambat${infoHari}`,
        kelas: 'bg-[#FEF2F2] text-[#B91C1C] border-[#FECACA]',
        dot: 'bg-[#DC2626]',
      }
    }
    case 'menunggu_verifikasi':
    case 'menunggu verifikasi':
      return {
        teks: 'Menunggu Verifikasi',
        kelas: 'bg-[#FFF7ED] text-[#C2410C] border-[#FED7AA]',
        dot: 'bg-[#FF6B1A]',
      }
    case 'selesai':
      return {
        teks: 'Selesai',
        kelas: 'bg-[#ECFDF3] text-[#166534] border-[#BBF7D0]',
        dot: 'bg-[#16A34A]',
      }
    case 'dibatalkan':
    case 'batal':
      return {
        teks: 'Dibatalkan',
        kelas: 'bg-[#F3F4F6] text-[#565B64] border-[#E5E7EB]',
        dot: 'bg-[#636973]',
      }
    default:
      return {
        teks: props.status,
        kelas: 'bg-[#F3F4F6] text-[#565B64] border-[#E5E7EB]',
        dot: 'bg-[#636973]',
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
