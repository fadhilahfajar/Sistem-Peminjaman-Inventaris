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
const tabBantuanAktif = ref('panduan') // 'panduan' | 'lokasi' | 'kontak'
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
  <div class="min-h-screen bg-[#fafafa] font-sans text-kiosk text-zinc-900 flex flex-col">
    <!-- Header Kiosk (Sembunyi saat cetak sesuai US-03, T-39, UI-06) -->
    <header class="print:hidden border-b border-zinc-200/80 bg-white/95 px-4 md:px-6 py-3 sticky top-0 z-40 backdrop-blur-md">
      <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 md:gap-6">
        <!-- Brand Kiosk: Inventaris IT -->
        <RouterLink
          to="/"
          aria-label="Beranda"
          class="flex items-center gap-3 hover:opacity-90 transition-opacity rounded-lg py-1 px-1 -ml-1 min-h-[44px] shrink-0"
          @click="bersihkanSesi"
        >
          <div class="w-9 h-9 rounded-full bg-zinc-950 text-white font-mono font-bold flex items-center justify-center text-sm shadow-xs shrink-0">
            IT
          </div>
          <div class="leading-tight">
            <div class="text-sm md:text-base font-bold tracking-tight text-zinc-950">
              Inventaris IT
            </div>
            <div class="text-[11px] font-medium text-zinc-500 flex items-center gap-1.5">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
              <span>Layanan Mandiri Solopos</span>
            </div>
          </div>
        </RouterLink>

        <!-- Segmented Tab Desktop (>= 768px) -->
        <nav
          aria-label="Navigasi Utama Layanan"
          class="hidden md:flex items-center gap-1 p-1 rounded-2xl bg-zinc-100/90 border border-zinc-200/80 shadow-2xs text-xs"
        >
          <RouterLink
            v-for="item in menuNavigasi"
            :key="item.rute"
            :to="item.rute"
            :aria-current="apakahAktif(item.rute) ? 'page' : undefined"
            :class="[
              'inline-flex items-center gap-2 px-3.5 py-2 rounded-xl transition-all duration-150 min-h-[44px] cursor-pointer select-none active:scale-[0.98] font-semibold focus-visible:outline-2 focus-visible:outline-zinc-950',
              apakahAktif(item.rute)
                ? 'bg-white text-zinc-950 shadow-xs border border-zinc-200/90'
                : 'text-zinc-600 hover:text-zinc-950 hover:bg-zinc-200/60 border border-transparent',
            ]"
            @click="item.rute === '/' ? bersihkanSesi() : null"
          >
            <span>{{ item.nama }}</span>
            <kbd
              v-if="item.shortcut"
              class="text-[10px] font-mono px-1.5 py-0.5 rounded border border-zinc-300/80 bg-zinc-100 text-zinc-700 leading-none shadow-3xs"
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
              class="inline-flex min-h-[44px] min-w-[44px] w-11 h-11 items-center justify-center rounded-xl bg-white hover:bg-zinc-100 active:bg-zinc-200 border border-zinc-200/90 text-zinc-700 transition-all cursor-pointer shadow-2xs focus-visible:outline-2 focus-visible:outline-zinc-800 active:scale-[0.98]"
              aria-label="Menu bantuan dan opsi layanan"
              aria-haspopup="menu"
              :aria-expanded="menuTitikTigaTerbuka"
              @click.stop="menuTitikTigaTerbuka = !menuTitikTigaTerbuka"
            >
              <!-- Ikon 3 Garis Horizontal (Hamburger) -->
              <svg class="w-5 h-5 text-zinc-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
              </svg>
            </button>

            <!-- Dropdown Menu Titik 3 Mengambang (Floating Popover 4 Pilihan) -->
            <div
              v-if="menuTitikTigaTerbuka"
              class="absolute right-0 top-full mt-2 w-64 sm:w-72 rounded-2xl bg-white border border-zinc-200/95 shadow-xl p-1.5 z-50 space-y-1 animate-in fade-in duration-100"
              role="menu"
              aria-label="Menu Pilihan Kiosk"
            >
              <div class="px-2.5 py-1 text-[11px] font-semibold text-zinc-400 uppercase tracking-wider">
                Menu Layanan IT
              </div>

              <!-- Opsi 1: Panduan Layanan & FAQ -->
              <button
                type="button"
                role="menuitem"
                class="w-full flex items-center gap-2.5 px-3 py-2.5 min-h-[44px] rounded-xl text-xs font-semibold text-zinc-700 hover:text-zinc-950 hover:bg-zinc-100 transition-colors text-left cursor-pointer active:scale-[0.98]"
                @click="bukaBantuan('panduan')"
              >
                <div class="w-7 h-7 rounded-lg bg-zinc-100 border border-zinc-200 flex items-center justify-center text-zinc-700 shrink-0">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                </div>
                <div class="flex-1">
                  <div class="font-semibold text-zinc-900">Panduan Layanan & FAQ</div>
                  <div class="text-[10px] text-zinc-500 font-normal">SOP peminjaman & tanya jawab</div>
                </div>
              </button>

              <!-- Opsi 2: Lokasi & Prosedur Serah Terima -->
              <button
                type="button"
                role="menuitem"
                class="w-full flex items-center gap-2.5 px-3 py-2.5 min-h-[44px] rounded-xl text-xs font-semibold text-zinc-700 hover:text-zinc-950 hover:bg-zinc-100 transition-colors text-left cursor-pointer active:scale-[0.98]"
                @click="bukaBantuan('lokasi')"
              >
                <div class="w-7 h-7 rounded-lg bg-zinc-100 border border-zinc-200 flex items-center justify-center text-zinc-700 shrink-0">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                  </svg>
                </div>
                <div class="flex-1">
                  <div class="font-semibold text-zinc-900">Lokasi & Prosedur Serah Terima</div>
                  <div class="text-[10px] text-zinc-500 font-normal">Meja IT Lt. 2 & serah terima fisik</div>
                </div>
              </button>

              <!-- Opsi 3: Kontak Darurat Meja IT -->
              <button
                type="button"
                role="menuitem"
                class="w-full flex items-center gap-2.5 px-3 py-2.5 min-h-[44px] rounded-xl text-xs font-semibold text-zinc-700 hover:text-zinc-950 hover:bg-zinc-100 transition-colors text-left cursor-pointer active:scale-[0.98]"
                @click="bukaBantuan('kontak')"
              >
                <div class="w-7 h-7 rounded-lg bg-zinc-100 border border-zinc-200 flex items-center justify-center text-zinc-700 shrink-0">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                  </svg>
                </div>
                <div class="flex-1">
                  <div class="font-semibold text-zinc-900">Kontak Darurat Meja IT</div>
                  <div class="text-[10px] text-zinc-500 font-normal">Helpdesk, Ext. 204 & WhatsApp</div>
                </div>
              </button>

              <div class="h-px bg-zinc-100 my-1"></div>

              <!-- Opsi 4: Bersihkan Sesi Terminal -->
              <button
                type="button"
                role="menuitem"
                class="w-full flex items-center gap-2.5 px-3 py-2.5 min-h-[44px] rounded-xl text-xs font-semibold text-rose-600 hover:text-rose-700 hover:bg-rose-50 transition-colors text-left cursor-pointer active:scale-[0.98]"
                @click="mulaiUlangDariMenu"
              >
                <div class="w-7 h-7 rounded-lg bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-600 shrink-0">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                </div>
                <div class="flex-1">
                  <div class="font-semibold text-rose-700">Bersihkan Sesi Terminal</div>
                  <div class="text-[10px] text-rose-500 font-normal">Hapus sesi form & ke beranda</div>
                </div>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Navigasi Ponsel Kiosk: Grid 4 Kolom Rapi & Aksesibel (< 768px) -->
      <nav
        aria-label="Navigasi Kiosk Layar Ponsel"
        class="md:hidden mt-2.5 pt-2 border-t border-zinc-100 grid grid-cols-4 gap-1.5 max-w-6xl mx-auto"
      >
        <RouterLink
          v-for="item in menuNavigasi"
          :key="'mob-' + item.rute"
          :to="item.rute"
          :aria-current="apakahAktif(item.rute) ? 'page' : undefined"
          :class="[
            'flex flex-col items-center justify-center py-2 px-1 rounded-xl text-xs font-semibold transition-all min-h-[44px] select-none text-center cursor-pointer border active:scale-[0.98]',
            apakahAktif(item.rute)
              ? 'bg-zinc-900 text-white border-zinc-900 shadow-2xs'
              : 'bg-white text-zinc-700 hover:bg-zinc-100 border-zinc-200/80',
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
        <p class="text-lg md:text-xl font-bold text-zinc-900">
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
        class="fixed inset-0 z-50 bg-zinc-950/70 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-bantuan"
      >
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-5 shadow-2xl border border-zinc-200 animate-in fade-in zoom-in-95 duration-150 my-auto">
          <!-- Header Modal -->
          <div class="flex items-center justify-between pb-3 border-b border-zinc-100">
            <div class="flex items-center gap-2.5">
              <div class="w-8 h-8 rounded-xl bg-zinc-950 text-white flex items-center justify-center font-mono font-bold text-xs shadow-xs">
                IT
              </div>
              <div>
                <h2 id="judul-bantuan" class="text-base font-bold text-zinc-950">
                  Pusat Bantuan & Layanan IT
                </h2>
                <p class="text-[11px] text-zinc-500">Layanan Mandiri Solopos Media Group</p>
              </div>
            </div>
            <button
              type="button"
              class="p-2 rounded-xl text-zinc-400 hover:text-zinc-700 hover:bg-zinc-100 min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer transition-colors"
              aria-label="Tutup panduan bantuan"
              @click="modalBantuanTerbuka = false"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <!-- Tab Bar Navigasi Modal (3 Tab) -->
          <div class="flex items-center gap-1 p-1 rounded-xl bg-zinc-100 border border-zinc-200/80 text-xs font-semibold">
            <button
              type="button"
              :class="[
                'flex-1 py-2 px-2.5 rounded-lg text-center transition-all cursor-pointer select-none min-h-[38px]',
                tabBantuanAktif === 'panduan'
                  ? 'bg-white text-zinc-950 shadow-xs border border-zinc-200/80 font-bold'
                  : 'text-zinc-600 hover:text-zinc-950'
              ]"
              @click="tabBantuanAktif = 'panduan'"
            >
              Panduan & FAQ
            </button>
            <button
              type="button"
              :class="[
                'flex-1 py-2 px-2.5 rounded-lg text-center transition-all cursor-pointer select-none min-h-[38px]',
                tabBantuanAktif === 'lokasi'
                  ? 'bg-white text-zinc-950 shadow-xs border border-zinc-200/80 font-bold'
                  : 'text-zinc-600 hover:text-zinc-950'
              ]"
              @click="tabBantuanAktif = 'lokasi'"
            >
              Lokasi & SOP
            </button>
            <button
              type="button"
              :class="[
                'flex-1 py-2 px-2.5 rounded-lg text-center transition-all cursor-pointer select-none min-h-[38px]',
                tabBantuanAktif === 'kontak'
                  ? 'bg-white text-zinc-950 shadow-xs border border-zinc-200/80 font-bold'
                  : 'text-zinc-600 hover:text-zinc-950'
              ]"
              @click="tabBantuanAktif = 'kontak'"
            >
              Kontak Darurat
            </button>
          </div>

          <!-- Konten Tab 1: Panduan Layanan & FAQ -->
          <div v-if="tabBantuanAktif === 'panduan'" class="space-y-3 text-xs text-zinc-600 max-h-80 overflow-y-auto pr-1">
            <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-1">
              <strong class="font-bold text-zinc-900 block text-xs">1. Pengajuan Peminjaman</strong>
              <p>Pilih unit di menu Katalog, tentukan tanggal kembali, isi nama dan keperluan kerja, lalu simpan kode transaksi (PJM-XXXXXX) atau cetak struk.</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-1">
              <strong class="font-bold text-zinc-900 block text-xs">2. Cek & Perpanjangan</strong>
              <p>Gunakan menu Cek Status dengan memasukkan kode PJM. Anda dapat memantau batas kembali, mengajukan perpanjangan hari pinjam (+3 hari, maks 1x), atau membatalkan pesanan.</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-1">
              <strong class="font-bold text-zinc-900 block text-xs">3. Prosedur Pengembalian</strong>
              <p>Ajukan klaim pengembalian di Cek Status dengan mengisi rincian kondisi unit (baik/rusak/hilang), kemudian serahkan fisik perangkat ke Meja IT.</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200/80 space-y-1.5 text-amber-900">
              <strong class="font-bold block text-xs flex items-center gap-1.5">
                <svg class="w-4 h-4 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Pertanyaan Sering Diajukan (FAQ)
              </strong>
              <p class="text-[11px] leading-relaxed">
                <strong>Lupa kode transaksi?</strong> Silakan hubungi Meja IT (Ext. 204) dengan menyebutkan nama lengkap peminjam untuk verifikasi manual oleh admin.
              </p>
              <p class="text-[11px] leading-relaxed">
                <strong>Apakah perlu login akun?</strong> Kiosk IT dirancang bebas akun agar operasional peminjaman mandiri cepat dan efisien bagi seluruh staf Solopos.
              </p>
            </div>
          </div>

          <!-- Konten Tab 2: Lokasi & Prosedur Serah Terima -->
          <div v-else-if="tabBantuanAktif === 'lokasi'" class="space-y-3 text-xs text-zinc-600 max-h-80 overflow-y-auto pr-1">
            <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-1.5">
              <div class="flex items-center gap-2 text-zinc-950 font-bold text-xs">
                <svg class="w-4 h-4 text-zinc-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Lokasi Meja IT</span>
              </div>
              <p class="leading-relaxed">
                Ruang Divisi Teknologi Informasi & Infrastruktur<br>
                <strong>Gedung Solopos Media Group Lantai 2</strong> (sebelah ruang server sentral).
              </p>
            </div>

            <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-1.5">
              <div class="flex items-center gap-2 text-zinc-950 font-bold text-xs">
                <svg class="w-4 h-4 text-zinc-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Jam Layanan Meja IT</span>
              </div>
              <p class="leading-relaxed">
                <strong>Senin - Jumat:</strong> 08.00 - 17.00 WIB (Jam Kerja Reguler)<br>
                <strong>Darurat Liputan / Siaran:</strong> Standby 24/7 via kontak darurat IT.
              </p>
            </div>

            <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-1.5">
              <strong class="font-bold text-zinc-900 block text-xs">Alur Serah Terima Fisik</strong>
              <ol class="list-decimal pl-4 space-y-1 text-[11px] leading-relaxed">
                <li>Tunjukkan struk fisik atau kode PJM-XXXXXX ke petugas piket IT.</li>
                <li>Periksa kelengkapan fisik unit (charger, kabel adaptor, baterai, layar) bersama petugas sebelum meninggalkan ruangan.</li>
                <li>Saat pengembalian, pastikan petugas melakukan inspeksi fisik dan mencatat penyelesaian di sistem admin.</li>
              </ol>
            </div>
          </div>

          <!-- Konten Tab 3: Kontak Darurat Meja IT -->
          <div v-else class="space-y-3 text-xs text-zinc-600 max-h-80 overflow-y-auto pr-1">
            <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-1.5">
              <div class="flex items-center gap-2 text-zinc-950 font-bold text-xs">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                </svg>
                <span>Telepon Ekstensi Internal</span>
              </div>
              <p class="font-mono text-base font-bold text-zinc-950">Ext. 204</p>
              <p class="text-[11px] text-zinc-500">Dapat dihubungi melalui semua pesawat telepon kantor Solopos.</p>
            </div>

            <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-1.5">
              <div class="flex items-center gap-2 text-zinc-950 font-bold text-xs">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
                <span>WhatsApp Meja Bantuan IT</span>
              </div>
              <p class="font-mono text-base font-bold text-zinc-950">+62 812-3456-7890</p>
              <p class="text-[11px] text-zinc-500">Kirim pesan kendala darurat, foto kondisi unit, atau konfirmasi serah terima di luar jam kerja.</p>
            </div>

            <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-1.5">
              <div class="flex items-center gap-2 text-zinc-950 font-bold text-xs">
                <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <span>Email Dukungan Resmi</span>
              </div>
              <p class="font-mono text-xs font-semibold text-zinc-900">it-support@solopos.com</p>
              <p class="text-[11px] text-zinc-500">Tim Dukungan Teknologi & Infrastruktur Digital Solopos Media Group.</p>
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
        class="fixed inset-0 z-[60] bg-zinc-950/70 backdrop-blur-xs flex items-center justify-center p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="judul-idle"
      >
        <div class="bg-white rounded-2xl max-w-sm w-full p-6 text-center space-y-4 shadow-xl border border-zinc-200">
          <h2 id="judul-idle" class="text-xl font-bold text-zinc-900">
            Apakah Anda Masih di Sini?
          </h2>
          <p class="text-zinc-600 text-sm">
            Layar akan diatur ulang ke beranda dalam
            <span class="font-extrabold text-2xl text-zinc-950 mx-1 tabular-nums font-mono">{{ hitungMundur }}</span>
            detik untuk melindungi data Anda.
          </p>
          <div class="pt-2 flex flex-col gap-2">
            <TombolBesar varian="primer" ukuran="besar" lebar-penuh @click="aturUlang">
              Lanjutkan Penggunaan
            </TombolBesar>
            <TombolBesar varian="sekunder" ukuran="sedang" lebar-penuh @click="batalkanMundur">
              Kembali ke Beranda Sekarang
            </TombolBesar>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>
