<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { kioskApi } from '@/api'
import KartuBarang from '@/components/KartuBarang.vue'
import { useKioskStore } from '@/stores/kiosk'

const router = useRouter()
const kioskStore = useKioskStore()

const kataKunciCari = ref('')
const semuaKategori = ref([])
const kategoriTerpilih = ref(null)
const dropdownKategoriTerbuka = ref(false)
const refDropdownKategori = ref(null)

const waktuSekarang = ref('')
const tanggalSekarang = ref('')

const statsStok = ref({
  total: 0,
  tersedia: 0,
  dipinjam: 0,
  rusak: 0,
  jenis_barang: 0,
})
const memuatStats = ref(true)

const daftarBarangPratinjau = ref([])
const memuatBarangPratinjau = ref(true)

let timerJam = null

const salamWaktu = computed(() => {
  const jam = new Date().getHours()
  if (jam >= 4 && jam < 11) return 'Selamat Pagi'
  if (jam >= 11 && jam < 15) return 'Selamat Siang'
  if (jam >= 15 && jam < 18) return 'Selamat Sore'
  return 'Selamat Malam'
})

function perbaruiWaktu() {
  const sekarang = new Date()
  const jam = String(sekarang.getHours()).padStart(2, '0')
  const menit = String(sekarang.getMinutes()).padStart(2, '0')
  waktuSekarang.value = `${jam}.${menit} WIB`

  const opsiTanggal = {
    weekday: 'long',
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  }
  tanggalSekarang.value = sekarang.toLocaleDateString('id-ID', opsiTanggal)
}

async function muatKategori() {
  try {
    const res = await kioskApi.getCategories()
    semuaKategori.value = res.data?.data || []
  } catch {
    semuaKategori.value = []
  }
}

async function muatStats() {
  memuatStats.value = true
  try {
    const res = await kioskApi.getStats()
    if (res.data?.data) {
      statsStok.value = res.data.data
    }
  } catch {
    // Tetap gunakan nilai awal bila permintaan statistik gagal
  } finally {
    memuatStats.value = false
  }
}

async function muatBarangPratinjau() {
  memuatBarangPratinjau.value = true
  try {
    const params = {}
    if (kategoriTerpilih.value !== null) {
      params.kategori = kategoriTerpilih.value
    }
    const res = await kioskApi.getItems(params)
    daftarBarangPratinjau.value = (res.data?.data || []).slice(0, 6)
  } catch {
    daftarBarangPratinjau.value = []
  } finally {
    memuatBarangPratinjau.value = false
  }
}

function toggleDropdownKategori() {
  dropdownKategoriTerbuka.value = !dropdownKategoriTerbuka.value
}

function tutupDropdownKategori() {
  dropdownKategoriTerbuka.value = false
}

function pilihKategori(id) {
  dropdownKategoriTerbuka.value = false
  if (kategoriTerpilih.value === id) return
  kategoriTerpilih.value = id
  muatBarangPratinjau()
}

function namaKategori(id) {
  const k = semuaKategori.value.find((item) => item.id === id)
  return k?.nama || ''
}

function onPilihBarang(barang) {
  router.push({
    path: '/pinjam',
    query: { item_id: barang.id },
  })
}

function lakukanPencarian() {
  const q = kataKunciCari.value.trim()
  if (!q) {
    if (kategoriTerpilih.value !== null) {
      router.push({
        path: '/katalog',
        query: { kategori: kategoriTerpilih.value },
      })
    } else {
      router.push('/katalog')
    }
    return
  }

  // Jika input adalah kode transaksi peminjaman PJM-
  // Privasi kode: simpan di memori kioskStore, tidak di URL (UI-03, BR-17)
  if (q.toUpperCase().startsWith('PJM-')) {
    kioskStore.setKode(q.toUpperCase())
    router.push('/cek')
  } else {
    const query = { q }
    if (kategoriTerpilih.value !== null) {
      query.kategori = kategoriTerpilih.value
    }
    router.push({
      path: '/katalog',
      query,
    })
  }
}

