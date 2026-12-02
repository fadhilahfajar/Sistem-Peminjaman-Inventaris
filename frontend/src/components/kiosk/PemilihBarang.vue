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
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0B0C0E]/60 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="`${dialogId}-judul`"
      :aria-describedby="`${dialogId}-keterangan`"
    >
      <div class="w-full max-w-2xl max-h-[92vh] bg-white rounded-3xl shadow-[0_1px_2px_rgba(11,12,14,0.12),0_16px_48px_-12px_rgba(11,12,14,0.28)] border border-[#E5E7EB] flex flex-col overflow-hidden">
        <div class="px-6 pt-6 pb-4 border-b border-[#E5E7EB]">
          <h2 :id="`${dialogId}-judul`" class="text-xl font-semibold tracking-[-0.02em] text-[#0B0C0E]">
            Pilih Barang Inventaris
          </h2>
          <p class="text-sm text-[#565B64] mt-1">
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
            class="w-full min-h-[44px] px-4 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm md:text-base text-[#0B0C0E] placeholder:text-[#636973] focus:bg-white focus:outline-none focus:border-[#1F4FE0] focus:ring-2 focus:ring-[#1F4FE0]/15 transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]"
          >
        </div>

        <div class="px-6 py-4 flex-1 min-h-0 overflow-y-auto max-h-[min(52vh,420px)] space-y-2">
          <div
            v-for="b in daftarTampil"
            :key="b.id"
            :class="[
              'rounded-xl border border-[#E5E7EB] p-3 flex items-center justify-between gap-3 min-h-[64px] transition-[background-color,border-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]',
              apakahDipilih(b)
                ? 'border-[#1F4FE0] bg-[#E9EEFD]/65'
                : 'bg-white hover:bg-[#F8F8F9]',
              status(b) !== 'tersedia' && 'bg-[#F3F4F6]/65 opacity-80',
            ]"
          >
            <div class="flex items-center gap-3 min-w-0">
              <!-- Thumbnail Foto Barang -->
              <div class="w-12 h-12 rounded-lg overflow-hidden bg-[#F3F4F6] border border-[#E5E7EB] shrink-0 flex items-center justify-center">
                <img
                  v-if="b.foto_url"
                  :src="b.foto_url"
                  :alt="b.nama"
                  width="48"
                  height="48"
                  class="w-full h-full object-cover"
                  loading="lazy"
                />
                <svg v-else class="w-5 h-5 text-[#636973]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
              </div>

              <div class="min-w-0">
                <p class="font-semibold text-[#0B0C0E] text-sm md:text-base truncate">
                  {{ b.nama }}
                </p>
                <p
                  class="text-xs font-mono tabular-nums mt-0.5"
                  :class="status(b) === 'habis' ? 'text-[#B91C1C]' : 'text-[#166534]'"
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
                'shrink-0 inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-full border text-sm font-medium cursor-pointer select-none transition-[background-color,border-color,color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1F4FE0]',
                apakahDipilih(b)
                  ? 'border-[#1F4FE0] bg-[#1F4FE0] text-white'
                  : 'border-[#E5E7EB] bg-white text-[#0B0C0E] hover:bg-[#F3F4F6] hover:border-[#D1D5DB]',
              ]"
              @click="pilih(b)"
            >
              <svg
                v-if="apakahDipilih(b)"
                class="w-4 h-4 shrink-0 text-white"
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
              :class="status(b) === 'form' ? 'text-[#565B64]' : 'text-[#636973]'"
            >
              <svg
                v-if="status(b) === 'form'"
                class="w-4 h-4 shrink-0 text-[#1F4FE0]"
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
            class="text-sm text-[#565B64] text-center py-8"
          >
            Tidak ada barang yang cocok dengan pencarian
          </p>
        </div>

        <div class="px-6 py-3 bg-[#F8F8F9] border-t border-[#E5E7EB]">
          <p
            :id="`${dialogId}-keterangan`"
            aria-live="polite"
            class="text-sm text-[#565B64] min-h-[24px]"
          >
            {{ keterangan }}
          </p>
        </div>

        <div class="sticky bottom-0 px-6 py-4 border-t border-[#E5E7EB] bg-white flex flex-col-reverse sm:flex-row gap-3 sm:justify-end">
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
