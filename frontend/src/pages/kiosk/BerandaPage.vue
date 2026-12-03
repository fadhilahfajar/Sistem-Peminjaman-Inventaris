<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { kioskApi } from '@/api'
import KartuBarang from '@/components/KartuBarang.vue'
import { useKioskStore } from '@/stores/kiosk'
import fotoLatarHero from '@/assets/images/baground.jpeg'

const router = useRouter()
const kioskStore = useKioskStore()

const kataKunciCari = ref('')
const semuaKategori = ref([])
const kategoriTerpilih = ref(null)
const dropdownKategoriTerbuka = ref(false)
const refDropdownKategori = ref(null)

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
    judul: 'Pinjam Barang',
    deskripsi: 'Ajukan peminjaman laptop, monitor, proyektor, atau kabel adaptor untuk kegiatan hari ini atau pemesanan terjadwal.',
    rute: '/pinjam',
    aksi: 'Mulai Peminjaman',
  },
  {
    judul: 'Cek atau Kembalikan',
    deskripsi: 'Periksa batas waktu kembali, cetak ulang struk, ajukan klaim pengembalian fisik, atau ajukan perpanjangan durasi.',
    rute: '/cek',
    aksi: 'Periksa Transaksi',
  },
  {
    judul: 'Katalog Ketersediaan',
    deskripsi: 'Lihat daftar lengkap inventaris IT, periksa spesifikasi perangkat, dan pantau jumlah unit siap pakai.',
    rute: '/katalog',
    aksi: 'Lihat Katalog',
  },
]

const modulUtama = modulKiosk[0]
const modulPendukung = modulKiosk.slice(1)

