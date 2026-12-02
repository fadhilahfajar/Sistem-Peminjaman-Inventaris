<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { kioskApi } from '@/api'
import ModalKonfirmasi from '@/components/ModalKonfirmasi.vue'
import PesanGalat from '@/components/PesanGalat.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import { useGalat } from '@/composables/useGalat'
import { useKioskStore } from '@/stores/kiosk'
import { formatTanggalIndo, formatWaktuIndo } from '@/utils/tanggal'

const router = useRouter()
const kioskStore = useKioskStore()
const { pesanGalat, memuat: sedangKirim, tanganiGalat, bersihkan } = useGalat()

const kartu = computed(() => kioskStore.kartuPinjam)

const bolehBatal = computed(() => kartu.value?.aksi?.batal?.boleh === true)
const alasanTidakBoleh = computed(() => kartu.value?.aksi?.batal?.alasan || '')

const modalTerbuka = ref(false)
const suksesData = ref(null)

onMounted(() => {
  if (!kartu.value || !kartu.value.kode_pinjam) {
    router.replace('/cek')
  }
})

async function batalkan() {
  if (sedangKirim.value) return

  modalTerbuka.value = false
  sedangKirim.value = true
  bersihkan()

  try {
    const res = await kioskApi.batalLoan({ kode: kartu.value.kode_pinjam })
    suksesData.value = res.data?.data
    // Stok telah dikembalikan server. Sesi kode selesai, bersihkan memori.
    kioskStore.resetSesi()
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangKirim.value = false
  }
}
</script>

<template>
  <div class="space-y-6 max-w-2xl mx-auto py-2">
    <!-- Header -->
    <div class="flex items-center justify-between gap-4 pb-4 border-b border-[#E5E7EB]">
      <div>
        <h2 class="text-2xl md:text-3xl font-semibold tracking-[-0.025em] text-[#0B0C0E]">
          Batalkan Pemesanan
        </h2>
        <p class="text-xs md:text-sm text-[#565B64] mt-0.5">
          Stok unit barang akan langsung dikembalikan ke inventaris setelah pembatalan berhasil
        </p>
      </div>

      <TombolBesar
        v-if="!suksesData"
        varian="sekunder"
        ukuran="sedang"
        @click="router.push('/cek/kartu')"
      >
        Kembali ke Kartu
      </TombolBesar>
    </div>

    <PesanGalat v-if="pesanGalat" :pesan="pesanGalat" />

    <!-- Layar Sukses -->
    <div v-if="suksesData" class="space-y-6">
      <div class="p-4 rounded-xl bg-[#ECFDF3] border border-[#BBF7D0] text-[#166534] text-sm text-center">
        <strong class="font-semibold text-[#0B0C0E]">Pemesanan {{ suksesData.kode_pinjam }} berhasil dibatalkan</strong>
        pada {{ formatWaktuIndo(suksesData.dibatalkan_pada) }}. Stok barang telah kembali tersedia.
      </div>
    </div>

    <!-- Layar Konfirmasi -->
    <div v-else-if="kartu" class="space-y-6">
      <!-- Aksi tidak berlaku -->
      <div
        v-if="!bolehBatal"
        class="p-4 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-[#9A3412] text-sm"
      >
        <strong class="font-semibold text-[#0B0C0E]">Pembatalan tidak dapat dilakukan:</strong> {{ alasanTidakBoleh }}
      </div>

      <!-- Ringkasan Pemesanan -->
      <section class="bg-white p-6 rounded-2xl border border-[#E5E7EB] shadow-[0_1px_2px_rgba(11,12,14,0.04)] space-y-4">
        <div class="pb-3 border-b border-[#E5E7EB]">
          <h3 class="text-lg md:text-xl font-semibold text-[#0B0C0E]">Ringkasan Pemesanan</h3>
        </div>

        <div class="text-sm space-y-2.5">
          <div class="flex justify-between">
            <span class="text-[#565B64]">Kode Pemesanan</span>
            <span class="font-mono font-semibold text-[#0B0C0E]">{{ kartu.kode_pinjam }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-[#565B64]">Peminjam</span>
            <span class="font-medium text-[#0B0C0E]">{{ kartu.nama_peminjam }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-[#565B64]">Tanggal Mulai</span>
            <span class="font-medium font-mono tabular-nums text-[#0B0C0E]">{{ formatTanggalIndo(kartu.tanggal_pinjam) }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-[#565B64]">Total Barang</span>
            <span class="font-medium font-mono tabular-nums text-[#0B0C0E]">
              {{ (kartu.items || []).length }} jenis &middot;
              {{ (kartu.items || []).reduce((t, i) => t + (i.qty_dipinjam || 0), 0) }} unit
            </span>
          </div>
        </div>

        <!-- Daftar barang -->
        <div class="pt-3 border-t border-[#E5E7EB] space-y-1.5 text-xs">
          <div
            v-for="item in kartu.items"
            :key="item.item_id"
            class="flex justify-between text-[#565B64]"
          >
            <span>{{ item.nama }}</span>
            <span class="font-medium font-mono tabular-nums text-[#0B0C0E]">{{ item.qty_dipinjam }} unit</span>
          </div>
        </div>
      </section>

      <!-- Aksi -->
      <div class="flex justify-center">
        <TombolBesar
          varian="bahaya"
          ukuran="besar"
          class="w-full sm:w-auto sm:min-w-[260px]"
          :dinonaktifkan="!bolehBatal"
          @click="modalTerbuka = true"
        >
          Batalkan Pemesanan Ini
        </TombolBesar>
      </div>
    </div>

    <!-- Modal Konfirmasi (FR-K-12) -->
    <ModalKonfirmasi
      :terbuka="modalTerbuka"
      judul="Konfirmasi Pembatalan"
      :pesan="`Batalkan pemesanan ${kartu?.kode_pinjam}? Stok barang akan langsung dikembalikan ke katalog dan pemesanan tidak dapat dipulihkan.`"
      teks-batal="Jangan Batalkan"
      teks-konfirmasi="Ya, Batalkan Pemesanan"
      varian-konfirmasi="bahaya"
      :memuat="sedangKirim"
      @update:terbuka="modalTerbuka = $event"
      @konfirmasi="batalkan"
    />
  </div>
</template>
