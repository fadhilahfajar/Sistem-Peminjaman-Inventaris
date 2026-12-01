<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import TombolBesar from '@/components/TombolBesar.vue'

const props = defineProps({
  kode: {
    type: [String, Number],
    default: null,
  },
})

const route = useRoute()
const router = useRouter()

const kodeAktif = computed(() => {
  if (props.kode) return String(props.kode)
  if (route.meta?.statusGalat) return String(route.meta.statusGalat)
  if (route.path === '/403') return '403'
  if (route.path === '/419') return '419'
  return '404'
})

const DATA_GALAT = {
  403: {
    judul: 'Akses Ditolak',
    pesan: 'Anda tidak memiliki izin untuk mengakses halaman ini.',
    aksiLabel: 'Kembali ke Beranda',
    aksiTujuan: '/',
  },
  404: {
    judul: 'Halaman Tidak Ditemukan',
    pesan: 'Halaman yang Anda tuju tidak ditemukan atau tautan salah.',
    aksiLabel: 'Kembali ke Beranda',
    aksiTujuan: '/',
  },
  419: {
    judul: 'Sesi Berakhir',
    pesan: 'Sesi berakhir, silakan masuk lagi.',
    aksiLabel: 'Masuk Lagi',
    aksiTujuan: '/admin/login?sesi=berakhir',
  },
}

const info = computed(() => DATA_GALAT[kodeAktif.value] || DATA_GALAT['404'])

function kembali() {
  router.push(info.value.aksiTujuan)
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-[#F7F4EE] p-4 font-sans text-[#1F1B16]">
    <div class="max-w-md w-full bg-[#FDFBF7] p-8 rounded-2xl border border-[#E6E0D5] shadow-[0_8px_24px_-12px_rgba(31,27,22,0.08)] text-center space-y-5">
      <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-[#EFEAE1] border border-[#E6E0D5] text-[#1F1B16] font-medium text-2xl font-mono tabular-nums">
        {{ kodeAktif }}
      </div>

      <div class="space-y-1.5">
        <h1 class="text-xl md:text-2xl font-medium text-[#1F1B16]">
          {{ info.judul }}
        </h1>
        <p class="text-sm text-[#5E554A] leading-relaxed">
          {{ info.pesan }}
        </p>
      </div>

      <div class="pt-2">
        <TombolBesar
          varian="aksen"
          ukuran="sedang"
          class="w-full justify-center"
          @click="kembali"
        >
          {{ info.aksiLabel }}
        </TombolBesar>
      </div>
    </div>
  </div>
</template>
