<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { kioskApi } from '@/api'
import KartuBarang from '@/components/KartuBarang.vue'
import Memuat from '@/components/Memuat.vue'
import PesanGalat from '@/components/PesanGalat.vue'
import StatusKosong from '@/components/StatusKosong.vue'
import TombolBesar from '@/components/TombolBesar.vue'

const router = useRouter()
const route = useRoute()

const items = ref([])
const kategoriList = ref([])
const kategoriTerpilih = ref(null)
const kataKunci = ref('')
const sedangMemuat = ref(false)
const pesanError = ref('')
const dropdownKategoriTerbuka = ref(false)
const refDropdownKategori = ref(null)

let timerDebounce = null

const petaKategori = computed(() => {
  const map = {}
  for (const kat of kategoriList.value) {
    map[kat.id] = kat.nama
  }
  return map
})

function namaKategori(id) {
  return petaKategori.value[id] || ''
}

async function muatKategori() {
  try {
    const res = await kioskApi.getCategories()
    kategoriList.value = res.data?.data || []
  } catch {
    kategoriList.value = []
  }
}

async function muatBarang() {
  sedangMemuat.value = true
  pesanError.value = ''

  try {
    const params = {}
    if (kataKunci.value.trim()) {
      params.q = kataKunci.value.trim()
    }
    if (kategoriTerpilih.value !== null) {
      params.kategori = kategoriTerpilih.value
    }

    const res = await kioskApi.getItems(params)
    items.value = res.data?.data || []
  } catch (err) {
    pesanError.value =
      err.pesanUmum ||
      err.response?.data?.pesan ||
      'Gagal memuat katalog barang. Periksa koneksi jaringan dan coba lagi.'
  } finally {
    sedangMemuat.value = false
  }
}

function onInputPencarian() {
  clearTimeout(timerDebounce)
  timerDebounce = setTimeout(() => {
    muatBarang()
  }, 200)
}

function bersihkanPencarian() {
  kataKunci.value = ''
  muatBarang()
}

function pilihKategori(id) {
  dropdownKategoriTerbuka.value = false
  if (kategoriTerpilih.value === id) return
  kategoriTerpilih.value = id
  muatBarang()
}

function toggleDropdownKategori() {
  dropdownKategoriTerbuka.value = !dropdownKategoriTerbuka.value
}

function tutupDropdownKategori() {
  dropdownKategoriTerbuka.value = false
}

function tanganiKlikDiLuar(event) {
  if (refDropdownKategori.value && !refDropdownKategori.value.contains(event.target)) {
    dropdownKategoriTerbuka.value = false
  }
}

function tanganiKeydown(e) {
  if (e.key === 'Escape' && dropdownKategoriTerbuka.value) {
    tutupDropdownKategori()
  }
}

function resetFilter() {
  kataKunci.value = ''
  kategoriTerpilih.value = null
  dropdownKategoriTerbuka.value = false
  muatBarang()
}

function onPilihBarang(barang) {
  router.push({
    path: '/pinjam',
    query: { item_id: barang.id },
  })
}

onMounted(async () => {
  window.addEventListener('keydown', tanganiKeydown)
  document.addEventListener('click', tanganiKlikDiLuar)

  if (route.query.q) {
    kataKunci.value = String(route.query.q)
  }
  if (route.query.kategori) {
    kategoriTerpilih.value = Number(route.query.kategori) || null
  }

  await muatKategori()
  await muatBarang()
})

onUnmounted(() => {
  window.removeEventListener('keydown', tanganiKeydown)
  document.removeEventListener('click', tanganiKlikDiLuar)
})
</script>

