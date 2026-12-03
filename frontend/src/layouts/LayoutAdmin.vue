<script setup>
import { onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import Navbar from '@/components/Navbar.vue'
import Sidebar from '@/components/Sidebar.vue'
import { useSesiStore } from '@/stores/sesi'
import { useUiStore } from '@/stores/ui'
import { useToast } from '@/composables/useToast'
import NotifikasiToast from '@/components/NotifikasiToast.vue'

const route = useRoute()
const router = useRouter()
const sesi = useSesiStore()
const ui = useUiStore()
const toast = useToast()

// Profil dimuat oleh router guard; polling ringkasan untuk lencana (FR-A-15).
const JEDA_POLLING = 30_000
let timerRingkasan = null

async function ambilRingkasan() {
  if (!sesi.masuk) return
  try {
    await sesi.muatRingkasan()
  } catch {
    // 401/419 ditangani interceptor (arahkan ke login). Jaringan: tunggu polling berikut.
  }
}

onMounted(async () => {
  if (!sesi.termuat) {
    try {
      await sesi.muatProfil()
    } catch {
      // Guard akan mengarahkan ke login bila profil gagal dimuat.
    }
  }

  if (sesi.masuk) {
    ambilRingkasan()
    timerRingkasan = setInterval(ambilRingkasan, JEDA_POLLING)
  }
})

onUnmounted(() => {
  clearInterval(timerRingkasan)
  timerRingkasan = null
})

// Tutup menu geser setiap pindah halaman di layar kecil.
watch(() => route.path, () => {
  if (ui.sidebarTerbuka) {
    ui.sidebarTerbuka = false
  }
})

async function keluar() {
  await sesi.keluar()
  router.replace({ name: 'admin.login' })
}
</script>

<template>
  <div class="min-h-screen bg-[#F8F8F9] font-sans text-admin text-[#0B0C0E] flex">
    <!-- Overlay menu geser di layar kecil -->
    <div
      v-if="ui.sidebarTerbuka"
      class="fixed inset-0 z-30 bg-[#0B0C0E]/65 backdrop-blur-xs md:hidden"
      aria-hidden="true"
      @click="ui.sidebarTerbuka = false"
    ></div>

    <!-- Sidebar kiri (layar lebar) / menu geser (layar sempit) -->
    <aside
      id="sidebar-admin"
      class="fixed inset-y-0 left-0 z-40 w-64 bg-[#0B0C0E] text-[#F8F8F9] p-4 overflow-y-auto transition-transform duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] md:sticky md:top-0 md:h-screen md:translate-x-0 border-r border-[#23262D] flex flex-col justify-between shrink-0"
      :class="ui.sidebarTerbuka ? 'translate-x-0' : '-translate-x-full'"
    >
      <div>
        <!-- Brand Header Sidebar -->
        <div class="flex items-center gap-3 px-3 py-3 mb-4 border-b border-[#23262D]">
          <div class="relative w-9 h-9 rounded-xl bg-[#1F4FE0] text-white font-mono font-semibold flex items-center justify-center text-xs shrink-0">
            IT
            <span class="absolute -top-0.5 -right-0.5 w-2 h-2 rounded-full bg-[#FF6B1A] ring-2 ring-[#0B0C0E]" aria-hidden="true"></span>
          </div>
          <div>
            <div class="text-sm font-semibold tracking-[-0.01em] text-white leading-tight">
              Inventaris IT
            </div>
            <div class="text-xs text-[#9CA3AF]">
              Panel Pengelola
            </div>
          </div>
        </div>

        <Sidebar @navigasi="ui.sidebarTerbuka = false" />
      </div>

      <!-- Footer Info Versi Mini -->
      <div class="px-3 pt-4 border-t border-[#23262D] text-xs text-[#9CA3AF] font-mono">
        Solopos IT &bull; v1.0
      </div>
    </aside>

    <!-- Area Konten Utama -->
    <div class="flex-1 flex flex-col min-w-0">
      <Navbar
        :sidebar-terbuka="ui.sidebarTerbuka"
        @toggle-sidebar="ui.toggleSidebar()"
        @keluar="keluar"
      />

      <main class="flex-1 p-4 md:p-8 max-w-7xl w-full mx-auto">
        <RouterView />
      </main>
    </div>

    <!-- Toast sukses/galat admin (DESAIN 10.6) -->
    <NotifikasiToast
      :terbuka="toast.terbuka"
      :pesan="toast.pesan"
      :tipe="toast.tipe"
    />
  </div>
</template>
