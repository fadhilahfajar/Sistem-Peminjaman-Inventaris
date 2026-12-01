<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
  judul: {
    type: String,
    default: 'BUKTI PEMINJAMAN INVENTARIS',
  },
  kode: {
    type: String,
    required: true,
  },
  labelKode: {
    type: String,
    default: 'KODE PEMINJAMAN',
  },
  namaPeminjam: {
    type: String,
    default: '',
  },
  divisi: {
    type: String,
    default: '',
  },
  tipePeminjam: {
    type: String,
    default: '',
  },
  keperluan: {
    type: String,
    default: '',
  },
  tanggalPinjam: {
    type: String,
    default: '',
  },
  batasKembali: {
    type: String,
    default: '',
  },
  items: {
    type: Array,
    default: () => [],
  },
  pemesanan: {
    type: Boolean,
    default: false,
  },
  catatan: {
    type: String,
    default: '',
  },
  barisTambahan: {
    type: Array,
    default: () => [],
  },
  waktuCetak: {
    type: String,
    default: '',
  },
  petunjukKembali: {
    type: String,
    default: '',
  },
})

const baruMenyalin = ref(false)

const teksPetunjuk = computed(() => {
  if (props.petunjukKembali) return props.petunjukKembali
  if (props.pemesanan) {
    return '1. Tunjukkan kode ini ke petugas IT pada tanggal mulai pemesanan untuk mengambil barang.\n2. Ajukan klaim di menu Kiosk "Cek atau Kembalikan" sebelum menyerahkan barang kembali ke petugas.'
  }
  return '1. Bawa dan serahkan barang inventaris langsung ke petugas IT sebelum atau pada batas waktu kembali.\n2. Ajukan klaim mandiri di menu "Cek atau Kembalikan" pada kiosk untuk mencatat penyerahan barang.'
})

async function salinKode() {
  try {
    await navigator.clipboard.writeText(props.kode)
    baruMenyalin.value = true
    setTimeout(() => {
      baruMenyalin.value = false
    }, 2000)
  } catch {
    // Clipboard API tidak didukung atau dicegah
  }
}

function cetak() {
  window.print()
}
</script>

