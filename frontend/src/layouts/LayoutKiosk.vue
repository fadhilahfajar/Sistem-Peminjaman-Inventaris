<script setup>
import { onErrorCaptured, onMounted, onUnmounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import NotifikasiToast from '@/components/NotifikasiToast.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import { useIdleKiosk } from '@/composables/useIdleKiosk'
import { useKioskStore } from '@/stores/kiosk'
import { useNotifikasiStore } from '@/stores/notifikasi'

const route = useRoute()
const router = useRouter()
const kioskStore = useKioskStore()
const notifikasi = useNotifikasiStore()
const { hitungMundur, aturUlang, batalkanMundur } = useIdleKiosk()

const galatTampilan = ref(false)
const modalBantuanTerbuka = ref(false)
const tabBantuanAktif = ref('panduan') // 'panduan' | 'lokasi'
const menuTitikTigaTerbuka = ref(false)
const refMenuTitikTiga = ref(null)

const menuNavigasi = [
  { nama: 'Beranda', rute: '/', shortcut: '' },
  { nama: 'Katalog', rute: '/katalog', shortcut: '1' },
  { nama: 'Pinjam Unit', rute: '/pinjam', shortcut: '2' },
  { nama: 'Cek Status', rute: '/cek', shortcut: '3' },
]

function tanganiKeydown(e) {
  if (e.key === 'Escape') {
    if (menuTitikTigaTerbuka.value) {
      menuTitikTigaTerbuka.value = false
      return
    }
    if (modalBantuanTerbuka.value) {
      modalBantuanTerbuka.value = false
      return
    }
  }
}

function tanganiKlikDiLuar(e) {
  if (refMenuTitikTiga.value && !refMenuTitikTiga.value.contains(e.target)) {
    menuTitikTigaTerbuka.value = false
  }
}

function bukaBantuan(tab = 'panduan') {
  menuTitikTigaTerbuka.value = false
  tabBantuanAktif.value = tab
  modalBantuanTerbuka.value = true
}

function bukaBantuanDariMenu() {
  bukaBantuan('panduan')
}

function mulaiUlangDariMenu() {
  menuTitikTigaTerbuka.value = false
  kembaliKeBeranda()
}

onMounted(() => {
  window.addEventListener('keydown', tanganiKeydown)
  document.addEventListener('click', tanganiKlikDiLuar)
})

onUnmounted(() => {
  window.removeEventListener('keydown', tanganiKeydown)
  document.removeEventListener('click', tanganiKlikDiLuar)
})

// Galat render apa pun ditampilkan sebagai pesan, bukan layar putih.
onErrorCaptured(() => {
  kioskStore.resetSesi()
  notifikasi.tutup()
  galatTampilan.value = true
  return false
})

// Satu-satunya jalan umum ke beranda: header. Sesi dibersihkan seperti idle reset (FR-K-10).
function bersihkanSesi() {
  kioskStore.resetSesi()
  notifikasi.tutup()
}

function kembaliKeBeranda() {
  bersihkanSesi()
  router.replace('/')
}

function pulihkan() {
  bersihkanSesi()
  galatTampilan.value = false
  router.replace('/')
}

function apakahAktif(path) {
  if (path === '/') return route.path === '/'
  return route.path.startsWith(path)
}
</script>

<template>
  <div class="min-h-screen bg-[#F7F4EE] font-sans text-kiosk text-[#1F1B16] flex flex-col">
    <!-- Header Kiosk (Sembunyi saat cetak sesuai US-03, T-39, UI-06) -->
    <header class="print:hidden border-b border-[#E6E0D5] bg-[#F7F4EE]/92 px-4 md:px-6 py-3 sticky top-0 z-40 backdrop-blur-md">
      <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 md:gap-6">
        <!-- Brand Kiosk: Inventaris IT -->
        <RouterLink
          to="/"
          aria-label="Beranda"
          class="flex items-center gap-3 hover:opacity-90 transition-opacity duration-150 rounded-lg py-1 px-1 -ml-1 min-h-[44px] shrink-0"
          @click="bersihkanSesi"
        >
          <div class="w-9 h-9 rounded-lg bg-[#191613] text-[#E6A962] font-mono font-medium flex items-center justify-center text-xs shrink-0">
            IT
          </div>
          <div class="leading-tight">
            <div class="text-sm md:text-base font-medium text-[#1F1B16]">
              Inventaris IT
            </div>
            <div class="text-xs text-[#7B7266]">
              Layanan Mandiri Solopos
            </div>
          </div>
        </RouterLink>

        <!-- Segmented Tab Desktop (>= 768px) -->
        <nav
          aria-label="Navigasi Utama Layanan"
          class="hidden md:flex items-center gap-1 p-1 rounded-xl bg-[#EFEAE1] border border-[#E6E0D5] text-xs"
        >
          <RouterLink
            v-for="item in menuNavigasi"
            :key="item.rute"
            :to="item.rute"
            :aria-current="apakahAktif(item.rute) ? 'page' : undefined"
            :class="[
              'inline-flex items-center gap-2 px-4 py-2 rounded-lg transition-[background-color,color,border-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] min-h-[40px] cursor-pointer select-none font-medium focus-visible:outline-2 focus-visible:outline-[#A35A18]',
              apakahAktif(item.rute)
                ? 'bg-[#FDFBF7] text-[#1F1B16] shadow-[0_1px_2px_rgba(31,27,22,0.06)] border border-[#E6E0D5]'
                : 'text-[#5E554A] hover:text-[#1F1B16] hover:bg-[#FDFBF7]/60 border border-transparent',
            ]"
            @click="item.rute === '/' ? bersihkanSesi() : null"
          >
            <span>{{ item.nama }}</span>
            <kbd
              v-if="item.shortcut"
              class="text-[11px] font-mono px-1.5 py-0.5 rounded border border-[#D6CEC1] bg-[#F7F4EE] text-[#7B7266] leading-none"
            >
              {{ item.shortcut }}
            </kbd>
          </RouterLink>
        </nav>

        <!-- Sisi Kanan: Tombol Menu 3 Garis (Bantuan & Opsi Layanan Kiosk) -->
        <div class="flex items-center gap-2 shrink-0">
          <div ref="refMenuTitikTiga" class="relative">
            <button
              type="button"
              class="inline-flex min-h-[44px] min-w-[44px] w-11 h-11 items-center justify-center rounded-xl bg-[#FDFBF7] hover:bg-[#F3EFE7] active:bg-[#EFEAE1] border border-[#E6E0D5] hover:border-[#D6CEC1] text-[#1F1B16] transition-[background-color,border-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[#A35A18]"
              aria-label="Menu bantuan dan opsi layanan"
              aria-haspopup="menu"
              :aria-expanded="menuTitikTigaTerbuka"
              @click.stop="menuTitikTigaTerbuka = !menuTitikTigaTerbuka"
            >
              <!-- Ikon 3 Garis Horizontal (Hamburger) -->
              <svg class="w-4 h-4 text-[#1F1B16]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16" />
              </svg>
            </button>

            <!-- Dropdown Menu Mengambang -->
            <div
              v-if="menuTitikTigaTerbuka"
              class="absolute right-0 top-full mt-2 w-64 sm:w-72 rounded-2xl bg-[#FDFBF7] border border-[#E6E0D5] shadow-[0_8px_24px_rgba(31,27,22,0.08)] p-2 z-50 space-y-1"
              role="menu"
              aria-label="Menu Pilihan Kiosk"
            >
              <div class="px-3 py-1 text-xs font-medium text-[#7B7266]">
                Menu layanan
              </div>

              <!-- Opsi 1: Panduan Layanan & FAQ -->
              <button
                type="button"
                role="menuitem"
                class="w-full flex items-center gap-3 px-3 py-2 min-h-[44px] rounded-xl text-xs font-medium text-[#1F1B16] hover:bg-[#F3EFE7] transition-colors duration-150 text-left cursor-pointer"
                @click="bukaBantuan('panduan')"
              >
                <div class="w-8 h-8 rounded-lg bg-[#EFEAE1] border border-[#E6E0D5] flex items-center justify-center text-[#5E554A] shrink-0">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                </div>
                <div class="flex-1">
                  <div class="font-medium text-[#1F1B16]">Panduan &amp; FAQ</div>
                  <div class="text-xs text-[#7B7266] font-normal">Tata cara peminjaman &amp; pengembalian</div>
                </div>
              </button>

              <!-- Opsi 2: Lokasi & Prosedur Serah Terima -->
              <button
                type="button"
                role="menuitem"
                class="w-full flex items-center gap-3 px-3 py-2 min-h-[44px] rounded-xl text-xs font-medium text-[#1F1B16] hover:bg-[#F3EFE7] transition-colors duration-150 text-left cursor-pointer"
                @click="bukaBantuan('lokasi')"
              >
                <div class="w-8 h-8 rounded-lg bg-[#EFEAE1] border border-[#E6E0D5] flex items-center justify-center text-[#5E554A] shrink-0">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                  </svg>
                </div>
                <div class="flex-1">
                  <div class="font-medium text-[#1F1B16]">Lokasi Serah Terima</div>
                  <div class="text-xs text-[#7B7266] font-normal">Meja IT Lt. 2 &amp; verifikasi fisik</div>
                </div>
              </button>

              <div class="h-px bg-[#E6E0D5] my-1"></div>

              <!-- Opsi 3: Mulai Ulang Sesi -->
              <button
                type="button"
                role="menuitem"
                class="w-full flex items-center gap-3 px-3 py-2 min-h-[44px] rounded-xl text-xs font-medium text-[#B9382C] hover:bg-[#FDF1EF] transition-colors duration-150 text-left cursor-pointer"
                @click="mulaiUlangDariMenu"
              >
                <div class="w-8 h-8 rounded-lg bg-[#FDF1EF] border border-[#F2CFCB] flex items-center justify-center text-[#B9382C] shrink-0">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                </div>
                <div class="flex-1">
                  <div class="font-medium text-[#B9382C]">Mulai Ulang Sesi</div>
                  <div class="text-xs text-[#9C4A42] font-normal">Hapus form &amp; kembali ke beranda</div>
                </div>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Navigasi Ponsel Kiosk: Grid 4 Kolom Rapi & Aksesibel (< 768px) -->
      <nav
        aria-label="Navigasi Kiosk Layar Ponsel"
        class="md:hidden mt-3 pt-3 border-t border-[#E6E0D5] grid grid-cols-4 gap-2 max-w-6xl mx-auto"
      >
        <RouterLink
          v-for="item in menuNavigasi"
          :key="'mob-' + item.rute"
          :to="item.rute"
          :aria-current="apakahAktif(item.rute) ? 'page' : undefined"
          :class="[
            'flex flex-col items-center justify-center py-2 px-1 rounded-xl text-xs font-medium transition-[background-color,border-color,color,transform] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] min-h-[44px] select-none text-center cursor-pointer border active:scale-[0.98]',
            apakahAktif(item.rute)
              ? 'bg-[#191613] text-[#FDFBF7] border-[#191613]'
              : 'bg-[#FDFBF7] text-[#5E554A] hover:bg-[#F3EFE7] border-[#E6E0D5]',
          ]"
          @click="item.rute === '/' ? bersihkanSesi() : null"
        >
          <span class="truncate w-full">{{ item.nama }}</span>
        </RouterLink>
      </nav>
    </header>

    <!-- Konten Utama Kiosk -->
    <main class="mx-auto w-full max-w-6xl flex-1 p-4 md:p-6 print:p-0 print:max-w-none">
      <div v-if="galatTampilan" class="max-w-lg mx-auto py-12 text-center space-y-5">
        <p class="text-lg md:text-xl font-medium text-[#1F1B16]">
          Terjadi kesalahan. Kembali ke beranda.
        </p>
        <TombolBesar varian="primer" ukuran="besar" @click="pulihkan">
          Kembali ke Beranda
        </TombolBesar>
      </div>
      <RouterView v-else />
    </main>

    <!-- Satu toast global kiosk -->
    <NotifikasiToast
      v-model:terbuka="notifikasi.terbuka"
      :pesan="notifikasi.pesan"
      :tipe="notifikasi.tipe"
    />

    <!-- Overlay Modal Petunjuk Bantuan Mandiri & Info Layanan IT -->
    <Teleport to="body">
      <div
        v-if="modalBantuanTerbuka"
        class="fixed inset-0 z-50 bg-[#191613]/65 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-bantuan"
      >
        <div class="bg-[#FDFBF7] rounded-[20px] max-w-lg w-full p-6 space-y-5 shadow-[0_12px_36px_rgba(25,22,19,0.18)] border border-[#E6E0D5] my-auto">
          <!-- Header Modal -->
          <div class="flex items-center justify-between pb-4 border-b border-[#E6E0D5]">
            <div class="flex items-center gap-3">
              <div class="w-8 h-8 rounded-lg bg-[#191613] text-[#E6A962] flex items-center justify-center font-mono font-medium text-xs">
                IT
              </div>
              <div>
                <h2 id="judul-bantuan" class="text-base font-medium text-[#1F1B16]">
                  Pusat Bantuan &amp; Layanan IT
                </h2>
                <p class="text-xs text-[#7B7266]">Layanan Mandiri Solopos Media Group</p>
              </div>
            </div>
            <button
              type="button"
              class="p-2 rounded-xl text-[#7B7266] hover:text-[#1F1B16] hover:bg-[#F3EFE7] min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer transition-colors duration-150"
              aria-label="Tutup panduan bantuan"
              @click="modalBantuanTerbuka = false"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <!-- Tab Bar Navigasi Modal (2 Tab) -->
          <div class="flex items-center gap-1 p-1 rounded-xl bg-[#EFEAE1] border border-[#E6E0D5] text-xs font-medium">
            <button
              type="button"
              :class="[
                'flex-1 py-2 px-3 rounded-lg text-center transition-[background-color,color] duration-150 cursor-pointer select-none min-h-[36px]',
                tabBantuanAktif === 'panduan'
                  ? 'bg-[#FDFBF7] text-[#1F1B16] shadow-[0_1px_2px_rgba(31,27,22,0.06)] border border-[#E6E0D5]'
                  : 'text-[#5E554A] hover:text-[#1F1B16]'
              ]"
              @click="tabBantuanAktif = 'panduan'"
            >
              Panduan &amp; FAQ
            </button>
            <button
              type="button"
              :class="[
                'flex-1 py-2 px-3 rounded-lg text-center transition-[background-color,color] duration-150 cursor-pointer select-none min-h-[36px]',
                tabBantuanAktif === 'lokasi'
                  ? 'bg-[#FDFBF7] text-[#1F1B16] shadow-[0_1px_2px_rgba(31,27,22,0.06)] border border-[#E6E0D5]'
                  : 'text-[#5E554A] hover:text-[#1F1B16]'
              ]"
              @click="tabBantuanAktif = 'lokasi'"
            >
              Lokasi &amp; SOP
            </button>
          </div>

          <!-- Konten Tab 1: Panduan Layanan & FAQ -->
          <div v-if="tabBantuanAktif === 'panduan'" class="space-y-3 text-xs text-[#5E554A] max-h-80 overflow-y-auto pr-1">
            <div class="p-4 rounded-xl bg-[#F7F4EE] border border-[#E6E0D5] space-y-1">
              <strong class="font-medium text-[#1F1B16] block text-xs">1. Pengajuan Peminjaman</strong>
              <p class="leading-relaxed">Pilih unit di menu Katalog, tentukan tanggal kembali, isi nama dan keperluan kerja, lalu simpan kode transaksi (PJM-XXXXXX) atau cetak struk.</p>
            </div>
            <div class="p-4 rounded-xl bg-[#F7F4EE] border border-[#E6E0D5] space-y-1">
              <strong class="font-medium text-[#1F1B16] block text-xs">2. Cek &amp; Perpanjangan</strong>
              <p class="leading-relaxed">Gunakan menu Cek Status dengan memasukkan kode PJM. Anda dapat memantau batas kembali, mengajukan perpanjangan hari pinjam (+3 hari, maks 1x), atau membatalkan pesanan.</p>
            </div>
            <div class="p-4 rounded-xl bg-[#F7F4EE] border border-[#E6E0D5] space-y-1">
              <strong class="font-medium text-[#1F1B16] block text-xs">3. Prosedur Pengembalian</strong>
              <p class="leading-relaxed">Ajukan klaim pengembalian di Cek Status dengan mengisi rincian kondisi unit (baik/rusak/hilang), kemudian serahkan fisik perangkat ke Meja IT.</p>
            </div>
            <div class="p-4 rounded-xl bg-[#F7F4EE] border border-[#E6E0D5] space-y-2 text-[#1F1B16]">
              <strong class="font-medium block text-xs flex items-center gap-2 text-[#1F1B16]">
                <svg class="w-4 h-4 text-[#A35A18]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Pertanyaan yang sering diajukan
              </strong>
              <p class="text-xs text-[#5E554A] leading-relaxed">
                <strong class="font-medium text-[#1F1B16]">Lupa kode transaksi?</strong> Datang langsung ke Meja IT dengan menyebutkan nama lengkap peminjam untuk dibantu verifikasi manual oleh petugas.
              </p>
              <p class="text-xs text-[#5E554A] leading-relaxed">
                <strong class="font-medium text-[#1F1B16]">Apakah perlu akun?</strong> Kiosk IT dirancang bebas akun agar peminjaman mandiri cepat dan mudah bagi seluruh staf Solopos.
              </p>
            </div>
          </div>

          <!-- Konten Tab 2: Lokasi & Prosedur Serah Terima -->
          <div v-else class="space-y-3 text-xs text-[#5E554A] max-h-80 overflow-y-auto pr-1">
            <div class="p-4 rounded-xl bg-[#F7F4EE] border border-[#E6E0D5] space-y-1.5">
              <div class="flex items-center gap-2 text-[#1F1B16] font-medium text-xs">
                <svg class="w-4 h-4 text-[#7B7266]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Lokasi Meja IT</span>
              </div>
              <p class="leading-relaxed">
                Ruang Divisi Teknologi Informasi &amp; Infrastruktur<br>
                <strong class="font-medium text-[#1F1B16]">Gedung Solopos Media Group Lantai 2</strong> (sebelah ruang server sentral).
              </p>
            </div>

            <div class="p-4 rounded-xl bg-[#F7F4EE] border border-[#E6E0D5] space-y-1.5">
              <div class="flex items-center gap-2 text-[#1F1B16] font-medium text-xs">
                <svg class="w-4 h-4 text-[#7B7266]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Jam Layanan Meja IT</span>
              </div>
              <p class="leading-relaxed">
                <strong class="font-medium text-[#1F1B16]">Senin - Jumat:</strong> 08.00 - 17.00 WIB (Jam Kerja Reguler)
              </p>
            </div>

            <div class="p-4 rounded-xl bg-[#F7F4EE] border border-[#E6E0D5] space-y-1.5">
              <strong class="font-medium text-[#1F1B16] block text-xs">Alur Serah Terima Fisik</strong>
              <ol class="list-decimal pl-4 space-y-1 text-xs leading-relaxed">
                <li>Tunjukkan struk fisik atau kode PJM-XXXXXX ke petugas piket IT.</li>
                <li>Periksa kelengkapan fisik unit (charger, kabel adaptor, baterai, layar) bersama petugas sebelum meninggalkan ruangan.</li>
                <li>Saat pengembalian, pastikan petugas melakukan inspeksi fisik dan mencatat penyelesaian di sistem admin.</li>
              </ol>
            </div>
          </div>

          <!-- Tombol Tutup Modal -->
          <div class="pt-1">
            <TombolBesar varian="primer" ukuran="sedang" lebar-penuh @click="modalBantuanTerbuka = false">
              Tutup Pusat Bantuan
            </TombolBesar>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Overlay Hitung Mundur Auto-Reset (FR-K-10) -->
    <Teleport to="body">
      <div
        v-if="hitungMundur !== null"
        class="fixed inset-0 z-[60] bg-[#191613]/65 backdrop-blur-xs flex items-center justify-center p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-idle"
      >
        <div class="bg-[#FDFBF7] rounded-2xl max-w-sm w-full p-6 text-center space-y-4 shadow-[0_12px_36px_rgba(25,22,19,0.18)] border border-[#E6E0D5]">
          <h2 id="judul-idle" class="text-lg font-medium text-[#1F1B16]">
            Sesi Tidak Aktif
          </h2>
          <p class="text-[#5E554A] text-xs leading-relaxed">
            Layar akan kembali ke beranda dalam
            <span class="font-medium text-xl text-[#A35A18] mx-1 tabular-nums font-mono">{{ hitungMundur }}</span>
            detik bila tidak ada aktivitas lanjutan.
          </p>
          <div class="pt-2 flex flex-col gap-2">
            <TombolBesar varian="primer" ukuran="sedang" lebar-penuh @click="aturUlang">
              Lanjutkan Sesi
            </TombolBesar>
            <TombolBesar varian="sekunder" ukuran="sedang" lebar-penuh @click="batalkanMundur">
              Kembali ke Beranda
            </TombolBesar>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>
