<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import BadgeStatus from '@/components/BadgeStatus.vue'
import KartuAngka from '@/components/KartuAngka.vue'
import Memuat from '@/components/Memuat.vue'
import TabelData from '@/components/TabelData.vue'
import { useSesiStore } from '@/stores/sesi'
import { formatTanggalIndo } from '@/utils/tanggal'

const router = useRouter()
const sesi = useSesiStore()

const tanggalHariIni = computed(() => {
  const opsi = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }
  return new Intl.DateTimeFormat('id-ID', opsi).format(new Date())
})

// Angka dan daftar datang dari respons /api/admin/summary yang sama
// sehingga selalu konsisten (FR-A-19). Polling 30 detik di LayoutAdmin.
const ringkasan = computed(() => sesi.ringkasan)
const memuat = computed(() => ringkasan.value === null)
const terlambat = computed(() => ringkasan.value?.peminjaman_terlambat || [])

const kolom = [
  { kunci: 'kode_pinjam', label: 'Kode Transaksi' },
  { kunci: 'nama_peminjam', label: 'Nama Peminjam' },
  { kunci: 'divisi', label: 'Divisi' },
  { kunci: 'batas_kembali', label: 'Batas Kembali' },
  { kunci: 'status', label: 'Status' },
]

function bukaDetail(baris) {
  if (baris?.id) {
    router.push(`/admin/peminjaman/${baris.id}`)
  }
}
</script>

<template>
  <section class="space-y-8">
    <!-- Header Dasbor -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b border-[#E5E7EB]">
      <div>
        <h1 class="text-2xl font-semibold tracking-[-0.025em] text-[#0B0C0E]">
          Dasbor
        </h1>
        <p class="text-xs text-[#565B64] mt-1">
          Ringkasan sirkulasi inventaris dan antrean verifikasi barang IT
        </p>
      </div>

      <div class="text-xs text-[#636973] self-start sm:self-auto">
        {{ tanggalHariIni }}
      </div>
    </div>

    <Memuat v-if="memuat" tipe="skeleton" :baris="2" />

    <template v-else>
      <!-- Kartu Ringkasan Metrik Operasional (FR-A-19) -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <KartuAngka
          label="Dipinjam"
          :nilai="ringkasan.dipinjam"
          varian="biru"
          keterangan="Sedang dipakai"
        />
        <KartuAngka
          label="Terlambat"
          :nilai="ringkasan.terlambat"
          varian="merah"
          keterangan="Perlu penanganan"
        />
        <KartuAngka
          label="Menunggu Verifikasi"
          :nilai="ringkasan.menunggu_verifikasi"
          varian="kuning"
          keterangan="Klaim masuk"
        />
        <KartuAngka
          label="Stok Rusak"
          :nilai="ringkasan.stok_rusak"
          varian="ungu"
          keterangan="Dalam perbaikan"
        />
      </div>

      <!-- Tautan Akses Cepat Operasional -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <button
          type="button"
          class="flex items-center gap-3 p-4 rounded-2xl bg-white border border-[#E5E7EB] shadow-[0_1px_2px_rgba(11,12,14,0.04)] hover:border-[#D1D5DB] hover:bg-[#FAFAFB] transition-[border-color,background-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] text-left cursor-pointer focus-visible:outline-2 focus-visible:outline-[#1F4FE0]"
          @click="router.push('/admin/verifikasi')"
        >
          <div class="w-9 h-9 rounded-xl bg-[#E9EEFD] text-[#1F4FE0] border border-[#C7D6FA] flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <div class="min-w-0">
            <p class="text-xs font-semibold text-[#0B0C0E]">Antrean Verifikasi</p>
            <p class="text-xs text-[#636973] mt-0.5 truncate">Periksa klaim fisik peminjam</p>
          </div>
        </button>

        <button
          type="button"
          class="flex items-center gap-3 p-4 rounded-2xl bg-white border border-[#E5E7EB] shadow-[0_1px_2px_rgba(11,12,14,0.04)] hover:border-[#D1D5DB] hover:bg-[#FAFAFB] transition-[border-color,background-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] text-left cursor-pointer focus-visible:outline-2 focus-visible:outline-[#1F4FE0]"
          @click="router.push('/admin/peminjaman')"
        >
          <div class="w-9 h-9 rounded-xl bg-[#F3F4F6] text-[#565B64] border border-[#E5E7EB] flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
          </div>
          <div class="min-w-0">
            <p class="text-xs font-semibold text-[#0B0C0E]">Semua Peminjaman</p>
            <p class="text-xs text-[#636973] mt-0.5 truncate">Filter status dan riwayat</p>
          </div>
        </button>

        <button
          type="button"
          class="flex items-center gap-3 p-4 rounded-2xl bg-white border border-[#E5E7EB] shadow-[0_1px_2px_rgba(11,12,14,0.04)] hover:border-[#D1D5DB] hover:bg-[#FAFAFB] transition-[border-color,background-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] text-left cursor-pointer focus-visible:outline-2 focus-visible:outline-[#1F4FE0]"
          @click="router.push('/admin/barang')"
        >
          <div class="w-9 h-9 rounded-xl bg-[#F3F4F6] text-[#565B64] border border-[#E5E7EB] flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
          </div>
          <div class="min-w-0">
            <p class="text-xs font-semibold text-[#0B0C0E]">Daftar Barang IT</p>
            <p class="text-xs text-[#636973] mt-0.5 truncate">Kelola stok dan unit rusak</p>
          </div>
        </button>
      </div>

      <!-- Daftar Peminjaman Terlambat (FR-A-19) -->
      <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2.5">
            <h2 class="text-base font-semibold text-[#0B0C0E]">
              Peminjaman Terlambat
            </h2>
            <span
              v-if="terlambat.length > 0"
              class="text-xs font-mono font-semibold px-2 py-0.5 rounded-md bg-[#FEF2F2] text-[#B91C1C] tabular-nums border border-[#FECACA]"
            >
              {{ terlambat.length }} unit
            </span>
          </div>
          <span class="text-xs text-[#636973]">Klik baris untuk membuka detail</span>
        </div>

        <TabelData
          :kolom="kolom"
          :baris="terlambat"
          baris-diklik
          pesan-kosong="Tidak ada peminjaman terlambat"
          @klik-baris="bukaDetail"
        >
          <template #cell-kode_pinjam="{ baris }">
            <span class="font-mono text-xs font-semibold text-[#0B0C0E] bg-[#F3F4F6] px-2 py-1 rounded-md border border-[#E5E7EB]">
              {{ baris.kode_pinjam }}
            </span>
          </template>
          <template #cell-nama_peminjam="{ baris }">
            <span class="text-xs font-semibold text-[#0B0C0E]">{{ baris.nama_peminjam }}</span>
          </template>
          <template #cell-divisi="{ baris }">
            <span class="text-xs text-[#565B64]">{{ baris.divisi?.nama || 'Tanpa Divisi' }}</span>
          </template>
          <template #cell-batas_kembali="{ nilai }">
            <span class="text-xs font-mono tabular-nums text-[#0B0C0E]">{{ formatTanggalIndo(nilai) }}</span>
          </template>
          <template #cell-status="{ baris }">
            <!-- Badge dipakai ulang agar identik dengan layar lain (UI-04) -->
            <BadgeStatus :status="baris.status" :hari-terlambat="Number(baris.hari_terlambat) || 0" ukuran="kecil" />
          </template>
        </TabelData>
      </section>
    </template>
  </section>
</template>
