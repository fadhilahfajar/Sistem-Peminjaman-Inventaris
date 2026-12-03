<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { adminApi } from '@/api'
import BadgeStatus from '@/components/BadgeStatus.vue'
import FilterBar from '@/components/FilterBar.vue'
import FormField from '@/components/FormField.vue'
import PesanGalat from '@/components/PesanGalat.vue'
import StatusKosong from '@/components/StatusKosong.vue'
import Memuat from '@/components/Memuat.vue'
import TabelData from '@/components/TabelData.vue'
import { useGalat } from '@/composables/useGalat'
import { useSesiStore } from '@/stores/sesi'
import { formatTanggalIndo } from '@/utils/tanggal'

const router = useRouter()
const sesi = useSesiStore()
const { pesanGalat, tanganiGalat, bersihkan } = useGalat()

const kolom = [
  { kunci: 'kode_pinjam', label: 'Kode' },
  { kunci: 'keperluan', label: 'Keperluan', kelas: 'max-w-[16rem]' },
  { kunci: 'nama_peminjam', label: 'Peminjam' },
  { kunci: 'divisi', label: 'Divisi' },
  { kunci: 'tanggal_pinjam', label: 'Tgl Pinjam' },
  { kunci: 'batas_kembali', label: 'Batas Kembali' },
  { kunci: 'jumlah_unit', label: 'Unit' },
  { kunci: 'status', label: 'Status' },
]

const baris = ref([])
const meta = ref(null)
const sedangMuat = ref(false)

// Filter FR-A-05
const f = ref({
  status: '',
  barang: '',
  kategori: '',
  divisi: '',
  tipe_peminjam: '',
  dari: '',
  sampai: '',
  q: '',
  ada_catatan: '',
  ada_kerusakan: '',
  belum_kembali: '',
})

const kategoriDaftar = ref([])
const divisiDaftar = ref([])
const barangDaftar = ref([])

const STATUS = ['dipesan', 'dipinjam', 'terlambat', 'menunggu_verifikasi', 'selesai', 'dibatalkan']

async function muat(halaman = 1) {
  sedangMuat.value = true
  bersihkan()
  try {
    const params = { page: halaman }
    for (const [kunci, nilai] of Object.entries(f.value)) {
      if (nilai !== '' && nilai !== null) {
        params[kunci] = nilai
      }
    }
    const res = await adminApi.getLoans(params)
    baris.value = res.data?.data || []
    meta.value = res.data?.meta || null
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangMuat.value = false
  }
}

async function muatMaster() {
  try {
    const [resKat, resDiv, resBar] = await Promise.allSettled([
      adminApi.getCategories(),
      adminApi.getDivisions(),
      adminApi.getItems({ page_size: 100 }),
    ])
    kategoriDaftar.value = resKat.value?.data?.data || []
    divisiDaftar.value = (resDiv.value?.data?.data || []).filter((d) => d.aktif)
    barangDaftar.value = resBar.value?.data?.data || []
  } catch {
    // Filter master kosong bila gagal
  }
}

onMounted(() => {
  muat()
  muatMaster()
})

function terapkan() {
  muat(1)
}

function aturUlang() {
  f.value = { status: '', barang: '', kategori: '', divisi: '', tipe_peminjam: '', dari: '', sampai: '', q: '', ada_catatan: '', ada_kerusakan: '', belum_kembali: '' }
  muat(1)
}

function bukaDetail(baris) {
  if (baris?.id) {
    router.push(`/admin/peminjaman/${baris.id}`)
  }
}

function namaDivisi(b) {
  return b.divisi?.nama ?? '-'
}
</script>

