<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { adminApi } from '@/api'
import BadgeStatus from '@/components/BadgeStatus.vue'
import FilterBar from '@/components/FilterBar.vue'
import FormField from '@/components/FormField.vue'
import PesanGalat from '@/components/PesanGalat.vue'
import TabelData from '@/components/TabelData.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import { useGalat } from '@/composables/useGalat'
import { formatTanggalIndo, formatWaktuIndo } from '@/utils/tanggal'

const router = useRouter()

const JENIS_LAPORAN = [
  { nilai: 'rekap', label: 'Rekap peminjaman' },
  { nilai: 'belum-kembali', label: 'Belum dikembalikan' },
  { nilai: 'stok', label: 'Stok barang' },
  { nilai: 'pengembalian', label: 'Riwayat pengembalian' },
]

const FILTER_PER_JENIS = {
  rekap: ['barang', 'kategori', 'divisi', 'tipe_peminjam', 'status', 'dari', 'sampai', 'q', 'ada_catatan', 'ada_kerusakan', 'belum_kembali'],
  'belum-kembali': ['barang', 'kategori', 'divisi', 'tipe_peminjam'],
  stok: ['kategori'],
  pengembalian: ['barang', 'dari', 'sampai', 'status'],
}

const STATUS_PEMINJAMAN = ['dipesan', 'dipinjam', 'terlambat', 'menunggu_verifikasi', 'selesai', 'dibatalkan']
const STATUS_KLAIM = ['menunggu', 'diverifikasi']

const kolomPeminjaman = [
  { kunci: 'kode_pinjam', label: 'Kode' },
  { kunci: 'nama_peminjam', label: 'Peminjam' },
  { kunci: 'keperluan', label: 'Keperluan / Keterangan', kelas: 'max-w-[16rem]' },
  { kunci: 'divisi', label: 'Divisi' },
  { kunci: 'barang', label: 'Barang' },
  { kunci: 'tanggal_pinjam', label: 'Tgl Pinjam' },
  { kunci: 'batas_kembali', label: 'Batas Kembali' },
  { kunci: 'status', label: 'Status' },
]

const kolomStok = [
  { kunci: 'nama', label: 'Nama Barang' },
  { kunci: 'kategori', label: 'Kategori' },
  { kunci: 'total', label: 'Total' },
  { kunci: 'tersedia', label: 'Tersedia' },
  { kunci: 'dipinjam', label: 'Dipinjam' },
  { kunci: 'rusak', label: 'Rusak' },
  { kunci: 'kondisi', label: 'Kondisi' },
]

const kolomPengembalian = [
  { kunci: 'kode_klaim', label: 'Kode Klaim' },
  { kunci: 'peminjaman', label: 'Peminjam / Kode Pinjam' },
  { kunci: 'barang', label: 'Barang Dikembalikan' },
  { kunci: 'catatan_peminjam', label: 'Keterangan Peminjam', kelas: 'max-w-[16rem]' },
  { kunci: 'catatan_admin', label: 'Catatan Admin', kelas: 'max-w-[16rem]' },
  { kunci: 'diklaim_pada', label: 'Waktu Klaim' },
  { kunci: 'status', label: 'Status' },
]

const { pesanGalat, tanganiGalat, bersihkan } = useGalat()
const jenis = ref('rekap')
const filter = ref(filterAwal())
const kategoriDaftar = ref([])
const divisiDaftar = ref([])
const barangDaftar = ref([])
const sedangMuat = ref(false)
const sedangUnduh = ref(false)

const pratinjauBaris = ref([])
const pratinjauMeta = ref(null)
const sedangMuatPratinjau = ref(false)

const statusDaftar = computed(() => jenis.value === 'pengembalian' ? STATUS_KLAIM : STATUS_PEMINJAMAN)

const kolomAktif = computed(() => {
  if (jenis.value === 'stok') return kolomStok
  if (jenis.value === 'pengembalian') return kolomPengembalian
  return kolomPeminjaman
})

function filterAwal() {
  return {
    barang: '',
    kategori: '',
    divisi: '',
    tipe_peminjam: '',
    status: '',
    dari: '',
    sampai: '',
    q: '',
    ada_catatan: false,
    ada_kerusakan: false,
    belum_kembali: false,
  }
}

function tampilkanFilter(kunci) {
  return FILTER_PER_JENIS[jenis.value].includes(kunci)
}

