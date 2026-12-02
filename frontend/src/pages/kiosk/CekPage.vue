<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { kioskApi } from '@/api'
import FormField from '@/components/FormField.vue'
import InputKode from '@/components/InputKode.vue'
import PesanGalat from '@/components/PesanGalat.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import { useKioskStore } from '@/stores/kiosk'

const router = useRouter()
const route = useRoute()
const kioskStore = useKioskStore()

const kodeInput = ref('')
const sedangMemeriksa = ref(false)
const pesanGalat = ref(route.query.perlu_kode === '1' ? 'Silakan masukkan kode peminjaman terlebih dahulu.' : '')
const terkunci = ref(false)

onMounted(() => {
  // Jika dialihkan dari pencarian beranda dengan kode
  if (route.query.kode) {
    kodeInput.value = String(route.query.kode).toUpperCase()
    periksaKode()
  } else if (kioskStore.kode) {
    // Jika sudah ada kode di store sebelumnya, gunakan sebagai isian default
    kodeInput.value = kioskStore.kode
  }
})

async function periksaKode() {
  pesanGalat.value = ''
  const kodeBersih = kodeInput.value.trim().toUpperCase()

  if (!kodeBersih) {
    pesanGalat.value = 'Silakan masukkan kode peminjaman Anda.'
    return
  }

  // Format kode harus PJM-XXXXXX (BR-17)
  if (!kodeBersih.startsWith('PJM-') || kodeBersih.length !== 10) {
    pesanGalat.value = 'Format kode peminjaman tidak valid. Gunakan format PJM-XXXXXX.'
    return
  }

  sedangMemeriksa.value = true

  try {
    const res = await kioskApi.lookupLoan({ kode: kodeBersih })
    const dataKartu = res.data?.data

    if (dataKartu) {
      kioskStore.setKartuPinjam(dataKartu)
      await router.push('/cek/kartu')
    }
  } catch (err) {
    const status = err.response?.status
    const data = err.response?.data

    if (status === 429) {
      terkunci.value = true
      pesanGalat.value = err.pesanUmum || 'Terlalu banyak percobaan gagal. Akses pencarian kode terkunci sementara demi keamanan sistem. Silakan tunggu beberapa saat.'
    } else if (status === 404) {
      // Kode salah tidak membocorkan data (FR-K-04)
      pesanGalat.value = data?.pesan || 'Kode peminjaman tidak ditemukan. Mohon periksa kembali kode pada struk atau foto bukti peminjaman Anda.'
    } else {
      pesanGalat.value = err.pesanUmum || data?.pesan || 'Gagal memeriksa kode peminjaman. Silakan coba lagi.'
    }
  } finally {
    sedangMemeriksa.value = false
  }
}
</script>

<template>
  <div class="space-y-6 max-w-2xl mx-auto py-2 md:py-4">
    <!-- Header Halaman -->
    <div class="pb-4 border-b border-[#E5E7EB]">
      <h1 class="text-2xl md:text-3xl font-semibold tracking-[-0.025em] text-[#0B0C0E]">
        Cek Peminjaman &amp; Pengembalian
      </h1>
      <p class="text-sm text-[#565B64] mt-1">
        Periksa status peminjaman, ajukan pengembalian, perpanjang, atau batalkan pemesanan
      </p>
    </div>

    <!-- Formulir Pencarian Kode -->
    <div class="bg-white p-6 md:p-8 rounded-3xl border border-[#E5E7EB] shadow-[0_1px_2px_rgba(11,12,14,0.04)] space-y-6">
      <div class="text-center space-y-2 max-w-md mx-auto">
        <div class="w-12 h-12 bg-[#E9EEFD] text-[#1F4FE0] rounded-2xl border border-[#C7D6FA] flex items-center justify-center mx-auto mb-3">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
          </svg>
        </div>
        <h2 class="text-lg md:text-xl font-semibold tracking-[-0.015em] text-[#0B0C0E]">
          Masukkan Kode Peminjaman
        </h2>
        <p class="text-xs md:text-sm text-[#565B64] leading-relaxed">
          Kode tercantum pada struk bukti peminjaman dengan format <strong class="font-mono font-semibold text-[#0B0C0E] bg-[#F3F4F6] px-1.5 py-0.5 rounded-md border border-[#E5E7EB]">PJM-XXXXXX</strong>
        </p>
      </div>

      <!-- Pesan Galat / Peringatan Terkunci -->
      <PesanGalat
        v-if="pesanGalat"
        :judul="terkunci ? 'Pencarian Terkunci' : 'Pemeriksaan Gagal'"
        :pesan="pesanGalat"
      />

      <form class="space-y-5" @submit.prevent="periksaKode">
        <FormField
          id="kode_pinjam"
          label="Kode peminjaman"
          wajib
          bantuan="Contoh: PJM-A7B8C9 (huruf besar otomatis)"
        >
          <InputKode
            id="kode_pinjam"
            v-model="kodeInput"
            placeholder="PJM-XXXXXX"
            :dinonaktifkan="sedangMemeriksa || terkunci"
            fokus-otomatis
          />
        </FormField>

        <div class="pt-2">
          <TombolBesar
            tipe="submit"
            varian="aksen"
            ukuran="besar"
            lebar-penuh
            :memuat="sedangMemeriksa"
            :dinonaktifkan="sedangMemeriksa || !kodeInput.trim() || terkunci"
          >
            Lihat Kartu Peminjaman
          </TombolBesar>
        </div>
      </form>
    </div>

    <!-- Bantuan / Petunjuk SOP -->
    <div class="bg-white p-5 rounded-2xl border border-[#E5E7EB] text-xs md:text-sm text-[#565B64] space-y-1">
      <strong class="font-semibold text-[#0B0C0E] block">Lupa atau kehilangan kode peminjaman?</strong>
      <p class="leading-relaxed">
        Silakan hubungi petugas IT yang bertugas di ruangan untuk bantuan pencarian kartu peminjaman berdasarkan identitas Anda.
      </p>
    </div>
  </div>
</template>
