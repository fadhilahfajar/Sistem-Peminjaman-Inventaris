<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useSesiStore } from '@/stores/sesi'

const emit = defineEmits(['navigasi'])

const route = useRoute()
const sesi = useSesiStore()

const KUNCI_STORAGE_SIDEBAR = 'inventaris_sidebar_grup_terbuka'

// Definisi Struktur Menu Panel Admin (5 Level Teratas: Dasbor, Peminjaman, Inventaris, Master Data, Sistem)
const MENU_ADMIN = [
  {
    tipe: 'link',
    label: 'Dasbor',
    path: '/admin',
    tepat: true,
    ikon: 'dasbor',
  },
  {
    tipe: 'grup',
    judul: 'Peminjaman',
    id: 'peminjaman',
    ikon: 'peminjaman',
    kunciLencanaAgregat: 'verifikasi',
    item: [
      {
        label: 'Daftar Peminjaman',
        path: '/admin/peminjaman',
        ikon: 'peminjaman',
      },
      {
        label: 'Antrean Verifikasi',
        path: '/admin/verifikasi',
        lencana: 'verifikasi',
        ikon: 'verifikasi',
      },
    ],
  },
  {
    tipe: 'grup',
    judul: 'Inventaris',
    id: 'inventaris',
    ikon: 'barang',
    kunciLencanaAgregat: 'perbaikan',
    item: [
      {
        label: 'Daftar Barang',
        path: '/admin/barang',
        ikon: 'barang',
      },
      {
        label: 'Stok Rusak',
        path: '/admin/stok-rusak',
        lencana: 'perbaikan',
        ikon: 'stok-rusak',
      },
    ],
  },
  {
    tipe: 'grup',
    judul: 'Master Data',
    id: 'master-data',
    ikon: 'kategori',
    item: [
      {
        label: 'Kategori',
        path: '/admin/kategori',
        ikon: 'kategori',
      },
      {
        label: 'Divisi',
        path: '/admin/divisi',
        ikon: 'divisi',
      },
    ],
  },
  {
    tipe: 'grup',
    judul: 'Sistem',
    id: 'sistem',
    ikon: 'pengaturan',
    item: [
      {
        label: 'Laporan',
        path: '/admin/laporan',
        ikon: 'laporan',
      },
      {
        label: 'Pengaturan',
        path: '/admin/pengaturan',
        ikon: 'pengaturan',
      },
      {
        label: 'Akun Admin',
        path: '/admin/akun',
        ikon: 'akun',
      },
      {
        label: 'Jejak Audit',
        path: '/admin/audit',
        ikon: 'audit',
      },
    ],
  },
]

// State akordeon grup yang terbuka (bisa dibuka bersamaan secara mandiri)
const grupTerbuka = ref({
  Peminjaman: true,
  Inventaris: true,
  'Master Data': false,
  Sistem: false,
})

function muatStatusTersimpan() {
  try {
    const raw = localStorage.getItem(KUNCI_STORAGE_SIDEBAR)
    if (raw) {
      const data = JSON.parse(raw)
      if (typeof data === 'object' && data !== null) {
        grupTerbuka.value = { ...grupTerbuka.value, ...data }
      }
    }
  } catch {
    // Abaikan jika localStorage tidak dapat diakses
  }
}

function simpanStatusKeStorage() {
  try {
    localStorage.setItem(KUNCI_STORAGE_SIDEBAR, JSON.stringify(grupTerbuka.value))
  } catch {
    // Abaikan kegagalan penulisan
  }
}

function toggleGrup(judul) {
  grupTerbuka.value[judul] = !grupTerbuka.value[judul]
  simpanStatusKeStorage()
}

function apakahAktif(path, tepat = false) {
  if (tepat) return route.path === path
  return route.path === path || route.path.startsWith(`${path}/`)
}

function apakahGrupMemilikiRuteAktif(grup) {
  if (!grup.item) return false
  return grup.item.some((it) => apakahAktif(it.path, it.tepat))
}