<template>
  <div class="struk-cetak-wrapper w-full max-w-lg mx-auto bg-[#FDFBF7] border border-[#E6E0D5] rounded-2xl p-6 shadow-[0_1px_2px_rgba(31,27,22,0.03)] print:border-none print:shadow-none print:p-0 print:max-w-none print:bg-white">
    <!-- Tombol Aksi di Layar (Sembunyi saat cetak) -->
    <div class="print:hidden flex items-center justify-end gap-2 mb-4">
      <button
        type="button"
        class="min-h-[44px] px-4 py-2 bg-[#F7F4EE] hover:bg-[#EFEAE1] text-[#1F1B16] text-xs md:text-sm font-medium rounded-xl flex items-center gap-2 cursor-pointer transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.99] border border-[#E6E0D5] focus-visible:outline-2 focus-visible:outline-[#A35A18]"
        @click="salinKode"
      >
        <svg class="w-4 h-4 text-[#5E554A]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
        </svg>
        <span>{{ baruMenyalin ? 'Kode Tersalin' : 'Salin Kode' }}</span>
      </button>

      <button
        type="button"
        class="min-h-[44px] px-4 py-2 bg-[#191613] hover:bg-[#2A2520] text-[#FDFBF7] text-xs md:text-sm font-medium rounded-xl flex items-center gap-2 cursor-pointer transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-[#A35A18]"
        @click="cetak"
      >
        <svg class="w-4 h-4 text-[#E6A962]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
        </svg>
        <span>Cetak Struk</span>
      </button>
    </div>

    <!-- Area Struk Cetak Fisik -->
    <div class="struk-kertas border-t-4 border-[#191613] pt-4 font-mono text-[#1F1B16] print:text-black">
      <!-- Kop Struk -->
      <div class="text-center pb-4 border-b border-dashed border-[#D6CEC1] print:border-black">
        <h2 class="text-base font-semibold tracking-wide">
          {{ judul }}
        </h2>
        <p class="text-xs text-[#5E554A] print:text-black mt-0.5">
          Tim IT Inventaris
        </p>
        <p class="text-[11px] text-[#7B7266] print:text-black mt-0.5">
          Sistem Peminjaman Mandiri (Kiosk)
        </p>
      </div>

      <!-- Kode Transaksi Utama (Besar & Tegas) -->
      <div class="py-4 px-4 text-center border border-dashed border-[#D6CEC1] print:border-black bg-[#F7F4EE] print:bg-transparent rounded-xl my-4">
        <span class="text-[11px] text-[#5E554A] print:text-black font-medium block font-mono">
          {{ labelKode || (pemesanan ? 'Kode Pemesanan' : 'Kode Peminjaman') }}
        </span>
        <span class="text-3xl md:text-4xl font-semibold tracking-wider text-[#1F1B16] print:text-black block my-1.5 tabular-nums">
          {{ kode }}
        </span>
        <span class="text-[11px] text-[#5E554A] print:text-black block font-sans">
          Simpan atau foto kode ini untuk pengambilan dan pengembalian
        </span>
      </div>

      <!-- Detail Peminjam -->
      <div class="text-xs space-y-2 py-3 border-b border-dashed border-[#D6CEC1] print:border-black">
        <div v-if="namaPeminjam" class="flex justify-between items-start gap-2">
          <span class="text-[#5E554A] print:text-black shrink-0">Peminjam:</span>
          <span class="font-medium text-right break-words">{{ namaPeminjam }}</span>
        </div>
        <div v-if="divisi" class="flex justify-between items-start gap-2">
          <span class="text-[#5E554A] print:text-black shrink-0">Divisi:</span>
          <span class="font-medium text-right">{{ divisi }}</span>
        </div>
        <div v-if="tipePeminjam" class="flex justify-between items-start gap-2">
          <span class="text-[#5E554A] print:text-black shrink-0">Tipe:</span>
          <span class="font-medium text-right capitalize">{{ tipePeminjam }}</span>
        </div>
        <div v-if="keperluan" class="flex justify-between items-start gap-2">
          <span class="text-[#5E554A] print:text-black shrink-0">Keperluan:</span>
          <span class="font-medium text-right break-words">{{ keperluan }}</span>
        </div>

        <!-- Tanggal Pinjam dengan Penanda PEMESANAN bila masa depan (FR-K-03) -->
        <div v-if="tanggalPinjam" class="flex justify-between items-start gap-2">
          <span class="text-[#5E554A] print:text-black shrink-0">Tgl Mulai:</span>
          <span class="font-medium text-right tabular-nums">
            {{ tanggalPinjam }}
            <span
              v-if="pemesanan"
              class="ml-1 inline-block px-1.5 py-0.5 bg-[#F5F1F8] text-[#66487D] print:bg-transparent print:text-black print:border print:border-black rounded text-[10px] font-medium"
            >
              [PEMESANAN]
            </span>
          </span>
        </div>

        <div v-if="batasKembali" class="flex justify-between items-start gap-2">
          <span class="text-[#5E554A] print:text-black shrink-0">Batas Kembali:</span>
          <span class="font-medium text-right tabular-nums">{{ batasKembali }}</span>
        </div>
        <div
          v-for="b in barisTambahan"
          :key="b.label"
          class="flex justify-between items-start gap-2"
        >
          <span class="text-[#5E554A] print:text-black shrink-0">{{ b.label }}:</span>
          <span class="font-medium text-right">{{ b.nilai }}</span>
        </div>
      </div>

      <!-- Daftar Barang -->
      <div v-if="items && items.length > 0" class="py-3 border-b border-dashed border-[#D6CEC1] print:border-black">
        <div class="text-xs font-medium mb-2 text-[#5E554A] print:text-black flex justify-between">
          <span>Barang</span>
          <span>Jumlah</span>
        </div>
        <div class="space-y-1.5 text-xs">
          <div
            v-for="(item, idx) in items"
            :key="idx"
            class="flex justify-between items-baseline gap-2"
          >
            <span class="truncate pr-2">{{ item.nama || item.item_nama || `Barang #${item.item_id}` }}</span>
            <span class="font-medium tabular-nums shrink-0">{{ item.qty || item.qty_dipinjam }} unit</span>
          </div>
        </div>
      </div>

      <!-- Catatan bila ada -->
      <div v-if="catatan" class="py-3 text-xs border-b border-dashed border-[#D6CEC1] print:border-black">
        <span class="text-[#5E554A] print:text-black block mb-0.5 font-medium">Catatan:</span>
        <p class="text-[#1F1B16] print:text-black whitespace-pre-line font-sans">{{ catatan }}</p>
      </div>

      <!-- Petunjuk Mengembalikan (FR-K-03) -->
      <div class="py-3 border-b border-dashed border-[#D6CEC1] print:border-black text-xs space-y-1">
        <span class="font-medium text-[#1F1B16] print:text-black block">
          Petunjuk Pengembalian:
        </span>
        <p class="text-[#5E554A] print:text-black text-[11px] leading-relaxed whitespace-pre-line font-sans">
          {{ teksPetunjuk }}
        </p>
      </div>

      <!-- Footer Struk & Waktu Cetak -->
      <div class="pt-3 text-center text-[11px] text-[#5E554A] print:text-black space-y-1 font-sans">
        <p class="font-medium">Simpan bukti ini sebagai tanda terima sah</p>
        <p v-if="waktuCetak" class="font-mono tabular-nums text-[10px]">Dicetak: {{ waktuCetak }}</p>
      </div>
    </div>
  </div>
</template>

<style>
@media print {
  /* Sembunyikan elemen latar belakang, navbar, layout luar sesuai T-39 & UI-06 */
  html, body {
    background: #fff !important;
    color: #000 !important;
    margin: 0 !important;
    padding: 0 !important;
  }

  body * {
    visibility: hidden;
  }

  .struk-cetak-wrapper,
  .struk-cetak-wrapper * {
    visibility: visible;
  }

  .struk-cetak-wrapper {
    position: absolute;
    left: 0;
    top: 0;
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 8mm !important;
    border: none !important;
    box-shadow: none !important;
  }

  .struk-kertas {
    border-top-width: 2px !important;
    border-color: #000 !important;
  }
}
</style>
