<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import TombolBesar from '@/components/TombolBesar.vue'
import {
  hitungTersembunyi,
  keteranganPilihan,
  statusPilihan,
  toggleDipilih,
} from '@/utils/pemilihBarang'

const props = defineProps({
  terbuka: { type: Boolean, default: false },
  barang: { type: Array, default: () => [] },
  idsDiKeranjang: { type: Array, default: () => [] },
  generasiSesi: { type: Number, default: 0 },
})
const emit = defineEmits(['update:terbuka', 'konfirmasi'])

const dialogId = 'pemilih-barang'
const inputCari = ref(null)
const cari = ref('')
const dipilih = ref([])

const idsSet = computed(() => new Set(props.idsDiKeranjang))
const daftarTampil = computed(() => {
  const q = cari.value.trim().toLowerCase()
  return props.barang.filter((b) => !q || b.nama.toLowerCase().includes(q))
})
const barangDipilih = computed(() =>
  props.barang.filter((b) => dipilih.value.includes(b.id)),
)
const keterangan = computed(() =>
  keteranganPilihan(
    barangDipilih.value,
    hitungTersembunyi(barangDipilih.value, daftarTampil.value),
  ),
)
const teksUtama = computed(() => {
  const n = dipilih.value.length
  return n === 0 ? 'Pilih barang dulu' : `Tambahkan ${n} barang`
})

function status(b) {
  return statusPilihan(b, idsSet.value)
}
function apakahDipilih(b) {
  return dipilih.value.includes(b.id)
}
function pilih(b) {
  if (status(b) !== 'tersedia') return
  dipilih.value = toggleDipilih(dipilih.value, b.id)
}
function tutup() {
  dipilih.value = []
  cari.value = ''
  emit('update:terbuka', false)
}
function konfirmasi() {
  if (barangDipilih.value.length === 0) return
  emit('konfirmasi', barangDipilih.value)
  tutup()
}
function handleKeydown(e) {
  if (e.key === 'Escape' && props.terbuka) tutup()
}

watch(
  () => props.terbuka,
  (buka) => {
    if (buka) {
      dipilih.value = []
      cari.value = ''
      document.body.classList.add('overflow-hidden')
      nextTick(() => inputCari.value?.focus())
    } else {
      document.body.classList.remove('overflow-hidden')
    }
  },
)

// Idle reset menaikkan generasi sesi: popup ikut tertutup, pilihan dibuang.
watch(
  () => props.generasiSesi,
  () => {
    if (props.terbuka) tutup()
  },
)

onMounted(() => window.addEventListener('keydown', handleKeydown))
onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown)
  document.body.classList.remove('overflow-hidden')
})
</script>