<template>
  <section class="space-y-6">
    <div class="pb-4 border-b border-[#E5E7EB]">
      <h2 class="text-xl md:text-2xl font-semibold tracking-[-0.025em] text-[#0B0C0E]">Daftar Peminjaman</h2>
      <p class="text-sm text-[#565B64] mt-0.5">Pantau riwayat transaksi peminjaman dan klik baris untuk melihat detail</p>
    </div>

    <!-- Ringkasan singkat dari angka dasbor (satu sumber data) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
      <div class="px-3.5 py-2.5 rounded-xl bg-white border border-[#E5E7EB] text-sm flex items-baseline gap-2">
        <span class="font-mono font-semibold text-[#1F4FE0] tabular-nums">{{ sesi.ringkasan?.dipinjam ?? '...' }}</span>
        <span class="text-xs text-[#565B64]">Dipinjam</span>
      </div>
      <div class="px-3.5 py-2.5 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-sm flex items-baseline gap-2">
        <span class="font-mono font-semibold text-[#B91C1C] tabular-nums">{{ sesi.ringkasan?.terlambat ?? '...' }}</span>
        <span class="text-xs text-[#991B1B]">Terlambat</span>
      </div>
      <div class="px-3.5 py-2.5 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-sm flex items-baseline gap-2">
        <span class="font-mono font-semibold text-[#C2410C] tabular-nums">{{ sesi.ringkasan?.menunggu_verifikasi ?? '...' }}</span>
        <span class="text-xs text-[#9A3412]">Menunggu Verifikasi</span>
      </div>
      <div class="px-3.5 py-2.5 rounded-xl bg-[#ECFDF3] border border-[#BBF7D0] text-sm flex items-baseline gap-2">
        <span class="font-mono font-semibold text-[#166534] tabular-nums">{{ sesi.ringkasan?.selesai ?? '...' }}</span>
        <span class="text-xs text-[#166534]">Selesai</span>
      </div>
    </div>

    <FilterBar :memuat="sedangMuat" @terapkan="terapkan" @atur-ulang="aturUlang">
      <FormField id="pl-q" label="Cari (nama, kode, telepon)">
        <input
          id="pl-q"
          v-model="f.q"
          type="search"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
      </FormField>

      <FormField id="pl-status" label="Status">
        <select
          id="pl-status"
          v-model="f.status"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
          <option value="">Semua status</option>
          <option v-for="s in STATUS" :key="s" :value="s">{{ s.replace('_', ' ').replace('dipesan', 'Dipesan').replace(/^./, (c) => c.toUpperCase()) }}</option>
        </select>
      </FormField>

      <FormField id="pl-barang" label="Barang">
        <select
          id="pl-barang"
          v-model="f.barang"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
          <option value="">Semua barang</option>
          <option v-for="b in barangDaftar" :key="b.id" :value="b.id">{{ b.nama }}</option>
        </select>
      </FormField>

      <FormField id="pl-kategori" label="Kategori">
        <select
          id="pl-kategori"
          v-model="f.kategori"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
          <option value="">Semua kategori</option>
          <option v-for="k in kategoriDaftar" :key="k.id" :value="k.id">{{ k.nama }}</option>
        </select>
      </FormField>

      <FormField id="pl-divisi" label="Divisi">
        <select
          id="pl-divisi"
          v-model="f.divisi"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
          <option value="">Semua divisi</option>
          <option v-for="d in divisiDaftar" :key="d.id" :value="d.id">{{ d.nama }}</option>
        </select>
      </FormField>

      <FormField id="pl-tipe" label="Tipe Peminjam">
        <select
          id="pl-tipe"
          v-model="f.tipe_peminjam"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
          <option value="">Semua tipe</option>
          <option value="karyawan">Karyawan</option>
          <option value="magang">Magang</option>
        </select>
      </FormField>

      <FormField id="pl-dari" label="Pinjam Dari">
        <input
          id="pl-dari"
          v-model="f.dari"
          type="date"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
      </FormField>

      <FormField id="pl-sampai" label="Sampai">
        <input
          id="pl-sampai"
          v-model="f.sampai"
          type="date"
          class="w-full min-h-[44px] px-3.5 bg-[#F8F8F9] border border-[#E5E7EB] rounded-xl text-sm text-[#0B0C0E] focus:bg-white focus:border-[#1F4FE0] focus:outline-none focus:ring-2 focus:ring-[#1F4FE0]/15"
        >
      </FormField>

      <div class="space-y-2 text-sm pt-2">
        <label class="flex items-center gap-2 cursor-pointer">
          <input v-model="f.belum_kembali" type="checkbox" value="1" class="w-4 h-4 rounded border-[#D1D5DB] accent-[#1F4FE0]">
          <span class="font-medium text-[#565B64]">Belum dikembalikan</span>
        </label>
        <label class="flex items-center gap-2 cursor-pointer">
          <input v-model="f.ada_catatan" type="checkbox" value="1" class="w-4 h-4 rounded border-[#D1D5DB] accent-[#1F4FE0]">
          <span class="font-medium text-[#565B64]">Ada catatan</span>
        </label>
        <label class="flex items-center gap-2 cursor-pointer">
          <input v-model="f.ada_kerusakan" type="checkbox" value="1" class="w-4 h-4 rounded border-[#D1D5DB] accent-[#1F4FE0]">
          <span class="font-medium text-[#565B64]">Ada kerusakan/kehilangan</span>
        </label>
      </div>
    </FilterBar>

    <PesanGalat v-if="pesanGalat" :pesan="pesanGalat" />

    <TabelData
      :kolom="kolom"
      :baris="baris"
      :meta="meta"
      :memuat="sedangMuat"
      baris-diklik
      pesan-kosong="Belum ada peminjaman"
      @ubah-halaman="muat($event)"
      @klik-baris="bukaDetail"
    >
      <template #cell-kode_pinjam="{ nilai }">
        <span class="font-mono font-semibold text-[#0B0C0E] whitespace-nowrap">{{ nilai }}</span>
      </template>
      <template #cell-keperluan="{ nilai }">
        <span class="block truncate" :title="nilai || ''">{{ nilai || '-' }}</span>
      </template>
      <template #cell-divisi="{ baris: b }">{{ namaDivisi(b) }}</template>
      <template #cell-tanggal_pinjam="{ nilai }"><span class="tabular-nums whitespace-nowrap">{{ formatTanggalIndo(nilai) }}</span></template>
      <template #cell-batas_kembali="{ nilai }"><span class="tabular-nums whitespace-nowrap">{{ formatTanggalIndo(nilai) }}</span></template>
      <template #cell-status="{ baris: b }">
        <BadgeStatus :status="b.status" :hari-terlambat="Number(b.hari_terlambat) || 0" ukuran="kecil" />
      </template>
    </TabelData>
  </section>
</template>