async function muatPilihanFilter() {
  sedangMuat.value = true
  bersihkan()
  try {
    const [kategori, divisi, barang] = await Promise.all([
      adminApi.getCategories(),
      adminApi.getDivisions(),
      adminApi.getItems({ page_size: 100 }),
    ])
    kategoriDaftar.value = kategori.data?.data || []
    divisiDaftar.value = (divisi.data?.data || []).filter((item) => item.aktif)
    barangDaftar.value = barang.data?.data || []
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangMuat.value = false
  }
}

function parameterLaporan() {
  const params = {}
  for (const kunci of FILTER_PER_JENIS[jenis.value]) {
    const nilai = filter.value[kunci]
    if (['ada_catatan', 'ada_kerusakan', 'belum_kembali'].includes(kunci)) {
      if (Boolean(nilai) && nilai !== '0' && nilai !== 0) {
        params[kunci] = 1
      }
    } else if (nilai !== '' && nilai !== null && nilai !== undefined) {
      params[kunci] = nilai
    }
  }
  return params
}

async function muatPratinjau(halaman = 1) {
  if (tampilkanFilter('dari') && filter.value.dari && filter.value.sampai && filter.value.dari > filter.value.sampai) {
    pesanGalat.value = 'Tanggal awal tidak boleh melebihi tanggal akhir.'
    return
  }

  sedangMuatPratinjau.value = true
  bersihkan()
  try {
    const params = { ...parameterLaporan(), page: halaman, page_size: 15 }
    let res
    if (jenis.value === 'rekap') {
      res = await adminApi.getLoans(params)
    } else if (jenis.value === 'belum-kembali') {
      res = await adminApi.getLoans({ ...params, belum_kembali: 1 })
    } else if (jenis.value === 'stok') {
      res = await adminApi.getItems(params)
    } else if (jenis.value === 'pengembalian') {
      const klaimParams = { page: halaman, page_size: 15 }
      if (params.status) klaimParams.status = params.status
      res = await adminApi.getReturnClaims(klaimParams)
    }
    pratinjauBaris.value = res?.data?.data || []
    pratinjauMeta.value = res?.data?.meta || null
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangMuatPratinjau.value = false
  }
}

function onGantiJenis() {
  filter.value = filterAwal()
  bersihkan()
  muatPratinjau(1)
}

function namaBerkas(response) {
  const disposition = response.headers?.['content-disposition'] || ''
  const nama = disposition.match(/filename="?([^";]+)"?/i)?.[1]
  return nama?.replace(/[^a-zA-Z0-9._-]/g, '') || `laporan-${jenis.value}.pdf`
}

async function tanganiGalatUnduh(err) {
  const data = err.response?.data
  if (typeof Blob !== 'undefined' && data instanceof Blob) {
    try {
      const payload = JSON.parse(await data.text())
      tanganiGalat({ ...err, response: { ...err.response, data: payload } })
    } catch {
      pesanGalat.value = err.pesanUmum || 'Laporan gagal diunduh. Silakan coba lagi.'
    }
    return
  }
  tanganiGalat(err)
}

async function unduhLaporan() {
  bersihkan()
  if (tampilkanFilter('dari') && filter.value.dari && filter.value.sampai && filter.value.dari > filter.value.sampai) {
    pesanGalat.value = 'Tanggal awal tidak boleh melebihi tanggal akhir.'
    return
  }

  sedangUnduh.value = true
  try {
    const response = await adminApi.getReportPdf(jenis.value, parameterLaporan())
    if (!(response.data instanceof Blob)) {
      pesanGalat.value = 'Server tidak mengembalikan berkas PDF yang valid.'
      return
    }

    const url = URL.createObjectURL(response.data)
    const tautan = document.createElement('a')
    tautan.href = url
    tautan.download = namaBerkas(response)
    tautan.hidden = true
    document.body.append(tautan)
    tautan.click()
    tautan.remove()
    window.setTimeout(() => URL.revokeObjectURL(url), 1000)
  } catch (err) {
    await tanganiGalatUnduh(err)
  } finally {
    sedangUnduh.value = false
  }
}

function aturUlang() {
  jenis.value = 'rekap'
  filter.value = filterAwal()
  bersihkan()
  muatPratinjau(1)
}

function bukaDetail(baris) {
  if (!baris?.id) return
  if (jenis.value === 'rekap' || jenis.value === 'belum-kembali') {
    router.push(`/admin/peminjaman/${baris.id}`)
  } else if (jenis.value === 'pengembalian') {
    router.push(`/admin/verifikasi/${baris.id}`)
  } else if (jenis.value === 'stok') {
    router.push(`/admin/barang/${baris.id}/ubah`)
  }
}