<template>
  <Teleport to="body">
    <div
      v-if="terbuka"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#191613]/60 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="`${dialogId}-judul`"
      :aria-describedby="`${dialogId}-keterangan`"
    >
      <div class="w-full max-w-2xl max-h-[92vh] bg-[#FDFBF7] rounded-2xl shadow-[0_16px_48px_rgba(25,22,19,0.22)] border border-[#E6E0D5] flex flex-col overflow-hidden">
        <div class="px-6 pt-6 pb-4 border-b border-[#E6E0D5]">
          <h2 :id="`${dialogId}-judul`" class="text-xl font-medium text-[#1F1B16]">
            Pilih Barang Inventaris
          </h2>
          <p class="text-sm text-[#5E554A] mt-1">
            Pilih beberapa barang sekaligus, lalu atur jumlah tiap unit di formulir
          </p>
        </div>

        <div class="px-6 pt-4">
          <label :for="`${dialogId}-cari`" class="sr-only">Cari nama barang</label>
          <input
            :id="`${dialogId}-cari`"
            ref="inputCari"
            v-model="cari"
            type="text"
            placeholder="Cari nama barang"
            class="w-full min-h-[44px] px-4 bg-[#F7F4EE] border border-[#E6E0D5] rounded-xl text-sm md:text-base text-[#1F1B16] placeholder:text-[#7B7266] focus:bg-[#FDFBF7] focus:outline-none focus:border-[#A35A18] focus:ring-2 focus:ring-[#A35A18]/15 transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]"
          >
        </div>

        <div class="px-6 py-4 flex-1 min-h-0 overflow-y-auto max-h-[min(52vh,420px)] space-y-2">
          <div
            v-for="b in daftarTampil"
            :key="b.id"
            :class="[
              'rounded-xl border border-[#E6E0D5] border-l-[3px] p-3 flex items-center justify-between gap-3 min-h-[64px] transition-[background-color,border-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]',
              apakahDipilih(b)
                ? 'border-l-[#A35A18] bg-[#F6E9D8]/45'
                : 'border-l-transparent bg-[#FDFBF7] hover:bg-[#F7F4EE]/70',
              status(b) !== 'tersedia' && 'bg-[#EFEAE1]/55 opacity-80',
            ]"
          >
            <div class="flex items-center gap-3 min-w-0">
              <!-- Thumbnail Foto Barang -->
              <div class="w-12 h-12 rounded-lg overflow-hidden bg-[#EFEAE1] border border-[#E6E0D5] shrink-0 flex items-center justify-center">
                <img
                  v-if="b.foto_url"
                  :src="b.foto_url"
                  :alt="b.nama"
                  width="48"
                  height="48"
                  class="w-full h-full object-cover"
                  loading="lazy"
                />
                <svg v-else class="w-5 h-5 text-[#7B7266]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
              </div>

              <div class="min-w-0">
                <p class="font-medium text-[#1F1B16] text-sm md:text-base truncate">
                  {{ b.nama }}
                </p>
                <p
                  class="text-xs font-mono tabular-nums mt-0.5"
                  :class="status(b) === 'habis' ? 'text-[#B9382C]' : 'text-[#2E6A4E]'"
                >
                  {{ status(b) === 'habis' ? 'Stok habis' : `Tersedia ${b.tersedia} unit` }}
                </p>
              </div>
            </div>

            <button
              v-if="status(b) === 'tersedia'"
              type="button"
              :aria-pressed="apakahDipilih(b) ? 'true' : 'false'"
              :class="[
                'shrink-0 inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-xl border text-sm font-medium cursor-pointer select-none transition-[background-color,border-color,color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#A35A18]',
                apakahDipilih(b)
                  ? 'border-[#A35A18] bg-[#A35A18] text-[#FDFBF7]'
                  : 'border-[#E6E0D5] bg-[#FDFBF7] text-[#1F1B16] hover:bg-[#EFEAE1] hover:border-[#D6CEC1]',
              ]"
              @click="pilih(b)"
            >
              <svg
                v-if="apakahDipilih(b)"
                class="w-4 h-4 shrink-0 text-[#FDFBF7]"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7" />
              </svg>
              <span>{{ apakahDipilih(b) ? 'Dipilih' : '+ Pilih' }}</span>
            </button>

            <span
              v-else
              class="shrink-0 inline-flex items-center gap-1.5 min-h-[44px] px-3 text-xs md:text-sm font-medium"
              :class="status(b) === 'form' ? 'text-[#5E554A]' : 'text-[#7B7266]'"
            >
              <svg
                v-if="status(b) === 'form'"
                class="w-4 h-4 shrink-0 text-[#A35A18]"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7" />
              </svg>
              <span>{{ status(b) === 'form' ? 'Sudah di formulir' : 'Habis' }}</span>
            </span>
          </div>

          <p
            v-if="daftarTampil.length === 0"
            class="text-sm text-[#5E554A] text-center py-8"
          >
            Tidak ada barang yang cocok dengan pencarian
          </p>
        </div>

        <div class="px-6 py-3 bg-[#F7F4EE]/70 border-t border-[#E6E0D5]">
          <p
            :id="`${dialogId}-keterangan`"
            aria-live="polite"
            class="text-sm text-[#5E554A] min-h-[24px]"
          >
            {{ keterangan }}
          </p>
        </div>

        <div class="sticky bottom-0 px-6 py-4 border-t border-[#E6E0D5] bg-[#FDFBF7] flex flex-col-reverse sm:flex-row gap-3 sm:justify-end">
          <TombolBesar
            varian="sekunder"
            ukuran="sedang"
            lebar-penuh
            class="sm:w-auto"
            @click="tutup"
          >
            Tutup
          </TombolBesar>
          <TombolBesar
            varian="aksen"
            ukuran="sedang"
            lebar-penuh
            class="sm:w-auto"
            :dinonaktifkan="dipilih.length === 0"
            @click="konfirmasi"
          >
            {{ teksUtama }}
          </TombolBesar>
        </div>
      </div>
    </div>
  </Teleport>
</template>
