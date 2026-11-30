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
        kelas: 'bg-purple-50 text-purple-700 border-purple-200/80',
        dot: 'bg-purple-500',
      }
    case 'dipinjam':
      return {
        teks: 'Dipinjam',
        kelas: 'bg-sky-50 text-sky-700 border-sky-200/80',
        dot: 'bg-sky-500',
      }
    case 'terlambat': {
      const infoHari = props.hariTerlambat > 0 ? ` (${props.hariTerlambat} hr)` : ''
      return {
        teks: `Terlambat${infoHari}`,
        kelas: 'bg-rose-50 text-rose-700 border-rose-200/80',
        dot: 'bg-rose-500',
      }
    }
    case 'menunggu_verifikasi':
    case 'menunggu verifikasi':
      return {
        teks: 'Menunggu Verifikasi',
        kelas: 'bg-amber-50 text-amber-700 border-amber-200/80',
        dot: 'bg-amber-500',
      }
    case 'selesai':
      return {
        teks: 'Selesai',
        kelas: 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        dot: 'bg-emerald-500',
      }
    case 'dibatalkan':
    case 'batal':
      return {
        teks: 'Dibatalkan',
        kelas: 'bg-zinc-100 text-zinc-600 border-zinc-200',
        dot: 'bg-zinc-400',
      }
    default:
      return {
        teks: props.status,
        kelas: 'bg-zinc-100 text-zinc-700 border-zinc-200',
        dot: 'bg-zinc-400',
      }
  }
})
</script>

<template>
  <span
    :class="[
      'inline-flex items-center gap-1.5 font-mono font-medium rounded border tracking-tight whitespace-nowrap select-none',
      ukuran === 'kecil' && 'px-1.5 py-0.5 text-[11px]',
      ukuran === 'sedang' && 'px-2 py-0.5 text-xs',
      ukuran === 'besar' && 'px-2.5 py-1 text-xs md:text-sm',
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