onMounted(async () => {
  await muatPilihanFilter()
  await muatPratinjau(1)
})
</script>

<template>
  <section class="space-y-6">
    <div class="pb-4 border-b border-[#E5E7EB]">
      <h2 class="text-xl md:text-2xl font-semibold tracking-[-0.025em] text-[#0B0C0E]">Laporan</h2>
      <p class="text-sm text-[#565B64] mt-0.5">
        Pilih jenis laporan dan filter yang diperlukan, lalu unduh sebagai PDF
      </p>
    </div>

    <p v-if="sedangMuat" class="text-sm text-[#565B64]" role="status">Memuat pilihan filter...</p>

    <FilterBar
      teks-terapkan="Unduh PDF"
      :memuat="sedangUnduh"
      @terapkan="unduhLaporan"
      @atur-ulang="aturUlang"
    >
      <FormField id="lap-jenis" label="Jenis Laporan">
        <select
          id="lap-jenis"
          v-model="jenis"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
          @change="onGantiJenis"
        >
          <option v-for="opsi in JENIS_LAPORAN" :key="opsi.nilai" :value="opsi.nilai">{{ opsi.label }}</option>
        </select>
      </FormField>

      <FormField v-if="tampilkanFilter('barang')" id="lap-barang" label="Barang">
        <select
          id="lap-barang"
          v-model="filter.barang"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
          <option value="">Semua barang</option>
          <option v-for="barang in barangDaftar" :key="barang.id" :value="barang.id">{{ barang.nama }}</option>
        </select>
      </FormField>

      <FormField v-if="tampilkanFilter('kategori')" id="lap-kategori" label="Kategori">
        <select
          id="lap-kategori"
          v-model="filter.kategori"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
          <option value="">Semua kategori</option>
          <option v-for="kategori in kategoriDaftar" :key="kategori.id" :value="kategori.id">{{ kategori.nama }}</option>
        </select>
      </FormField>

      <FormField v-if="tampilkanFilter('divisi')" id="lap-divisi" label="Divisi">
        <select
          id="lap-divisi"
          v-model="filter.divisi"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
          <option value="">Semua divisi</option>
          <option v-for="divisi in divisiDaftar" :key="divisi.id" :value="divisi.id">{{ divisi.nama }}</option>
        </select>
      </FormField>

      <FormField v-if="tampilkanFilter('tipe_peminjam')" id="lap-tipe" label="Tipe Peminjam">
        <select
          id="lap-tipe"
          v-model="filter.tipe_peminjam"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
          <option value="">Semua tipe</option>
          <option value="karyawan">Karyawan</option>
          <option value="magang">Magang</option>
        </select>
      </FormField>

      <FormField v-if="tampilkanFilter('status')" id="lap-status" label="Status">
        <select
          id="lap-status"
          v-model="filter.status"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
          <option value="">Semua status</option>
          <option v-for="status in statusDaftar" :key="status" :value="status">{{ status.replaceAll('_', ' ') }}</option>
        </select>
      </FormField>

      <FormField v-if="tampilkanFilter('dari')" id="lap-dari" label="Dari">
        <input
          id="lap-dari"
          v-model="filter.dari"
          type="date"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
      </FormField>

      <FormField v-if="tampilkanFilter('sampai')" id="lap-sampai" label="Sampai">
        <input
          id="lap-sampai"
          v-model="filter.sampai"
          type="date"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
      </FormField>

      <FormField v-if="tampilkanFilter('q')" id="lap-q" label="Cari (nama, kode)">
        <input
          id="lap-q"
          v-model="filter.q"
          type="search"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
      </FormField>

      <div v-if="jenis === 'rekap'" class="space-y-3 pt-2 text-sm col-span-full">
        <div class="flex flex-wrap gap-4">
          <label class="flex items-center gap-2 cursor-pointer">
            <input v-model="filter.belum_kembali" type="checkbox" class="w-4 h-4 rounded border-[#D1D5DB] accent-[#1F4FE0]">
            <span class="font-medium text-[#565B64]">Belum dikembalikan</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer">
            <input v-model="filter.ada_catatan" type="checkbox" class="w-4 h-4 rounded border-[#D1D5DB] accent-[#1F4FE0]">
            <span class="font-medium text-[#565B64]">Ada catatan</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer">
            <input v-model="filter.ada_kerusakan" type="checkbox" class="w-4 h-4 rounded border-[#D1D5DB] accent-[#1F4FE0]">
            <span class="font-medium text-[#565B64]">Ada kerusakan/kehilangan</span>
          </label>
        </div>
      </div>

      <template #tambahan>
        <TombolBesar
          tipe="button"
          varian="sekunder"
          ukuran="sedang"
          :memuat="sedangMuatPratinjau"
          :dinonaktifkan="sedangMuatPratinjau"
          @click="muatPratinjau(1)"
        >
          Terapkan Filter
        </TombolBesar>
      </template>
    </FilterBar>

    <PesanGalat v-if="pesanGalat" :pesan="pesanGalat" />

    <!-- Bagian Pratinjau Daftar Riwayat & Keterangan Peminjaman Sebelum Unduh PDF -->
    <div class="space-y-4 pt-4 border-t border-[#E5E7EB]">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h3 class="text-base font-semibold text-[#0B0C0E]">
            Pratinjau Data Laporan
          </h3>
          <p class="text-xs text-[#565B64]">
            Daftar data dan riwayat yang akan disertakan pada berkas PDF
          </p>
        </div>

        <TombolBesar
          tipe="button"
          varian="sekunder"
          ukuran="kecil"
          :memuat="sedangMuatPratinjau"
          :dinonaktifkan="sedangMuatPratinjau"
          @click="muatPratinjau(pratinjauMeta?.current_page || 1)"
        >
          Segarkan
        </TombolBesar>
      </div>

      <TabelData
        :kolom="kolomAktif"
        :baris="pratinjauBaris"
        :meta="pratinjauMeta"
        :memuat="sedangMuatPratinjau"
        baris-diklik
        pesan-kosong="Tidak ada data yang cocok dengan filter yang dipilih."
        @ubah-halaman="muatPratinjau"
        @klik-baris="bukaDetail"
      >
        <!-- Slot Kolom Peminjaman (Rekap / Belum-Kembali) -->
        <template #cell-kode_pinjam="{ baris: b }">
          <span class="font-mono font-semibold text-[#0B0C0E] whitespace-nowrap">{{ b.kode_pinjam }}</span>
        </template>

        <template #cell-nama_peminjam="{ baris: b }">
          <div>
            <p class="font-semibold text-[#0B0C0E] leading-snug">{{ b.nama_peminjam }}</p>
            <p class="text-xs text-[#636973] capitalize">{{ b.tipe_peminjam }}</p>
          </div>
        </template>

        <template #cell-keperluan="{ baris: b }">
          <span class="truncate block max-w-[16rem]" :title="b.keperluan || '-'">
            {{ b.keperluan || '-' }}
          </span>
        </template>

        <template #cell-divisi="{ baris: b }">
          <span>{{ b.divisi?.nama || b.divisi || '-' }}</span>
        </template>

        <template #cell-barang="{ baris: b }">
          <!-- Mode Peminjaman (rekap / belum-kembali) -->
          <template v-if="jenis === 'rekap' || jenis === 'belum-kembali'">
            <div v-if="Array.isArray(b.items) && b.items.length > 0" class="text-xs space-y-0.5">
              <div v-for="(it, idx) in b.items" :key="idx" class="text-[#565B64]">
                {{ it.nama || 'Barang' }} <span class="text-[#636973] font-mono tabular-nums">({{ it.qty_dipinjam }}x)</span>
              </div>
            </div>
            <div v-else-if="b.barang" class="text-xs text-[#565B64]">
              {{ b.barang }}
            </div>
            <span v-else class="text-[#636973] text-xs">-</span>
          </template>

          <!-- Mode Pengembalian -->
          <template v-else-if="jenis === 'pengembalian'">
            <div v-if="Array.isArray(b.lines) && b.lines.length > 0" class="text-xs space-y-0.5">
              <div v-for="(ln, idx) in b.lines" :key="idx" class="text-[#565B64]">
                {{ ln.nama || 'Barang' }} <span class="text-[#636973] font-mono tabular-nums">({{ ln.qty }}x, {{ ln.kondisi_dilaporkan }})</span>
              </div>
            </div>
            <div v-else-if="b.hasil" class="text-xs text-[#565B64]">
              {{ b.hasil }}
            </div>
            <span v-else class="text-[#636973] text-xs">-</span>
          </template>
        </template>

        <template #cell-tanggal_pinjam="{ baris: b }">
          <span class="tabular-nums text-sm whitespace-nowrap">{{ formatTanggalIndo(b.tanggal_pinjam) }}</span>
        </template>

        <template #cell-batas_kembali="{ baris: b }">
          <span class="tabular-nums text-sm whitespace-nowrap">{{ formatTanggalIndo(b.batas_kembali) }}</span>
        </template>

        <template #cell-status="{ baris: b }">
          <!-- Mode Peminjaman (rekap / belum-kembali) -->
          <BadgeStatus
            v-if="jenis === 'rekap' || jenis === 'belum-kembali'"
            :status="b.status"
            :hari-terlambat="Number(b.hari_terlambat) || 0"
            ukuran="kecil"
          />

          <!-- Mode Pengembalian -->
          <span
            v-else-if="jenis === 'pengembalian'"
            :class="[
              'inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-medium border whitespace-nowrap',
              b.status === 'diverifikasi' ? 'bg-[#ECFDF3] text-[#166534] border-[#BBF7D0]' : 'bg-[#FFF7ED] text-[#C2410C] border-[#FED7AA]',
            ]"
          >
            {{ b.status === 'diverifikasi' ? 'Diverifikasi' : 'Menunggu' }}
          </span>
        </template>

        <!-- Slot Kolom Stok Barang -->
        <template #cell-nama="{ baris: b }">
          <span class="font-semibold text-[#0B0C0E]">{{ b.nama }}</span>
        </template>

        <template #cell-kategori="{ baris: b }">
          <span>{{ b.kategori?.nama || b.kategori || '-' }}</span>
        </template>

        <template #cell-total="{ baris: b }">
          <span class="font-mono tabular-nums font-semibold text-[#0B0C0E]">{{ b.total }}</span>
        </template>

        <template #cell-tersedia="{ baris: b }">
          <span class="font-mono tabular-nums font-semibold text-[#166534]">{{ b.tersedia }}</span>
        </template>

        <template #cell-dipinjam="{ baris: b }">
          <span class="font-mono tabular-nums font-semibold text-[#1F4FE0]">{{ b.sedang_keluar ?? b.dipinjam ?? 0 }}</span>
        </template>

        <template #cell-rusak="{ baris: b }">
          <span class="font-mono tabular-nums font-semibold text-[#B91C1C]">{{ b.rusak }}</span>
        </template>

        <template #cell-kondisi="{ baris: b }">
          <span
            :class="[
              'inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-medium border whitespace-nowrap',
              b.kondisi === 'baik' || b.kondisi === 'Baik' ? 'bg-[#ECFDF3] text-[#166534] border-[#BBF7D0]'
                : b.kondisi === 'semua_rusak' || b.kondisi === 'Semua rusak' ? 'bg-[#FEF2F2] text-[#B91C1C] border-[#FECACA]'
                : 'bg-[#FFF7ED] text-[#C2410C] border-[#FED7AA]',
            ]"
          >
            {{ b.kondisi === 'baik' ? 'Baik' : b.kondisi === 'semua_rusak' ? 'Semua Rusak' : b.kondisi === 'sebagian_rusak' ? 'Sebagian Rusak' : b.kondisi || '-' }}
          </span>
        </template>

        <!-- Slot Kolom Pengembalian -->
        <template #cell-kode_klaim="{ baris: b }">
          <span class="font-mono font-semibold text-[#0B0C0E] whitespace-nowrap">{{ b.kode_klaim }}</span>
        </template>

        <template #cell-peminjaman="{ baris: b }">
          <div>
            <p class="font-semibold text-[#0B0C0E] leading-snug">{{ b.peminjaman?.nama_peminjam || b.nama_peminjam || '-' }}</p>
            <p class="text-xs text-[#636973] font-mono">{{ b.peminjaman?.kode_pinjam || b.kode_pinjam || '' }}</p>
          </div>
        </template>

        <template #cell-catatan_peminjam="{ baris: b }">
          <span class="truncate block max-w-[16rem]" :title="b.catatan_peminjam || '-'">
            {{ b.catatan_peminjam || '-' }}
          </span>
        </template>

        <template #cell-catatan_admin="{ baris: b }">
          <span class="truncate block max-w-[16rem]" :title="b.catatan_admin || '-'">
            {{ b.catatan_admin || '-' }}
          </span>
        </template>

        <template #cell-diklaim_pada="{ baris: b }">
          <span class="tabular-nums text-xs text-[#565B64]">{{ formatWaktuIndo(b.diklaim_pada) }}</span>
        </template>
      </TabelData>
    </div>
  </section>
</template>