const modulKiosk = [
  {
    judul: 'Pinjam Perangkat Baru',
    deskripsi: 'Ajukan peminjaman laptop, monitor, proyektor, atau kabel adaptor untuk keperluan tugas hari ini atau pemesanan terjadwal.',
    rute: '/pinjam',
    key: 'Tombol 2',
    aksi: 'Mulai Peminjaman',
    tipeIkon: 'pinjam',
    warnaIkon: 'bg-[#D8EA5E]/20 text-[#2C3600] border-[#D8EA5E]/50',
  },
  {
    judul: 'Cek Status & Kembalikan',
    deskripsi: 'Periksa batas waktu kembali, cetak ulang struk, ajukan klaim pengembalian fisik, atau ajukan perpanjangan durasi pinjam.',
    rute: '/cek',
    key: 'Tombol 3',
    aksi: 'Periksa Transaksi',
    tipeIkon: 'cek',
    warnaIkon: 'bg-amber-50 text-amber-700 border-amber-200/80',
  },
  {
    judul: 'Katalog Ketersediaan',
    deskripsi: 'Lihat daftar lengkap unit inventaris IT, periksa spesifikasi perangkat, dan pantau jumlah unit siap pakai sebelum meminjam.',
    rute: '/katalog',
    key: 'Tombol 1',
    aksi: 'Jelajahi Stok Unit',
    tipeIkon: 'katalog',
    warnaIkon: 'bg-sky-50 text-sky-700 border-sky-200/80',
  },
]

function navigasi(rute) {
  router.push(rute)
}

function tanganiKlikDiLuar(e) {
  if (refDropdownKategori.value && !refDropdownKategori.value.contains(e.target)) {
    tutupDropdownKategori()
  }
}

function tanganiKeydown(e) {
  if (e.key === 'Escape') {
    if (dropdownKategoriTerbuka.value) {
      tutupDropdownKategori()
      return
    }
  }

  const tag = e.target?.tagName?.toLowerCase()
  if (tag === 'input' || tag === 'textarea' || tag === 'select') return

  if (e.key === '1') {
    navigasi('/katalog')
  } else if (e.key === '2') {
    navigasi('/pinjam')
  } else if (e.key === '3') {
    navigasi('/cek')
  }
}

onMounted(() => {
  perbaruiWaktu()
  timerJam = setInterval(perbaruiWaktu, 1000)
  muatKategori()
  muatStats()
  muatBarangPratinjau()
  window.addEventListener('keydown', tanganiKeydown)
  document.addEventListener('click', tanganiKlikDiLuar)
})

onUnmounted(() => {
  clearInterval(timerJam)
  window.removeEventListener('keydown', tanganiKeydown)
  document.removeEventListener('click', tanganiKlikDiLuar)
})
</script>

