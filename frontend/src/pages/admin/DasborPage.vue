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

const namaAdmin = computed(() => sesi.user?.name || 'Petugas IT')
const salamWaktu = computed(() => {
  const jam = new Date().getHours()
  if (jam >= 4 && jam < 11) return 'Selamat pagi'
  if (jam >= 11 && jam < 15) return 'Selamat siang'
  if (jam >= 15 && jam < 18) return 'Selamat sore'
  return 'Selamat malam'
})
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
  <section class="space-y-6">
    <!-- Header Dasbor Operasional Eksekutif dengan Sambutan Personal -->
    <div class="rounded-2xl bg-white border border-[#E2E4DD] p-5 sm:p-6 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="space-y-1.5">
        <div class="flex items-center gap-2">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#D8EA5E]/20 text-[#2C3600] border border-[#D8EA5E]/50 text-[11px] font-mono font-medium">
            <span class="w-1.5 h-1.5 rounded-full bg-[#859815] animate-pulse" aria-hidden="true"></span>
            PORTAL ADMINISTRASI IT
          </span>
          <span class="text-[#8E938A]">•</span>
          <span class="text-xs text-[#5C6159] font-mono">{{ tanggalHariIni }}</span>
        </div>
        <h1 class="text-xl sm:text-2xl font-bold text-[#151815] tracking-tight">
          {{ salamWaktu }}, {{ namaAdmin }}
        </h1>
        <p class="text-xs text-[#5C6159] max-w-2xl leading-relaxed">
          Selamat datang di Dasbor Operasional. Pantau sirkulasi inventaris aktif, mutasi stok barang, dan pengembalian unit IT hari ini.
        </p>
      </div>

      <!-- Indikator Sinkronisasi Sesi -->
      <div class="flex items-center gap-2 self-start md:self-auto shrink-0">
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#F3F4F0] border border-[#E2E4DD] text-xs text-[#5C6159]">
          <span class="w-2 h-2 rounded-full bg-[#859815]" aria-hidden="true"></span>
          <span>Pembaruan data setiap 30 detik</span>
        </div>
      </div>
    </div>

    <Memuat v-if="memuat" tipe="skeleton" :baris="2" />

    <template v-else>
      <!-- Kartu Ringkasan Metrik Operasional (FR-A-19) -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 md:gap-4">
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
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <button
          type="button"
          class="flex items-center justify-between p-3.5 rounded-2xl bg-white border border-[#E2E4DD] shadow-2xs hover:border-[#8E938A] hover:bg-[#F3F4F0]/60 transition-all text-left cursor-pointer group"
          @click="router.push('/admin/verifikasi')"
        >
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 border border-amber-200/70 flex items-center justify-center shrink-0">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <div>
              <p class="text-xs font-semibold text-[#151815] group-hover:text-black">Antrean Verifikasi</p>
              <p class="text-[11px] text-[#5C6159]">Periksa klaim fisik peminjam</p>
            </div>
          </div>
          <span class="text-[#8E938A] group-hover:text-[#151815] text-xs transition-transform group-hover:translate-x-0.5">&rarr;</span>
        </button>

        <button
          type="button"
          class="flex items-center justify-between p-3.5 rounded-2xl bg-white border border-[#E2E4DD] shadow-2xs hover:border-[#8E938A] hover:bg-[#F3F4F0]/60 transition-all text-left cursor-pointer group"
          @click="router.push('/admin/peminjaman')"
        >
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-700 border border-sky-200/70 flex items-center justify-center shrink-0">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
              </svg>
            </div>
            <div>
              <p class="text-xs font-semibold text-[#151815] group-hover:text-black">Semua Peminjaman</p>
              <p class="text-[11px] text-[#5C6159]">Filter transaksi dan status unit</p>
            </div>
          </div>
          <span class="text-[#8E938A] group-hover:text-[#151815] text-xs transition-transform group-hover:translate-x-0.5">&rarr;</span>
        </button>

        <button
          type="button"
          class="flex items-center justify-between p-3.5 rounded-2xl bg-white border border-[#E2E4DD] shadow-2xs hover:border-[#8E938A] hover:bg-[#F3F4F0]/60 transition-all text-left cursor-pointer group"
          @click="router.push('/admin/barang')"
        >
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-[#D8EA5E]/20 text-[#3E4A08] border border-[#D8EA5E]/40 flex items-center justify-center shrink-0">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
              </svg>
            </div>
            <div>
              <p class="text-xs font-semibold text-[#151815] group-hover:text-black">Daftar Barang IT</p>
              <p class="text-[11px] text-[#5C6159]">Kelola stok dan barang rusak</p>
            </div>
          </div>
          <span class="text-[#8E938A] group-hover:text-[#151815] text-xs transition-transform group-hover:translate-x-0.5">&rarr;</span>
        </button>
      </div>

      <!-- Daftar Peminjaman Terlambat (FR-A-19) -->
      <section class="space-y-3 pt-1">
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2.5">
            <h2 class="text-sm font-bold text-[#151815] tracking-tight">
              Peminjaman Terlambat
            </h2>
            <span
              v-if="terlambat.length > 0"
              class="text-xs font-semibold px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 tabular-nums border border-rose-200"
            >
              {{ terlambat.length }} unit
            </span>
          </div>
          <span class="text-xs text-[#5C6159]">Klik baris untuk membuka detail transaksi</span>
        </div>

        <div class="rounded-2xl border border-[#E2E4DD] bg-white shadow-2xs overflow-hidden">
          <TabelData
            :kolom="kolom"
            :baris="terlambat"
            baris-diklik
            pesan-kosong="Tidak ada peminjaman terlambat. Seluruh sirkulasi unit berjalan lancar."
            @klik-baris="bukaDetail"
          >
            <template #cell-kode_pinjam="{ baris }">
              <span class="font-mono text-xs font-bold text-[#151815] bg-[#F3F4F0] px-2 py-1 rounded-md border border-[#E2E4DD]">
                {{ baris.kode_pinjam }}
              </span>
            </template>
            <template #cell-nama_peminjam="{ baris }">
              <span class="text-xs font-semibold text-[#151815]">{{ baris.nama_peminjam }}</span>
            </template>
            <template #cell-divisi="{ baris }">
              <span class="text-xs text-[#5C6159]">{{ baris.divisi?.nama || 'Tanpa Divisi' }}</span>
            </template>
            <template #cell-batas_kembali="{ nilai }">
              <span class="text-xs text-[#151815]">{{ formatTanggalIndo(nilai) }}</span>
            </template>
            <template #cell-status="{ baris }">
              <!-- Badge dipakai ulang agar identik dengan layar lain (UI-04) -->
              <BadgeStatus :status="baris.status" :hari-terlambat="Number(baris.hari_terlambat) || 0" ukuran="kecil" />
            </template>
          </TabelData>
        </div>
      </section>
    </template>
  </section>
</template>
