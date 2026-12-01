<script setup>
import { onMounted, ref } from 'vue'
import { adminApi } from '@/api'
import FilterBar from '@/components/FilterBar.vue'
import FormField from '@/components/FormField.vue'
import PesanGalat from '@/components/PesanGalat.vue'
import TabelData from '@/components/TabelData.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import { useGalat } from '@/composables/useGalat'
import { formatWaktuIndo } from '@/utils/tanggal'

const { pesanGalat, tanganiGalat, bersihkan } = useGalat()

const kolom = [
  { kunci: 'dibuat_pada', label: 'Waktu' },
  { kunci: 'user', label: 'Pengguna' },
  { kunci: 'aksi', label: 'Aksi' },
  { kunci: 'entitas', label: 'Entitas' },
  { kunci: 'detail', label: 'Detail' },
]

const baris = ref([])
const meta = ref(null)
const sedangMuat = ref(false)

const f = ref({
  aksi: '',
  entitas: '',
  user_id: '',
})

const adminDaftar = ref([])

async function muat(halaman = 1) {
  sedangMuat.value = true
  bersihkan()
  try {
    const params = { page: halaman }
    if (f.value.aksi.trim()) params.aksi = f.value.aksi.trim()
    if (f.value.entitas.trim()) params.entitas = f.value.entitas.trim()
    if (f.value.user_id) params.user_id = f.value.user_id

    const res = await adminApi.getAuditLogs(params)
    baris.value = res.data?.data || []
    meta.value = res.data?.meta || null
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangMuat.value = false
  }
}

async function muatAdmin() {
  try {
    const res = await adminApi.getUsers()
    adminDaftar.value = res.data?.data || []
  } catch {
    // Biarkan daftar admin kosong bila gagal
  }
}

onMounted(() => {
  muat()
  muatAdmin()
})

function terapkan() {
  muat(1)
}

function aturUlang() {
  f.value = { aksi: '', entitas: '', user_id: '' }
  muat(1)
}

// Modal Detail JSON
const detailTerpilih = ref(null)

function bukaDetail(baris) {
  detailTerpilih.value = baris
}
</script>