<template>
  <div class="space-y-6">
    <!-- Header Halaman Katalog (Kiosk Mandiri Peminjam) -->
    <div class="pb-4 border-b border-[#E5E7EB]">
      <h1 class="text-2xl md:text-3xl font-semibold tracking-[-0.025em] text-[#0B0C0E]">
        Katalog Barang
      </h1>
      <p class="text-sm text-[#565B64] mt-1">
        Daftar perangkat inventaris IT dan ketersediaan stok unit aktif untuk dipinjam
      </p>
    </div>

    <!-- Bilah Pencarian & Kategori Filter -->
    <div class="space-y-4 bg-white p-4 sm:p-5 rounded-2xl border border-[#E5E7EB] shadow-[0_1px_2px_rgba(11,12,14,0.04)]">
      <!-- Kolom Pencarian -->
      <div class="relative w-full">
        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#636973]">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>

        <input
          v-model="kataKunci"
          type="text"
          placeholder="Cari nama barang inventaris..."
          maxlength="100"
          class="w-full min-h-[44px] pl-10 pr-10 bg-[#F8F8F9] hover:bg-[#F3F4F6] focus:bg-white border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] placeholder:text-[#636973] focus:outline-none focus:border-[#1F4FE0] focus:ring-2 focus:ring-[#1F4FE0]/15 transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] font-sans"
          @input="onInputPencarian"
        />

        <button
          v-if="kataKunci"
          type="button"
          class="absolute inset-y-0 right-0 pr-3 flex items-center text-[#636973] hover:text-[#0B0C0E] cursor-pointer transition-colors duration-150"
          aria-label="Hapus kata kunci"
          @click="bersihkanPencarian"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Dropdown Kategori -->
      <div v-if="kategoriList.length > 0" class="flex flex-wrap items-center gap-2 pt-0.5 text-xs">
        <div ref="refDropdownKategori" class="relative">
          <div
            class="inline-flex items-center rounded-full border min-h-[44px] text-xs font-medium transition-[background-color,border-color,color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]"
            :class="kategoriTerpilih !== null
              ? 'bg-[#1F4FE0] text-white border-[#1F4FE0]'
              : 'bg-[#F8F8F9] text-[#0B0C0E] border-[#E5E7EB]'"
          >
            <button
              type="button"
              class="inline-flex items-center gap-2 pl-4 py-2 transition-colors duration-150 cursor-pointer select-none rounded-l-full min-h-[44px]"
              :class="[
                kategoriTerpilih !== null
                  ? 'pr-2 hover:bg-black/10'
                  : 'pr-4 rounded-r-full hover:bg-[#F3F4F6]',
              ]"
              aria-haspopup="listbox"
              :aria-expanded="dropdownKategoriTerbuka"
              @click.stop="toggleDropdownKategori"
            >
              <svg class="w-4 h-4 shrink-0" :class="kategoriTerpilih !== null ? 'text-white' : 'text-[#565B64]'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h7" />
              </svg>
              <span>{{ kategoriTerpilih !== null ? `Kategori: ${namaKategori(kategoriTerpilih)}` : 'Semua kategori' }}</span>
              <svg
                v-if="kategoriTerpilih === null"
                class="w-3.5 h-3.5 text-[#636973] shrink-0 transition-transform duration-150"
                :class="{ 'rotate-180': dropdownKategoriTerbuka }"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 9l-7 7-7-7" />
              </svg>
            </button>

            <button
              v-if="kategoriTerpilih !== null"
              type="button"
              class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] p-2 hover:bg-black/15 text-white transition-colors duration-150 cursor-pointer rounded-r-full border-l border-white/25"
              title="Hapus filter kategori"
              aria-label="Hapus filter kategori"
              @click.stop="pilihKategori(null)"
            >
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <!-- Dropdown Popover -->
          <div
            v-if="dropdownKategoriTerbuka"
            class="absolute left-0 top-full mt-2 w-72 sm:w-80 max-h-72 overflow-y-auto rounded-2xl bg-white border border-[#E5E7EB] shadow-[0_1px_2px_rgba(11,12,14,0.08),0_12px_32px_-10px_rgba(11,12,14,0.18)] p-2 z-30 space-y-1"
            role="listbox"
            aria-label="Pilihan Kategori"
          >
            <div class="px-3 py-1.5 text-xs font-medium text-[#636973] flex items-center justify-between">
              <span>Daftar kategori</span>
              <span class="text-[11px] text-[#636973] font-mono tabular-nums">{{ kategoriList.length }} kategori</span>
            </div>

            <!-- Opsi Semua Kategori -->
            <button
              type="button"
              :class="[
                'w-full text-left px-3 py-2.5 min-h-[44px] rounded-xl text-xs font-medium flex items-center justify-between transition-colors duration-150 cursor-pointer select-none',
                kategoriTerpilih === null
                  ? 'bg-[#E9EEFD] text-[#1840BD]'
                  : 'text-[#565B64] hover:bg-[#F3F4F6] hover:text-[#0B0C0E]',
              ]"
              role="option"
              :aria-selected="kategoriTerpilih === null"
              @click="pilihKategori(null)"
            >
              <div class="flex items-center gap-2">
                <span class="w-1.5 h-1.5 rounded-full" :class="kategoriTerpilih === null ? 'bg-[#1F4FE0]' : 'bg-[#D1D5DB]'" aria-hidden="true"></span>
                <span>Semua kategori</span>
              </div>
              <svg v-if="kategoriTerpilih === null" class="w-4 h-4 text-[#1F4FE0]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7" />
              </svg>
            </button>

            <div class="h-px bg-[#E5E7EB] my-1" />

            <!-- Daftar Semua Kategori dari Database -->
            <button
              v-for="kat in kategoriList"
              :key="kat.id"
              type="button"
              :class="[
                'w-full text-left px-3 py-2.5 min-h-[44px] rounded-xl text-xs font-medium flex items-center justify-between transition-colors duration-150 cursor-pointer select-none capitalize',
                kategoriTerpilih === kat.id
                  ? 'bg-[#E9EEFD] text-[#1840BD]'
                  : 'text-[#565B64] hover:bg-[#F3F4F6] hover:text-[#0B0C0E]',
              ]"
              role="option"
              :aria-selected="kategoriTerpilih === kat.id"
              @click="pilihKategori(kat.id)"
            >
              <div class="flex items-center gap-2">
                <span class="w-1.5 h-1.5 rounded-full" :class="kategoriTerpilih === kat.id ? 'bg-[#1F4FE0]' : 'bg-[#D1D5DB]'" aria-hidden="true"></span>
                <span>{{ kat.nama }}</span>
              </div>
              <svg v-if="kategoriTerpilih === kat.id" class="w-4 h-4 text-[#1F4FE0]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Status Memuat -->
    <div v-if="sedangMemuat" class="py-12">
      <Memuat tipe="skeleton" :baris="6" teks="Memuat daftar barang inventaris..." />
    </div>

    <!-- Status Galat API -->
    <div v-else-if="pesanError" class="py-4">
      <PesanGalat
        judul="Gagal Memuat Katalog"
        :pesan="pesanError"
        :bisa-dicoba-lagi="true"
        teks-coba-lagi="Muat Ulang"
        @coba-lagi="muatBarang"
      />
    </div>

    <!-- Status Kosong -->
    <div v-else-if="items.length === 0" class="py-8">
      <StatusKosong
        judul="Barang Tidak Ditemukan"
        pesan="Tidak ada barang inventaris yang sesuai dengan kata kunci pencarian atau kategori yang dipilih."
      >
        <TombolBesar
          v-if="kataKunci || kategoriTerpilih !== null"
          varian="sekunder"
          ukuran="sedang"
          @click="resetFilter"
        >
          Reset Filter & Pencarian
        </TombolBesar>
      </StatusKosong>
    </div>

    <!-- Grid Kartu Barang -->
    <div v-else class="space-y-4">
      <div class="flex items-center justify-between text-xs text-[#565B64] px-1">
        <span>Menampilkan <strong class="text-[#0B0C0E] font-semibold font-mono tabular-nums">{{ items.length }}</strong> barang</span>
        <span>Stok 0 ditandai habis dan dinonaktifkan</span>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-5">
        <KartuBarang
          v-for="item in items"
          :key="item.id"
          :barang="item"
          :kategori-nama="namaKategori(item.kategori_id)"
          @pilih="onPilihBarang"
        />
      </div>
    </div>
  </div>
</template>
