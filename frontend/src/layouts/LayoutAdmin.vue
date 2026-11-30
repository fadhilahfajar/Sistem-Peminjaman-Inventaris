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
  <div class="min-h-screen bg-[#F3F4F0] font-sans text-admin text-[#151815] flex">
    <!-- Overlay menu geser di layar kecil -->
    <div
      v-if="ui.sidebarTerbuka"
      class="fixed inset-0 z-30 bg-[#151815]/70 backdrop-blur-xs md:hidden"
      aria-hidden="true"
      @click="ui.sidebarTerbuka = false"
    ></div>

    <!-- Sidebar kiri (layar lebar) / menu geser (layar sempit) -->
    <aside
      id="sidebar-admin"
      class="fixed inset-y-0 left-0 z-40 w-64 bg-[#151815] text-[#F3F4F0] p-4 overflow-y-auto transition-transform md:sticky md:top-0 md:h-screen md:translate-x-0 border-r border-[#283028] flex flex-col justify-between shrink-0"
      :class="ui.sidebarTerbuka ? 'translate-x-0' : '-translate-x-full'"
    >
      <div>
        <!-- Brand Header Sidebar (Model admin_dasbor_verified) -->
        <div class="flex items-center gap-3 px-3 py-3 mb-4 border-b border-[#283028]">
          <div class="w-9 h-9 rounded-xl bg-[#1C211C] border border-[#283028] text-[#D8EA5E] font-bold flex items-center justify-center text-sm shadow-xs shrink-0 font-mono">
            IT
          </div>
          <div>
            <div class="text-sm font-bold text-[#F3F4F0] tracking-tight leading-tight">
              Inventaris IT
            </div>
            <div class="text-[11px] font-mono text-[#8E938A]">
              Panel Pengelola
            </div>
          </div>
        </div>

        <Sidebar @navigasi="ui.sidebarTerbuka = false" />
      </div>

      <!-- Footer Info Versi Mini -->
      <div class="px-3 pt-4 border-t border-[#283028] text-[11px] font-mono text-[#8E938A]">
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