<template>
  <div class="py-2 md:py-6 space-y-8 max-w-6xl mx-auto">
    <!-- Hero Banner dengan Jam & Tanggal Real-Time -->
    <div class="relative bg-white rounded-3xl p-6 md:p-10 border border-[#E2E4DD] shadow-2xs space-y-6">
      <div class="flex flex-col md:flex-row md:items-start justify-between gap-6">
        <div class="space-y-3 max-w-2xl">
          <h1 class="text-3xl md:text-4xl font-extrabold text-[#151815] tracking-tight">
            {{ salamWaktu }}, Rekan Solopos!
          </h1>
          <p class="text-sm md:text-base text-[#5C6159] leading-relaxed">
            Layanan mandiri peminjaman perangkat laptop, monitor, kabel proyektor, dan adaptor kerja untuk tugas peliputan, produksi, serta kegiatan rapat divisi.
          </p>
        </div>

        <!-- Widget Waktu & Tanggal Real-Time -->
        <div class="self-start px-4 py-3 rounded-2xl bg-[#F3F4F0] border border-[#E2E4DD] flex items-center gap-3 shrink-0 shadow-2xs">
          <div class="w-9 h-9 rounded-xl bg-white border border-[#E2E4DD] flex items-center justify-center text-[#859815] shadow-2xs shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <div>
            <div class="text-base md:text-lg font-mono font-bold text-[#151815] tracking-tight">
              {{ waktuSekarang }}
            </div>
            <div class="text-[11px] font-medium text-[#5C6159]">
              {{ tanggalSekarang }}
            </div>
          </div>
        </div>
      </div>

      <!-- Kotak Pencarian Unit Cepat -->
      <form class="space-y-3 pt-2" @submit.prevent="lakukanPencarian">
        <div class="relative flex items-center">
          <div class="absolute left-4 text-[#8E938A] pointer-events-none">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </div>

          <input
            v-model="kataKunciCari"
            type="text"
            placeholder="Cari nama unit perangkat (misal: Laptop, Proyektor, HDMI)..."
            class="w-full min-h-[52px] pl-12 pr-28 md:pr-32 bg-[#F3F4F0] border border-[#E2E4DD] rounded-2xl text-sm md:text-base text-[#151815] placeholder:text-[#8E938A] focus:bg-white focus:outline-none focus:border-[#151815] transition-all font-sans"
          />

          <!-- Tombol Reset Cepat Kata Kunci -->
          <button
            v-if="kataKunciCari"
            type="button"
            class="absolute right-24 md:right-28 pr-1 flex items-center text-[#8E938A] hover:text-[#151815] cursor-pointer min-h-[44px]"
            aria-label="Hapus kata kunci pencarian"
            @click="kataKunciCari = ''"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>

          <button
            type="submit"
            class="absolute right-2 px-4 py-2.5 min-h-[44px] rounded-xl bg-[#D8EA5E] text-[#151815] text-xs md:text-sm font-bold hover:bg-[#c9dc4b] transition-colors cursor-pointer flex items-center gap-1.5 shadow-xs"
          >
            <span>Cari</span>
            <span aria-hidden="true">&rarr;</span>
          </button>
        </div>

        <!-- Bilah Pemilih Kategori: Dropdown Popover Minimalis Identik dengan Halaman Katalog -->
        <div v-if="semuaKategori.length > 0" class="flex flex-wrap items-center gap-2 pt-0.5 text-xs">
          <div ref="refDropdownKategori" class="relative">
            <div
              class="inline-flex items-center rounded-xl bg-[#F3F4F0] text-[#151815] border border-[#E2E4DD] shadow-2xs min-h-[44px] text-xs font-semibold transition-all"
              :class="{ 'border-[#8E938A] bg-white': kategoriTerpilih !== null }"
            >
              <button
                type="button"
                class="inline-flex items-center gap-2 pl-3.5 py-2 hover:bg-[#E2E4DD]/60 active:bg-[#E2E4DD] transition-colors cursor-pointer select-none rounded-l-xl min-h-[44px]"
                :class="kategoriTerpilih !== null ? 'pr-2' : 'pr-3.5 rounded-r-xl'"
                aria-haspopup="listbox"
                :aria-expanded="dropdownKategoriTerbuka"
                @click.stop="toggleDropdownKategori"
              >
                <svg class="w-4 h-4 text-[#5C6159] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" />
                </svg>
                <span>{{ kategoriTerpilih !== null ? `Kategori: ${namaKategori(kategoriTerpilih)}` : 'Kategori' }}</span>
                <svg
                  v-if="kategoriTerpilih === null"
                  class="w-3.5 h-3.5 text-[#8E938A] shrink-0 transition-transform duration-150"
                  :class="{ 'rotate-180': dropdownKategoriTerbuka }"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
              </button>

              <!-- Titik Silang (x) di dalam Kategori: jika dipilih, klik tanda silang ini untuk reset -->
              <button
                v-if="kategoriTerpilih !== null"
                type="button"
                class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] p-2 hover:bg-[#E2E4DD] active:bg-[#D5D8D0] text-[#5C6159] hover:text-[#151815] transition-colors cursor-pointer rounded-r-xl border-l border-[#E2E4DD]"
                title="Hapus filter kategori"
                aria-label="Hapus filter kategori"
                @click.stop="pilihKategori(null)"
              >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>

            <!-- Dropdown Popover Mengambang (Tanpa Backdrop Hitam, Identik dengan Katalog) -->
            <div
              v-if="dropdownKategoriTerbuka"
              class="absolute left-0 top-full mt-1.5 w-72 sm:w-80 max-h-72 overflow-y-auto rounded-2xl bg-white border border-[#E2E4DD] shadow-xl p-2 z-30 space-y-1 animate-in fade-in duration-100"
              role="listbox"
              aria-label="Pilihan Kategori"
            >
              <div class="px-2.5 py-1 text-[11px] font-semibold text-[#8E938A] uppercase tracking-wider flex items-center justify-between">
                <span>Daftar Kategori</span>
                <span class="text-[10px] text-[#8E938A] font-mono">{{ semuaKategori.length }} kategori</span>
              </div>

              <!-- Opsi Semua Kategori -->
              <button
                type="button"
                :class="[
                  'w-full text-left px-3 py-2.5 min-h-[44px] rounded-xl text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer select-none active:scale-[0.98]',
                  kategoriTerpilih === null
                    ? 'bg-[#151815] text-[#D8EA5E]'
                    : 'text-[#5C6159] hover:bg-[#F3F4F0] hover:text-[#151815]',
                ]"
                role="option"
                :aria-selected="kategoriTerpilih === null"
                @click="pilihKategori(null)"
              >
                <div class="flex items-center gap-2">
                  <span class="w-1.5 h-1.5 rounded-full" :class="kategoriTerpilih === null ? 'bg-[#D8EA5E]' : 'bg-[#8E938A]'"></span>
                  <span>Semua Kategori (Semua Unit)</span>
                </div>
                <svg v-if="kategoriTerpilih === null" class="w-4 h-4 text-[#D8EA5E]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
              </button>

              <div class="h-px bg-[#E2E4DD] my-1" />

              <!-- Daftar Semua Kategori dari Database -->
              <button
                v-for="kat in semuaKategori"
                :key="kat.id"
                type="button"
                :class="[
                  'w-full text-left px-3 py-2.5 min-h-[44px] rounded-xl text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer select-none capitalize active:scale-[0.98]',
                  kategoriTerpilih === kat.id
                    ? 'bg-[#151815] text-[#D8EA5E]'
                    : 'text-[#5C6159] hover:bg-[#F3F4F0] hover:text-[#151815]',
                ]"
                role="option"
                :aria-selected="kategoriTerpilih === kat.id"
                @click="pilihKategori(kat.id)"
              >
                <div class="flex items-center gap-2">
                  <span class="w-1.5 h-1.5 rounded-full" :class="kategoriTerpilih === kat.id ? 'bg-[#D8EA5E]' : 'bg-[#8E938A]'"></span>
                  <span>{{ kat.nama }}</span>
                </div>
                <svg v-if="kategoriTerpilih === kat.id" class="w-4 h-4 text-[#D8EA5E]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
              </button>
            </div>
          </div>
        </div>
      </form>
    </div>

    <!-- Ringkasan Statistik Stok Kiosk Publik (Siap Dipinjam, Sedang Dipakai, Ragam Unit, Total Unit) -->
    <div class="space-y-3">
      <div class="px-1 flex items-center justify-between">
        <h2 class="text-xs font-bold uppercase tracking-wider text-[#8E938A] font-mono">
          Status Ketersediaan Inventaris
        </h2>
        <span class="text-[11px] text-[#5C6159] font-medium">
          Diperbarui secara langsung
        </span>
      </div>

      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
        <!-- 1. Siap Dipinjam -->
        <button
          type="button"
          class="p-4 rounded-2xl border border-[#E2E4DD] bg-white hover:border-[#8E938A] hover:shadow-xs transition-all text-left flex flex-col justify-between min-h-[108px] cursor-pointer group active:scale-[0.99] select-none focus-visible:outline-2 focus-visible:outline-[#151815]"
          @click="router.push('/katalog')"
        >
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-[#5C6159] group-hover:text-[#151815] transition-colors">Siap Dipinjam</span>
            <div class="w-8 h-8 rounded-xl bg-[#D8EA5E]/20 text-[#3E4A08] border border-[#D8EA5E]/40 flex items-center justify-center shrink-0">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
            </div>
          </div>
          <div class="text-2xl md:text-3xl font-extrabold text-[#151815] font-mono tracking-tight">
            <span v-if="memuatStats" class="inline-block w-12 h-7 bg-[#E2E4DD] animate-pulse rounded-lg"></span>
            <span v-else>{{ statsStok.tersedia }} <span class="text-xs font-sans font-medium text-[#5C6159]">unit</span></span>
          </div>
        </button>

        <!-- 2. Sedang Dipakai -->
        <button
          type="button"
          class="p-4 rounded-2xl border border-[#E2E4DD] bg-white hover:border-[#8E938A] hover:shadow-xs transition-all text-left flex flex-col justify-between min-h-[108px] cursor-pointer group active:scale-[0.99] select-none focus-visible:outline-2 focus-visible:outline-[#151815]"
          @click="router.push('/cek')"
        >
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-[#5C6159] group-hover:text-[#151815] transition-colors">Sedang Dipakai</span>
            <div class="w-8 h-8 rounded-xl bg-sky-50 text-sky-700 border border-sky-100 flex items-center justify-center shrink-0">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
          </div>
          <div class="text-2xl md:text-3xl font-extrabold text-[#151815] font-mono tracking-tight">
            <span v-if="memuatStats" class="inline-block w-12 h-7 bg-[#E2E4DD] animate-pulse rounded-lg"></span>
            <span v-else>{{ statsStok.dipinjam }} <span class="text-xs font-sans font-medium text-[#5C6159]">unit</span></span>
          </div>
        </button>

        <!-- 3. Ragam Jenis Alat -->
        <button
          type="button"
          class="p-4 rounded-2xl border border-[#E2E4DD] bg-white hover:border-[#8E938A] hover:shadow-xs transition-all text-left flex flex-col justify-between min-h-[108px] cursor-pointer group active:scale-[0.99] select-none focus-visible:outline-2 focus-visible:outline-[#151815]"
          @click="router.push('/katalog')"
        >
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-[#5C6159] group-hover:text-[#151815] transition-colors">Jenis Perangkat</span>
            <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center shrink-0">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
              </svg>
            </div>
          </div>
          <div class="text-2xl md:text-3xl font-extrabold text-[#151815] font-mono tracking-tight">
            <span v-if="memuatStats" class="inline-block w-12 h-7 bg-[#E2E4DD] animate-pulse rounded-lg"></span>
            <span v-else>{{ statsStok.jenis_barang }} <span class="text-xs font-sans font-medium text-[#5C6159]">model</span></span>
          </div>
        </button>

        <!-- 4. Total Inventaris -->
        <button
          type="button"
          class="p-4 rounded-2xl border border-[#E2E4DD] bg-white hover:border-[#8E938A] hover:shadow-xs transition-all text-left flex flex-col justify-between min-h-[108px] cursor-pointer group active:scale-[0.99] select-none focus-visible:outline-2 focus-visible:outline-[#151815]"
          @click="router.push('/katalog')"
        >
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-[#5C6159] group-hover:text-[#151815] transition-colors">Total Unit IT</span>
            <div class="w-8 h-8 rounded-xl bg-violet-50 text-violet-700 border border-violet-100 flex items-center justify-center shrink-0">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
              </svg>
            </div>
          </div>
          <div class="text-2xl md:text-3xl font-extrabold text-[#151815] font-mono tracking-tight">
            <span v-if="memuatStats" class="inline-block w-12 h-7 bg-[#E2E4DD] animate-pulse rounded-lg"></span>
            <span v-else>{{ statsStok.total }} <span class="text-xs font-sans font-medium text-[#5C6159]">unit</span></span>
          </div>
        </button>
      </div>
    </div>

    <!-- Bagian Pratinjau Unit Inventaris Siap Pakai (Tersaring Berdasarkan Kategori Tanpa Muat Ulang Halaman) -->
    <div class="space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-1">
        <div>
          <div class="flex items-center gap-2">
            <h2 class="text-lg md:text-xl font-bold text-[#151815] tracking-tight">
              Unit Inventaris Siap Pakai
            </h2>
            <span
              v-if="kategoriTerpilih !== null"
              class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#151815] text-[#D8EA5E]"
            >
              <span>{{ namaKategori(kategoriTerpilih) }}</span>
              <button
                type="button"
                class="hover:text-white ml-0.5 cursor-pointer"
                title="Hapus filter kategori"
                aria-label="Hapus filter kategori"
                @click="pilihKategori(null)"
              >
                &times;
              </button>
            </span>
          </div>
          <p class="text-xs text-[#5C6159] mt-0.5">
            Unit perangkat aktif yang dapat langsung diajukan peminjaman hari ini.
          </p>
        </div>

        <RouterLink
          :to="kategoriTerpilih !== null ? { path: '/katalog', query: { kategori: kategoriTerpilih } } : '/katalog'"
          class="inline-flex items-center gap-1 text-xs font-semibold text-[#151815] hover:text-black transition-colors shrink-0 group self-start sm:self-auto"
        >
          <span>Buka di Katalog Lengkap</span>
          <span class="transition-transform group-hover:translate-x-0.5" aria-hidden="true">&rarr;</span>
        </RouterLink>
      </div>

      <!-- Grid Pratinjau Barang -->
      <div v-if="memuatBarangPratinjau" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-5">
        <div
          v-for="i in 3"
          :key="'skel-' + i"
          class="rounded-2xl border border-[#E2E4DD] bg-white p-5 space-y-4 animate-pulse"
        >
          <div class="flex items-center justify-between">
            <div class="w-20 h-5 bg-[#E2E4DD] rounded-lg"></div>
            <div class="w-24 h-5 bg-[#E2E4DD] rounded-full"></div>
          </div>
          <div class="w-full h-44 bg-[#F3F4F0] rounded-xl"></div>
          <div class="space-y-2">
            <div class="w-3/4 h-5 bg-[#E2E4DD] rounded"></div>
            <div class="w-1/2 h-4 bg-[#F3F4F0] rounded"></div>
          </div>
        </div>
      </div>

      <div
        v-else-if="daftarBarangPratinjau.length > 0"
        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-5"
      >
        <KartuBarang
          v-for="item in daftarBarangPratinjau"
          :key="item.id"
          :barang="item"
          :kategori-nama="namaKategori(item.kategori_id)"
          @pilih="onPilihBarang"
        />
      </div>

      <!-- Kondisi Kosong Bila Tidak Ada Unit Pada Kategori Ini -->
      <div
        v-else
        class="text-center py-10 px-4 bg-white rounded-2xl border border-[#E2E4DD] shadow-2xs space-y-3"
      >
        <div class="w-12 h-12 rounded-2xl bg-[#F3F4F0] border border-[#E2E4DD] text-[#8E938A] mx-auto flex items-center justify-center">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
          </svg>
        </div>
        <div class="space-y-1">
          <p class="text-sm font-semibold text-[#151815]">
            Belum ada unit inventaris pada kategori ini
          </p>
          <p class="text-xs text-[#5C6159]">
            Silakan pilih kategori lainnya atau tampilkan seluruh unit di katalog.
          </p>
        </div>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 px-4 py-2 min-h-[44px] rounded-xl bg-[#151815] text-[#D8EA5E] text-xs font-semibold hover:bg-black transition-colors cursor-pointer"
          @click="pilihKategori(null)"
        >
          <span>Tampilkan Semua Kategori</span>
        </button>
      </div>
    </div>

    <!-- Bagian 3 Menu Layanan Mandiri -->
    <div class="space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 px-1">
        <h2 class="text-lg md:text-xl font-bold text-[#151815] tracking-tight">
          Menu Layanan Mandiri
        </h2>
        <span class="text-xs font-mono text-[#5C6159]">
          Sentuh kartu di layar atau tekan angka [1, 2, 3]
        </span>
      </div>

      <!-- Tiga Modul Kartu Utama -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-5 md:gap-6">
        <div
          v-for="modul in modulKiosk"
          :key="modul.rute"
          role="button"
          tabindex="0"
          :class="[
            'group relative flex flex-col justify-between p-6 md:p-7 rounded-2xl border border-[#E2E4DD] bg-white text-left cursor-pointer transition-all duration-200',
            'min-h-[250px] shadow-2xs hover:shadow-md hover:border-[#8E938A] hover:-translate-y-0.5 active:translate-y-0 select-none',
            'focus-visible:outline-2 focus-visible:outline-[#151815] focus-visible:outline-offset-2',
          ]"
          @click="navigasi(modul.rute)"
          @keydown.enter="navigasi(modul.rute)"
          @keydown.space.prevent="navigasi(modul.rute)"
        >
          <div class="space-y-4">
            <!-- Header Kartu: Ikon & Badge KEY -->
            <div class="flex items-center justify-between">
              <div
                class="w-12 h-12 rounded-2xl border flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                :class="modul.warnaIkon"
              >
                <!-- Ikon Katalog: 4 Kotak Grid -->
                <svg
                  v-if="modul.tipeIkon === 'katalog'"
                  class="w-6 h-6"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>

                <!-- Ikon Pinjam: Lingkaran Plus -->
                <svg
                  v-else-if="modul.tipeIkon === 'pinjam'"
                  class="w-6 h-6"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>

                <!-- Ikon Cek: Clipboard Checklist -->
                <svg
                  v-else
                  class="w-6 h-6"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                  aria-hidden="true"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
              </div>

              <span class="px-2.5 py-1 rounded-lg border border-[#E2E4DD] bg-[#F3F4F0] font-mono text-[11px] font-bold text-[#5C6159] tracking-wider">
                {{ modul.key }}
              </span>
            </div>

            <!-- Konten Kartu -->
            <div>
              <h3 class="text-lg md:text-xl font-bold text-[#151815] tracking-tight group-hover:text-black">
                {{ modul.judul }}
              </h3>
              <p class="mt-2 text-xs md:text-sm text-[#5C6159] leading-relaxed">
                {{ modul.deskripsi }}
              </p>
            </div>
          </div>

          <!-- Footer Kartu -->
          <div class="mt-6 pt-4 border-t border-[#E2E4DD] flex items-center justify-between text-xs font-semibold text-[#5C6159] group-hover:text-[#151815] transition-colors">
            <span>{{ modul.aksi }}</span>
            <span class="text-sm transition-transform group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Catatan Informasi Operasional Kiosk -->
    <div class="rounded-2xl border border-[#E2E4DD] bg-white p-4 shadow-2xs flex items-start sm:items-center gap-3">
      <span class="px-2 py-0.5 rounded-md border border-[#E2E4DD] bg-[#F3F4F0] font-mono text-[11px] font-bold text-[#151815] shrink-0">
        INFO
      </span>
      <p class="text-xs text-[#5C6159] leading-relaxed">
        Kiosk mandiri beroperasi untuk tim internal dan magang. Pastikan mencatat kode peminjaman
        <span class="font-mono font-semibold text-[#151815]">(PJM-XXXXXX)</span> setelah menyelesaikan permohonan agar dapat memeriksa status atau mengembalikan barang.
      </p>
    </div>
  </div>
</template>