const langkahPanduan = [
  {
    nomor: '01',
    judul: 'Pilih Perangkat dan Jadwal',
    deskripsi: 'Cari perangkat yang dibutuhkan lewat kolom pencarian atau Katalog, lalu pilih jumlah unit, tanggal pinjam, dan batas kembali.',
  },
  {
    nomor: '02',
    judul: 'Lengkapi Data Peminjam',
    deskripsi: 'Isi nama lengkap, divisi, status karyawan atau magang, nomor telepon aktif, serta keperluan peminjaman pada formulir.',
  },
  {
    nomor: '03',
    judul: 'Catat Kode Peminjaman',
    deskripsi: 'Setelah permohonan berhasil, simpan kode transaksi (PJM-XXXXXX) atau cetak struk untuk ditunjukkan saat pengambilan perangkat di Meja IT.',
  },
  {
    nomor: '04',
    judul: 'Kembalikan dan Verifikasi',
    deskripsi: 'Saat selesai digunakan, buka menu Cek Status dengan kode PJM-XXXXXX untuk mengajukan klaim pengembalian, lalu serahkan perangkat fisik ke petugas IT.',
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
  if (e.key === 'Escape' && dropdownKategoriTerbuka.value) {
    tutupDropdownKategori()
  }
}

onMounted(() => {
  muatKategori()
  muatStats()
  muatBarangPratinjau()
  window.addEventListener('keydown', tanganiKeydown)
  document.addEventListener('click', tanganiKlikDiLuar)
})

onUnmounted(() => {
  window.removeEventListener('keydown', tanganiKeydown)
  document.removeEventListener('click', tanganiKlikDiLuar)
})
</script>

<template>
  <div class="py-2 md:py-6 space-y-10 max-w-6xl mx-auto">
    <!-- Hero Banner dengan Latar Belakang Foto Jernih & Pencarian Cepat -->
    <div class="relative rounded-3xl px-6 py-10 md:px-10 md:py-12 min-h-[360px] md:min-h-[420px] border border-[#0B0C0E]/12 shadow-[0_1px_2px_rgba(11,12,14,0.12),0_16px_40px_-18px_rgba(11,12,14,0.34)] bg-[#0B0C0E] flex flex-col justify-between gap-8">
      <!-- Wrapper Latar Foto & Scrim Terarah (overflow-hidden di sini agar dropdown Kategori tidak terpotong) -->
      <div class="absolute inset-0 overflow-hidden rounded-3xl pointer-events-none" aria-hidden="true">
        <img
          :src="fotoLatarHero"
          alt=""
          aria-hidden="true"
          fetchpriority="high"
          class="w-full h-full object-cover object-center select-none brightness-[1.02] contrast-[1.04]"
        />
        <!-- Scrim Obsidian Terarah di Sisi Kiri Agar Sisi Kanan Foto Tetap Jernih & Tajam -->
        <div
          class="absolute inset-0 bg-gradient-to-r from-[#0B0C0E]/90 via-[#0B0C0E]/60 md:via-[#0B0C0E]/46 via-50% to-[#0B0C0E]/16 md:to-transparent"
        />
        <!-- Penguat Halus Bagian Bawah untuk Kontras Area Pencarian & Filter -->
        <div
          class="absolute inset-0 bg-gradient-to-t from-[#0B0C0E]/68 via-transparent via-40% to-[#0B0C0E]/16"
        />
      </div>

      <!-- Lapisan Konten Hero -->
      <div class="relative z-10 flex flex-col justify-between flex-1 gap-8">
        <div class="space-y-3 max-w-xl">
          <h1 class="text-3xl md:text-[42px] font-semibold text-white tracking-[-0.03em] leading-[1.12] [text-shadow:0_2px_16px_rgba(11,12,14,0.5)]">
            Layanan Mandiri Inventaris IT
          </h1>
          <p class="text-sm md:text-base text-white/85 leading-relaxed [text-shadow:0_1px_12px_rgba(11,12,14,0.6)]">
            Pinjam dan kembalikan perangkat kerja operasional tanpa antrean
          </p>
        </div>

        <!-- Kotak Pencarian Unit Cepat -->
        <form class="space-y-3" @submit.prevent="lakukanPencarian">
          <div class="relative flex items-center">
            <div class="absolute left-4 text-[#636973] pointer-events-none">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </div>

            <input
              v-model="kataKunciCari"
              type="text"
              placeholder="Cari perangkat, misalnya laptop atau proyektor"
              class="w-full min-h-[54px] pl-11 pr-28 md:pr-32 bg-white/96 focus:bg-white border border-white/80 rounded-full text-sm md:text-base text-[#0B0C0E] placeholder:text-[#636973] focus:outline-none focus:border-[#1F4FE0] focus:ring-2 focus:ring-[#1F4FE0]/30 transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] font-sans shadow-[0_4px_20px_rgba(11,12,14,0.16)]"
            />

            <!-- Tombol Reset Cepat Kata Kunci -->
            <button
              v-if="kataKunciCari"
              type="button"
              class="absolute right-24 md:right-28 pr-1 flex items-center text-[#636973] hover:text-[#0B0C0E] cursor-pointer min-h-[44px]"
              aria-label="Hapus kata kunci pencarian"
              @click="kataKunciCari = ''"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>

            <button
              type="submit"
              class="absolute right-1.5 px-5 py-2 min-h-[42px] rounded-full bg-[#1F4FE0] text-white text-xs md:text-sm font-medium hover:bg-[#1840BD] active:scale-[0.98] transition-[background-color,transform] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer flex items-center"
            >
              <span>Cari</span>
            </button>
          </div>

          <!-- Bilah Pemilih Kategori: Dropdown Popover Minimalis Identik dengan Halaman Katalog -->
          <div v-if="semuaKategori.length > 0" class="flex flex-wrap items-center gap-2 pt-1 text-xs">
            <div ref="refDropdownKategori" class="relative">
              <div
                class="inline-flex items-center rounded-full transition-[background-color,border-color,color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]"
                :class="
                  kategoriTerpilih !== null
                    ? 'bg-[#1F4FE0] text-white border border-[#1F4FE0]'
                    : 'bg-[#0B0C0E]/75 hover:bg-[#0B0C0E]/90 backdrop-blur-sm text-white border border-white/22'
                "
              >
                <button
                  type="button"
                  class="inline-flex items-center gap-2 pl-4 py-2 transition-colors duration-150 cursor-pointer select-none rounded-l-full min-h-[44px]"
                  :class="[
                    kategoriTerpilih !== null ? 'pr-2 hover:bg-black/10' : 'pr-4 rounded-r-full',
                  ]"
                  aria-haspopup="listbox"
                  :aria-expanded="dropdownKategoriTerbuka"
                  @click.stop="toggleDropdownKategori"
                >
                  <svg
                    class="w-4 h-4 shrink-0"
                    :class="kategoriTerpilih !== null ? 'text-white' : 'text-white/80'"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                  >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h7" />
                  </svg>
                  <span class="font-medium">
                    {{ kategoriTerpilih !== null ? `Kategori: ${namaKategori(kategoriTerpilih)}` : 'Kategori' }}
                  </span>
                  <svg
                    v-if="kategoriTerpilih === null"
                    class="w-4 h-4 text-white/80 shrink-0 transition-transform duration-150"
                    :class="{ 'rotate-180': dropdownKategoriTerbuka }"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                  >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 9l-7 7-7-7" />
                  </svg>
                </button>

                <!-- Titik Silang (x) di dalam Kategori: jika dipilih, klik tanda silang ini untuk reset -->
                <button
                  v-if="kategoriTerpilih !== null"
                  type="button"
                  class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] p-2 hover:bg-black/15 text-white transition-colors duration-150 cursor-pointer rounded-r-full border-l border-white/25"
                  title="Hapus filter kategori"
                  aria-label="Hapus filter kategori"
                  @click.stop="pilihKategori(null)"
                >
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12" />
                  </svg>
                </button>
              </div>

              <!-- Dropdown Popover Mengambang -->
              <div
                v-if="dropdownKategoriTerbuka"
                class="absolute left-0 top-full mt-2 w-72 sm:w-80 max-h-72 overflow-y-auto rounded-2xl bg-white border border-[#E5E7EB] shadow-[0_1px_2px_rgba(11,12,14,0.08),0_12px_28px_-10px_rgba(11,12,14,0.2)] p-2 z-30 space-y-1"
                role="listbox"
                aria-label="Pilihan Kategori"
              >
                <div class="px-3 py-1 text-xs font-medium text-[#636973] flex items-center justify-between">
                  <span>Daftar kategori</span>
                  <span class="text-xs text-[#636973] font-mono tabular-nums">{{ semuaKategori.length }}</span>
                </div>

                <!-- Opsi Semua Kategori -->
                <button
                  type="button"
                  :class="[
                    'w-full text-left px-3 py-2 min-h-[44px] rounded-xl text-xs font-medium flex items-center justify-between transition-colors duration-150 cursor-pointer select-none',
                    kategoriTerpilih === null
                      ? 'bg-[#0B0C0E] text-white'
                      : 'text-[#565B64] hover:bg-[#F3F4F6] hover:text-[#0B0C0E]',
                  ]"
                  role="option"
                  :aria-selected="kategoriTerpilih === null"
                  @click="pilihKategori(null)"
                >
                  <div class="flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full" :class="kategoriTerpilih === null ? 'bg-[#8DAEFF]' : 'bg-[#636973]'" aria-hidden="true"></span>
                    <span>Semua Kategori</span>
                  </div>
                  <svg v-if="kategoriTerpilih === null" class="w-4 h-4 text-[#8DAEFF]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7" />
                  </svg>
                </button>

                <div class="h-px bg-[#E5E7EB] my-1" />

                <!-- Daftar Semua Kategori dari Database -->
                <button
                  v-for="kat in semuaKategori"
                  :key="kat.id"
                  type="button"
                  :class="[
                    'w-full text-left px-3 py-2 min-h-[44px] rounded-xl text-xs font-medium flex items-center justify-between transition-colors duration-150 cursor-pointer select-none capitalize',
                    kategoriTerpilih === kat.id
                      ? 'bg-[#0B0C0E] text-white'
                      : 'text-[#565B64] hover:bg-[#F3F4F6] hover:text-[#0B0C0E]',
                  ]"
                  role="option"
                  :aria-selected="kategoriTerpilih === kat.id"
                  @click="pilihKategori(kat.id)"
                >
                  <div class="flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full" :class="kategoriTerpilih === kat.id ? 'bg-[#8DAEFF]' : 'bg-[#636973]'" aria-hidden="true"></span>
                    <span>{{ kat.nama }}</span>
                  </div>
                  <svg v-if="kategoriTerpilih === kat.id" class="w-4 h-4 text-[#8DAEFF]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7" />
                  </svg>
                </button>
              </div>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Ringkasan Statistik Kiosk (Angka-Utama, Tenang Tanpa Ikon Dekoratif) -->
    <div class="space-y-3">
      <div class="px-1">
        <h2 class="text-xs font-semibold text-[#565B64]">
          Ketersediaan inventaris
        </h2>
      </div>

      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Siap Dipinjam -->
        <button
          type="button"
          class="p-5 rounded-2xl border border-[#E5E7EB] bg-white hover:border-[#D1D5DB] hover:bg-[#FAFAFB] transition-[border-color,background-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] text-left flex flex-col justify-between gap-4 min-h-[104px] cursor-pointer group select-none shadow-[0_1px_2px_rgba(11,12,14,0.04)] focus-visible:outline-2 focus-visible:outline-[#1F4FE0]"
          @click="router.push('/katalog')"
        >
          <span class="text-xs font-medium text-[#565B64] group-hover:text-[#0B0C0E] transition-colors duration-150">Siap Dipinjam</span>
          <div class="text-3xl font-semibold tracking-[-0.02em] text-[#0B0C0E] font-mono tabular-nums leading-none">
            <span v-if="memuatStats" class="inline-block w-12 h-7 bg-[#F3F4F6] rounded-lg"></span>
            <span v-else>{{ statsStok.tersedia }} <span class="text-xs font-sans font-normal text-[#636973]">unit</span></span>
          </div>
        </button>

        <!-- 2. Sedang Dipakai -->
        <button
          type="button"
          class="p-5 rounded-2xl border border-[#E5E7EB] bg-white hover:border-[#D1D5DB] hover:bg-[#FAFAFB] transition-[border-color,background-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] text-left flex flex-col justify-between gap-4 min-h-[104px] cursor-pointer group select-none shadow-[0_1px_2px_rgba(11,12,14,0.04)] focus-visible:outline-2 focus-visible:outline-[#1F4FE0]"
          @click="router.push('/cek')"
        >
          <span class="text-xs font-medium text-[#565B64] group-hover:text-[#0B0C0E] transition-colors duration-150">Sedang Dipakai</span>
          <div class="text-3xl font-semibold tracking-[-0.02em] text-[#0B0C0E] font-mono tabular-nums leading-none">
            <span v-if="memuatStats" class="inline-block w-12 h-7 bg-[#F3F4F6] rounded-lg"></span>
            <span v-else>{{ statsStok.dipinjam }} <span class="text-xs font-sans font-normal text-[#636973]">unit</span></span>
          </div>
        </button>

        <!-- 3. Jenis Perangkat -->
        <button
          type="button"
          class="p-5 rounded-2xl border border-[#E5E7EB] bg-white hover:border-[#D1D5DB] hover:bg-[#FAFAFB] transition-[border-color,background-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] text-left flex flex-col justify-between gap-4 min-h-[104px] cursor-pointer group select-none shadow-[0_1px_2px_rgba(11,12,14,0.04)] focus-visible:outline-2 focus-visible:outline-[#1F4FE0]"
          @click="router.push('/katalog')"
        >
          <span class="text-xs font-medium text-[#565B64] group-hover:text-[#0B0C0E] transition-colors duration-150">Jenis Perangkat</span>
          <div class="text-3xl font-semibold tracking-[-0.02em] text-[#0B0C0E] font-mono tabular-nums leading-none">
            <span v-if="memuatStats" class="inline-block w-12 h-7 bg-[#F3F4F6] rounded-lg"></span>
            <span v-else>{{ statsStok.jenis_barang }} <span class="text-xs font-sans font-normal text-[#636973]">model</span></span>
          </div>
        </button>

        <!-- 4. Total Unit IT -->
        <button
          type="button"
          class="p-5 rounded-2xl border border-[#E5E7EB] bg-white hover:border-[#D1D5DB] hover:bg-[#FAFAFB] transition-[border-color,background-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] text-left flex flex-col justify-between gap-4 min-h-[104px] cursor-pointer group select-none shadow-[0_1px_2px_rgba(11,12,14,0.04)] focus-visible:outline-2 focus-visible:outline-[#1F4FE0]"
          @click="router.push('/katalog')"
        >
          <span class="text-xs font-medium text-[#565B64] group-hover:text-[#0B0C0E] transition-colors duration-150">Total Unit IT</span>
          <div class="text-3xl font-semibold tracking-[-0.02em] text-[#0B0C0E] font-mono tabular-nums leading-none">
            <span v-if="memuatStats" class="inline-block w-12 h-7 bg-[#F3F4F6] rounded-lg"></span>
            <span v-else>{{ statsStok.total }} <span class="text-xs font-sans font-normal text-[#636973]">unit</span></span>
          </div>
        </button>
      </div>
    </div>

    <!-- Bagian Pratinjau Unit Inventaris Siap Pakai (Tersaring Berdasarkan Kategori Tanpa Muat Ulang Halaman) -->
    <div class="space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-1">
        <div>
          <div class="flex items-center gap-2">
            <h2 class="text-lg md:text-xl font-semibold tracking-[-0.02em] text-[#0B0C0E]">
              Unit Inventaris Siap Pakai
            </h2>
            <span
              v-if="kategoriTerpilih !== null"
              class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#E9EEFD] text-[#1840BD] border border-[#C7D6FA]"
            >
              <span>{{ namaKategori(kategoriTerpilih) }}</span>
              <button
                type="button"
                class="hover:text-[#0B0C0E] cursor-pointer"
                title="Hapus filter kategori"
                aria-label="Hapus filter kategori"
                @click="pilihKategori(null)"
              >
                &times;
              </button>
            </span>
          </div>
          <p class="text-xs text-[#565B64] mt-1">
            Perangkat aktif yang dapat diajukan peminjaman hari ini
          </p>
        </div>

        <RouterLink
          :to="kategoriTerpilih !== null ? { path: '/katalog', query: { kategori: kategoriTerpilih } } : '/katalog'"
          class="inline-flex items-center text-xs font-semibold text-[#1F4FE0] hover:text-[#1840BD] hover:underline transition-colors duration-150 shrink-0 self-start sm:self-auto"
        >
          <span>Buka di katalog lengkap</span>
        </RouterLink>
      </div>

      <!-- Grid Pratinjau Barang -->
      <div v-if="memuatBarangPratinjau" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <div
          v-for="i in 3"
          :key="'skel-' + i"
          class="rounded-2xl border border-[#E5E7EB] bg-white p-5 space-y-4"
        >
          <div class="flex items-center justify-between">
            <div class="w-20 h-5 bg-[#F3F4F6] rounded-md"></div>
            <div class="w-24 h-5 bg-[#F3F4F6] rounded-md"></div>
          </div>
          <div class="w-full h-44 bg-[#F3F4F6] rounded-xl"></div>
          <div class="space-y-2">
            <div class="w-3/4 h-5 bg-[#F3F4F6] rounded-md"></div>
            <div class="w-1/2 h-4 bg-[#F8F8F9] rounded-md"></div>
          </div>
        </div>
      </div>

      <div
        v-else-if="daftarBarangPratinjau.length > 0"
        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5"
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
        class="text-center py-10 px-6 bg-white rounded-2xl border border-[#E5E7EB] shadow-[0_1px_2px_rgba(11,12,14,0.04)] space-y-4"
      >
        <div class="w-10 h-10 rounded-xl bg-[#F3F4F6] border border-[#E5E7EB] text-[#636973] mx-auto flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
          </svg>
        </div>
        <div class="space-y-1">
          <p class="text-sm font-semibold text-[#0B0C0E]">
            Belum ada unit inventaris pada kategori ini
          </p>
          <p class="text-xs text-[#565B64]">
            Pilih kategori lainnya atau tampilkan seluruh unit di katalog
          </p>
        </div>
        <button
          type="button"
          class="inline-flex items-center gap-2 px-5 py-2 min-h-[44px] rounded-full bg-[#0B0C0E] text-white text-xs font-medium hover:bg-[#1E2128] transition-colors duration-150 cursor-pointer"
          @click="pilihKategori(null)"
        >
          <span>Tampilkan Semua Kategori</span>
        </button>
      </div>
    </div>

    <!-- Bagian Menu Layanan Mandiri -->
    <section class="space-y-4" aria-labelledby="judul-layanan-mandiri">
      <div class="px-1">
        <h2 id="judul-layanan-mandiri" class="text-lg md:text-xl font-semibold tracking-[-0.02em] text-[#0B0C0E]">
          Layanan Mandiri
        </h2>
      </div>

      <!-- Tata Letak Berhierarki: 1 Aksi Utama + 2 Aksi Pendukung -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Aksi Utama: Pinjam Perangkat Baru -->
        <button
          type="button"
          class="lg:col-span-5 group flex flex-col justify-between p-6 md:p-7 rounded-3xl border border-[#23262D] bg-[#0B0C0E] text-left cursor-pointer transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#14161A] min-h-[224px] select-none focus-visible:outline-2 focus-visible:outline-[#1F4FE0] focus-visible:outline-offset-2"
          @click="navigasi(modulUtama.rute)"
        >
          <div class="space-y-4">
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#8DAEFF]">
              <span class="w-1.5 h-1.5 rounded-full bg-[#FF6B1A]" aria-hidden="true"></span>
              Aksi utama
            </span>

            <div>
              <h3 class="text-xl md:text-2xl font-semibold tracking-[-0.02em] text-white">
                {{ modulUtama.judul }}
              </h3>
              <p class="mt-2 text-xs md:text-sm text-[#9CA3AF] leading-relaxed">
                {{ modulUtama.deskripsi }}
              </p>
            </div>
          </div>

          <div class="mt-6 pt-4 border-t border-[#23262D]">
            <span class="inline-flex items-center justify-center px-5 py-2 min-h-[44px] rounded-full bg-[#1F4FE0] text-white text-xs md:text-sm font-medium group-hover:bg-[#1840BD] transition-colors duration-150">
              {{ modulUtama.aksi }}
            </span>
          </div>
        </button>

        <!-- Dua Aksi Pendukung: Cek Status & Katalog -->
        <div class="lg:col-span-7 flex flex-col gap-5">
          <button
            v-for="modul in modulPendukung"
            :key="modul.rute"
            type="button"
            class="group flex-1 flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-6 rounded-2xl border border-[#E5E7EB] bg-white text-left cursor-pointer transition-[border-color,background-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] hover:border-[#D1D5DB] hover:bg-[#FAFAFB] select-none shadow-[0_1px_2px_rgba(11,12,14,0.04)] focus-visible:outline-2 focus-visible:outline-[#1F4FE0] focus-visible:outline-offset-2"
            @click="navigasi(modul.rute)"
          >
            <div class="space-y-1.5 max-w-md">
              <h3 class="text-base md:text-lg font-semibold tracking-[-0.015em] text-[#0B0C0E]">
                {{ modul.judul }}
              </h3>
              <p class="text-xs md:text-sm text-[#565B64] leading-relaxed">
                {{ modul.deskripsi }}
              </p>
            </div>

            <span class="inline-flex items-center justify-center px-5 py-2 min-h-[44px] rounded-full bg-[#F3F4F6] border border-[#E5E7EB] text-xs font-medium text-[#0B0C0E] group-hover:bg-[#E5E7EB] transition-colors duration-150 shrink-0 self-start sm:self-center">
              {{ modul.aksi }}
            </span>
          </button>
        </div>
      </div>
    </section>

    <!-- Bagian Panduan Cara Peminjaman -->
    <section
      class="rounded-3xl border border-[#E5E7EB] bg-white p-6 md:p-8 space-y-6 shadow-[0_1px_2px_rgba(11,12,14,0.04)]"
      aria-labelledby="judul-panduan-peminjaman"
    >
      <div class="space-y-1 max-w-2xl">
        <h2 id="judul-panduan-peminjaman" class="text-lg md:text-xl font-semibold tracking-[-0.02em] text-[#0B0C0E]">
          Panduan Cara Peminjaman
        </h2>
        <p class="text-xs md:text-sm text-[#565B64] leading-relaxed">
          Tahapan meminjam hingga mengembalikan perangkat inventaris IT
        </p>
      </div>

      <ol class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-6">
        <li
          v-for="langkah in langkahPanduan"
          :key="langkah.nomor"
          class="border-t border-[#E5E7EB] pt-4 space-y-1.5"
        >
          <div class="font-mono text-xs font-semibold text-[#1F4FE0] tabular-nums">
            Langkah {{ langkah.nomor }}
          </div>
          <h3 class="text-sm md:text-base font-semibold text-[#0B0C0E]">
            {{ langkah.judul }}
          </h3>
          <p class="text-xs md:text-sm text-[#565B64] leading-relaxed">
            {{ langkah.deskripsi }}
          </p>
        </li>
      </ol>

      <div class="pt-4 border-t border-[#E5E7EB] text-xs text-[#565B64] leading-relaxed">
        Layanan ini beroperasi untuk karyawan internal dan peserta magang tanpa perlu membuat akun. Simpan kode peminjaman
        <span class="font-mono font-semibold text-[#0B0C0E] bg-[#F3F4F6] px-1.5 py-0.5 rounded-md border border-[#E5E7EB]">PJM-XXXXXX</span>
        setelah pengajuan selesai untuk memantau status, mengajukan perpanjangan, atau memproses pengembalian barang.
      </div>
    </section>
  </div>
</template>
