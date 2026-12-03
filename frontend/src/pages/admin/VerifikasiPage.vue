<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { adminApi } from '@/api'
import PesanGalat from '@/components/PesanGalat.vue'
import TabelData from '@/components/TabelData.vue'
import { useGalat } from '@/composables/useGalat'
import { useSesiStore } from '@/stores/sesi'
import { formatTanggalIndo, formatWaktuIndo } from '@/utils/tanggal'

const router = useRouter()
const sesi = useSesiStore()
const { pesanGalat, tanganiGalat, bersihkan } = useGalat()

// Tab antrean: tanpa status = menunggu (terlama di atas); status=diverifikasi = riwayat (terbaru di atas).
const tab = ref('menunggu')

const kolom = [
  { kunci: 'kode_klaim', label: 'Kode Klaim' },
  { kunci: 'peminjam', label: 'Peminjam' },
  { kunci: 'batas_kembali', label: 'Batas Kembali' },
  { kunci: 'hari_terlambat', label: 'Terlambat' },
  { kunci: 'jumlah_unit', label: 'Unit' },
  { kunci: 'diklaim_pada', label: 'Diklaim' },
]

const baris = ref([])
const meta = ref(null)
const sedangMuat = ref(false)

async function muat(halaman = 1) {
  sedangMuat.value = true
  bersihkan()
  try {
    const params = { page: halaman }
    if (tab.value === 'riwayat') {
      params.status = 'diverifikasi'
    }
    const res = await adminApi.getReturnClaims(params)
    baris.value = res.data?.data || []
    meta.value = res.data?.meta || null
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangMuat.value = false
  }
}

onMounted(muat)

function pilihTab(nilai) {
  tab.value = nilai
  muat(1)
}

function bukaDetail(baris) {
  if (baris?.id) {
    router.push(`/admin/verifikasi/${baris.id}`)
  }
}

function namaPeminjam(b) {
  return b.peminjaman?.nama_peminjam ?? '-'
}

function kodePinjam(b) {
  return b.peminjaman?.kode_pinjam ?? '-'
}
</script>

<template>
  <section class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#E5E7EB]">
      <div>
        <h2 class="text-xl md:text-2xl font-semibold tracking-[-0.025em] text-[#0B0C0E]">Antrean Verifikasi</h2>
        <p class="text-sm text-[#565B64] mt-0.5">
          Klaim pengembalian menunggu, terlama di atas. Antrean sekarang:
          <span class="font-mono font-semibold text-[#0B0C0E] tabular-nums">{{ sesi.ringkasan?.antrean_verifikasi ?? '...' }}</span>
        </p>
      </div>
    </div>

    <!-- Tab Menunggu / Riwayat -->
    <div class="inline-flex p-1 rounded-full bg-[#F3F4F6] border border-[#E5E7EB] gap-1" role="tablist" aria-label="Tab antrean verifikasi">
      <button
        type="button"
        role="tab"
        :aria-selected="tab === 'menunggu'"
        :class="[
          'min-h-[40px] px-5 rounded-full text-sm font-medium transition-colors duration-150 cursor-pointer',
          tab === 'menunggu'
            ? 'bg-white text-[#0B0C0E] shadow-[0_1px_2px_rgba(11,12,14,0.08)]'
            : 'text-[#565B64] hover:text-[#0B0C0E]',
        ]"
        @click="pilihTab('menunggu')"
      >
        Menunggu
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="tab === 'riwayat'"
        :class="[
          'min-h-[40px] px-5 rounded-full text-sm font-medium transition-colors duration-150 cursor-pointer',
          tab === 'riwayat'
            ? 'bg-white text-[#0B0C0E] shadow-[0_1px_2px_rgba(11,12,14,0.08)]'
            : 'text-[#565B64] hover:text-[#0B0C0E]',
        ]"
        @click="pilihTab('riwayat')"
      >
        Riwayat
      </button>
    </div>

    <PesanGalat v-if="pesanGalat" :pesan="pesanGalat" />

    <TabelData
      :kolom="kolom"
      :baris="baris"
      :meta="meta"
      :memuat="sedangMuat"
      baris-diklik
      pesan-kosong="Tidak ada klaim di tab ini"
      @ubah-halaman="muat($event)"
      @klik-baris="bukaDetail"
    >
      <template #cell-kode_klaim="{ nilai }">
        <span class="font-mono font-semibold text-[#0B0C0E] whitespace-nowrap">{{ nilai }}</span>
      </template>
      <template #cell-peminjam="{ baris: b }">
        <p class="font-semibold text-[#0B0C0E]">{{ namaPeminjam(b) }}</p>
        <p class="text-xs text-[#636973] font-mono">{{ kodePinjam(b) }}</p>
      </template>
      <template #cell-batas_kembali="{ baris: b }">
        <span class="tabular-nums whitespace-nowrap">{{ b.peminjaman?.batas_kembali ? formatTanggalIndo(b.peminjaman.batas_kembali) : '-' }}</span>
      </template>
      <template #cell-hari_terlambat="{ nilai }">
        <span :class="Number(nilai) > 0 ? 'font-semibold text-[#B91C1C]' : 'text-[#636973]'" class="font-mono tabular-nums whitespace-nowrap">
          {{ Number(nilai) > 0 ? `${nilai} hari` : '-' }}
        </span>
      </template>
      <template #cell-diklaim_pada="{ nilai }"><span class="tabular-nums text-xs text-[#565B64] whitespace-nowrap">{{ formatWaktuIndo(nilai) }}</span></template>
    </TabelData>
  </section>
</template>