<template>
  <section class="space-y-6">
    <div class="pb-4 border-b border-[#E6E0D5]">
      <h2 class="text-xl md:text-2xl font-medium text-[#1F1B16]">Jejak Audit</h2>
      <p class="text-sm text-[#5E554A] mt-0.5">
        Catatan riwayat aktivitas administratif dan keamanan sistem inventaris
      </p>
    </div>

    <FilterBar :memuat="sedangMuat" @terapkan="terapkan" @atur-ulang="aturUlang">
      <FormField id="fa-aksi" label="Aksi">
        <input
          id="fa-aksi"
          v-model="f.aksi"
          type="search"
          placeholder="Contoh: login, ubah_stok"
          class="w-full min-h-[44px] px-3.5 bg-[#F7F4EE] border border-[#E6E0D5] rounded-xl text-sm text-[#1F1B16] placeholder:text-[#7B7266] focus:bg-[#FDFBF7] focus:border-[#A35A18] focus:outline-none focus:ring-2 focus:ring-[#A35A18]/15"
        >
      </FormField>

      <FormField id="fa-entitas" label="Entitas">
        <select
          id="fa-entitas"
          v-model="f.entitas"
          class="w-full min-h-[44px] px-3.5 bg-[#F7F4EE] border border-[#E6E0D5] rounded-xl text-sm text-[#1F1B16] focus:bg-[#FDFBF7] focus:border-[#A35A18] focus:outline-none focus:ring-2 focus:ring-[#A35A18]/15"
        >
          <option value="">Semua entitas</option>
          <option value="items">items</option>
          <option value="loans">loans</option>
          <option value="return_claims">return_claims</option>
          <option value="users">users</option>
          <option value="categories">categories</option>
          <option value="divisions">divisions</option>
          <option value="settings">settings</option>
        </select>
      </FormField>

      <FormField id="fa-user" label="Admin Pelaku">
        <select
          id="fa-user"
          v-model="f.user_id"
          class="w-full min-h-[44px] px-3.5 bg-[#F7F4EE] border border-[#E6E0D5] rounded-xl text-sm text-[#1F1B16] focus:bg-[#FDFBF7] focus:border-[#A35A18] focus:outline-none focus:ring-2 focus:ring-[#A35A18]/15"
        >
          <option value="">Semua admin / sistem</option>
          <option v-for="u in adminDaftar" :key="u.id" :value="u.id">{{ u.name }}</option>
        </select>
      </FormField>
    </FilterBar>

    <PesanGalat v-if="pesanGalat" :pesan="pesanGalat" />

    <TabelData
      :kolom="kolom"
      :baris="baris"
      :meta="meta"
      :memuat="sedangMuat"
      pesan-kosong="Belum ada catatan audit"
      @ubah-halaman="muat($event)"
    >
      <template #cell-dibuat_pada="{ nilai }">
        <span class="text-xs font-mono tabular-nums text-[#5E554A] whitespace-nowrap">{{ formatWaktuIndo(nilai) }}</span>
      </template>

      <template #cell-user="{ baris: b }">
        <span class="font-medium text-[#1F1B16]">{{ b.user?.name || 'Sistem' }}</span>
      </template>

      <template #cell-aksi="{ nilai }">
        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-mono font-medium bg-[#EFEAE1] text-[#1F1B16] border border-[#E6E0D5]">
          {{ nilai }}
        </span>
      </template>

      <template #cell-entitas="{ baris: b }">
        <span class="text-xs font-mono text-[#5E554A]">
          {{ b.entitas }}{{ b.entitas_id ? ` #${b.entitas_id}` : '' }}
        </span>
      </template>

      <template #cell-detail="{ baris: b }">
        <TombolBesar
          v-if="b.detail && Object.keys(b.detail).length > 0"
          varian="sekunder"
          ukuran="sedang"
          @click="bukaDetail(b)"
        >
          Rincian
        </TombolBesar>
        <span v-else class="text-xs text-[#7B7266]">-</span>
      </template>
    </TabelData>

    <!-- Modal Rincian Detail Audit -->
    <div
      v-if="detailTerpilih"
      class="fixed inset-0 z-50 bg-[#191613]/60 backdrop-blur-xs flex items-center justify-center p-4"
      role="dialog"
      aria-modal="true"
    >
      <div class="bg-[#FDFBF7] rounded-2xl p-6 max-w-lg w-full shadow-[0_16px_48px_rgba(25,22,19,0.2)] border border-[#E6E0D5] space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-[#E6E0D5]">
          <div>
            <h3 class="font-medium text-[#1F1B16]">Rincian Audit #{{ detailTerpilih.id }}</h3>
            <p class="text-xs text-[#5E554A] font-mono mt-0.5">{{ detailTerpilih.aksi }} &middot; {{ detailTerpilih.entitas }}</p>
          </div>
          <button
            type="button"
            class="text-[#7B7266] hover:text-[#1F1B16] hover:bg-[#EFEAE1] p-1.5 rounded-lg transition-colors duration-150 cursor-pointer"
            aria-label="Tutup rincian audit"
            @click="detailTerpilih = null"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <pre class="bg-[#191613] text-[#F7F4EE] p-4 rounded-xl text-xs font-mono overflow-x-auto max-h-72 border border-[#2C2620]">{{ JSON.stringify(detailTerpilih.detail, null, 2) }}</pre>

        <div class="flex justify-end pt-2 border-t border-[#E6E0D5]">
          <TombolBesar varian="sekunder" ukuran="sedang" @click="detailTerpilih = null">
            Tutup
          </TombolBesar>
        </div>
      </div>
    </div>
  </section>
</template>