// Buka otomatis grup yang memuat halaman yang sedang aktif agar konteks pengguna tidak hilang
function sinkronkanGrupAktif() {
  for (const menu of MENU_ADMIN) {
    if (menu.tipe === 'grup' && apakahGrupMemilikiRuteAktif(menu)) {
      grupTerbuka.value[menu.judul] = true
    }
  }
}

watch(
  () => route.path,
  () => {
    sinkronkanGrupAktif()
  },
  { immediate: true },
)

onMounted(() => {
  muatStatusTersimpan()
  sinkronkanGrupAktif()
})

const jumlahLencana = computed(() => {
  const r = sesi.ringkasan
  return {
    verifikasi: r?.antrean_verifikasi ?? 0,
    perbaikan: r?.antrean_perbaikan ?? 0,
  }
})
</script>

<template>
  <nav aria-label="Navigasi admin" class="space-y-1.5 text-sm font-sans select-none">
    <div
      v-for="menu in MENU_ADMIN"
      :key="menu.path || menu.id"
      class="space-y-1"
    >
      <!-- Kasus 1: Tautan Menu Utama Langsung (Dasbor) -->
      <RouterLink
        v-if="menu.tipe === 'link'"
        :to="menu.path"
        :class="[
          'flex items-center justify-between gap-3 rounded-xl px-3 py-2 min-h-[40px] text-xs md:text-sm font-medium transition-[background-color,color,border-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] group select-none border focus-visible:outline-2 focus-visible:outline-[#8DAEFF]',
          apakahAktif(menu.path, menu.tepat)
            ? 'bg-[#1F4FE0] text-white border-[#1F4FE0]'
            : 'text-[#9CA3AF] border-transparent hover:bg-[#14161A] hover:text-white',
        ]"
        @click="emit('navigasi')"
      >
        <div class="flex items-center gap-3 min-w-0">
          <span
            class="shrink-0 transition-colors duration-150"
            :class="apakahAktif(menu.path, menu.tepat) ? 'text-white' : 'text-[#6B7280] group-hover:text-[#E5E7EB]'"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
          </span>
          <span class="truncate">{{ menu.label }}</span>
        </div>
      </RouterLink>

      <!-- Kasus 2: Menu Grup Lipat / Collapsible Accordion -->
      <div v-else-if="menu.tipe === 'grup'" class="space-y-1">
        <!-- Tombol Header Grup Akordeon -->
        <button
          type="button"
          :aria-expanded="grupTerbuka[menu.judul]"
          :aria-controls="'submenu-' + menu.id"
          class="w-full flex items-center justify-between gap-3 rounded-xl px-3 py-2 min-h-[40px] text-xs md:text-sm font-medium transition-[background-color,color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] group cursor-pointer hover:bg-[#14161A] hover:text-white focus-visible:outline-2 focus-visible:outline-[#8DAEFF]"
          :class="apakahGrupMemilikiRuteAktif(menu) ? 'text-white' : 'text-[#D1D5DB]'"
          @click="toggleGrup(menu.judul)"
        >
          <div class="flex items-center gap-3 min-w-0">
            <!-- Ikon Grup Tingkat Atas -->
            <span
              class="shrink-0 transition-colors duration-150"
              :class="apakahGrupMemilikiRuteAktif(menu) ? 'text-[#8DAEFF]' : 'text-[#6B7280] group-hover:text-[#E5E7EB]'"
            >
              <svg v-if="menu.ikon === 'peminjaman'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
              </svg>
              <svg v-else-if="menu.ikon === 'barang'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
              </svg>
              <svg v-else-if="menu.ikon === 'kategori'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
              </svg>
              <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
            </span>
            <span class="truncate">{{ menu.judul }}</span>
          </div>

          <div class="flex items-center gap-2">
            <!-- Smart Aggregate Counter: sinyal oranye presisi -->
            <span
              v-if="!grupTerbuka[menu.judul] && menu.kunciLencanaAgregat && jumlahLencana[menu.kunciLencanaAgregat] > 0"
              class="inline-flex items-center justify-center min-w-[20px] px-1.5 py-0.5 rounded-full text-xs font-mono font-semibold bg-[#FF6B1A]/18 text-[#FF9457] border border-[#FF6B1A]/35 tabular-nums shrink-0 leading-none"
              :aria-label="`Terdapat ${jumlahLencana[menu.kunciLencanaAgregat]} antrean menunggu verifikasi atau perbaikan`"
            >
              {{ jumlahLencana[menu.kunciLencanaAgregat] > 99 ? '99+' : jumlahLencana[menu.kunciLencanaAgregat] }}
            </span>

            <!-- Indikator Chevron Akordeon -->
            <svg
              class="w-4 h-4 text-[#6B7280] transition-transform duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] shrink-0"
              :class="{ 'rotate-180 text-[#E5E7EB]': grupTerbuka[menu.judul] }"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
              aria-hidden="true"
            >
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 9l-7 7-7-7" />
            </svg>
          </div>
        </button>

        <!-- Daftar Submenu Turunan (Dengan Garis Panduan Indentasi) -->
        <div
          v-show="grupTerbuka[menu.judul]"
          :id="'submenu-' + menu.id"
          class="border-l border-[#23262D] ml-4 pl-3 space-y-1 py-0.5"
        >
          <RouterLink
            v-for="item in menu.item"
            :key="item.path"
            :to="item.path"
            :class="[
              'flex items-center justify-between gap-3 rounded-lg px-3 py-2 min-h-[36px] text-xs font-medium transition-[background-color,color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] group select-none focus-visible:outline-2 focus-visible:outline-[#8DAEFF]',
              apakahAktif(item.path, item.tepat)
                ? 'bg-[#1F4FE0] text-white'
                : 'text-[#9CA3AF] hover:bg-[#14161A] hover:text-white',
            ]"
            @click="emit('navigasi')"
          >
            <div class="flex items-center gap-2.5 min-w-0">
              <!-- Ikon Submenu Detail -->
              <span
                class="shrink-0 transition-colors duration-150"
                :class="apakahAktif(item.path, item.tepat) ? 'text-white' : 'text-[#6B7280] group-hover:text-[#E5E7EB]'"
              >
                <svg v-if="item.ikon === 'peminjaman'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <svg v-else-if="item.ikon === 'verifikasi'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <svg v-else-if="item.ikon === 'barang'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                <svg v-else-if="item.ikon === 'stok-rusak'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <svg v-else-if="item.ikon === 'kategori'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
                <svg v-else-if="item.ikon === 'divisi'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
                <svg v-else-if="item.ikon === 'laporan'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <svg v-else-if="item.ikon === 'pengaturan'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <svg v-else-if="item.ikon === 'akun'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <svg v-else-if="item.ikon === 'audit'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
              </span>

              <span class="truncate">{{ item.label }}</span>
            </div>

            <!-- Lencana antrean per item (FR-A-15, FR-A-19) -->
            <span
              v-if="item.lencana && jumlahLencana[item.lencana] > 0"
              class="inline-flex items-center justify-center min-w-[20px] px-1.5 py-0.5 rounded-full text-xs font-mono font-semibold tabular-nums shrink-0 leading-none"
              :class="apakahAktif(item.path, item.tepat) ? 'bg-white/20 text-white border border-white/30' : 'bg-[#FF6B1A]/18 text-[#FF9457] border border-[#FF6B1A]/35'"
              :aria-label="`${jumlahLencana[item.lencana]} antrean menunggu verifikasi atau perbaikan`"
            >
              {{ jumlahLencana[item.lencana] > 99 ? '99+' : jumlahLencana[item.lencana] }}
            </span>
          </RouterLink>
        </div>
      </div>
    </div>
  </nav>
</template>
