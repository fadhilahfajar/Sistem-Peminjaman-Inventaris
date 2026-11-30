<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useSesiStore } from '@/stores/sesi'

defineProps({
  sidebarTerbuka: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['toggle-sidebar', 'keluar'])
const router = useRouter()
const sesi = useSesiStore()

const menuProfilTerbuka = ref(false)
const refMenuProfil = ref(null)

const inisialNama = computed(() => {
  const nama = sesi.user?.name || 'AD'
  const bagian = nama.trim().split(/\s+/)
  if (bagian.length >= 2) {
    return (bagian[0][0] + bagian[1][0]).toUpperCase()
  }
  return nama.slice(0, 2).toUpperCase()
})

function tutupMenu() {
  menuProfilTerbuka.value = false
}

function bukaGantiPassword() {
  tutupMenu()
  router.push('/admin/akun')
}

function lakukanKeluar() {
  tutupMenu()
  emit('keluar')
}

function tanganiKlikLuar(e) {
  if (refMenuProfil.value && !refMenuProfil.value.contains(e.target)) {
    tutupMenu()
  }
}

function tanganiKeydown(e) {
  if (e.key === 'Escape' && menuProfilTerbuka.value) {
    tutupMenu()
  }
}

onMounted(() => {
  document.addEventListener('click', tanganiKlikLuar)
  window.addEventListener('keydown', tanganiKeydown)
})

onUnmounted(() => {
  document.removeEventListener('click', tanganiKlikLuar)
  window.removeEventListener('keydown', tanganiKeydown)
})
</script>

<template>
  <header class="flex items-center justify-between gap-4 border-b border-[#E2E4DD] bg-[#F3F4F0]/90 backdrop-blur-md px-4 md:px-6 py-3 sticky top-0 z-20">
    <!-- Tombol Menu Geser Layar Sempit & Breadcrumb Organisasi -->
    <div class="flex items-center gap-3 min-w-0">
      <button
        type="button"
        class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded-xl border border-[#E2E4DD] bg-white text-[#151815] hover:bg-[#F3F4F0] active:bg-[#E2E4DD] transition-colors md:hidden shrink-0 cursor-pointer"
        :aria-expanded="sidebarTerbuka"
        aria-controls="sidebar-admin"
        aria-label="Buka menu navigasi"
        @click="emit('toggle-sidebar')"
      >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
      </button>

      <!-- Breadcrumb Organisasi Solopos -->
      <div class="flex items-center gap-2 text-xs text-[#5C6159] font-medium truncate">
        <span class="font-semibold text-[#151815]">Solopos Media Group</span>
        <span class="text-[#8E938A]">/</span>
        <span class="truncate">Divisi Teknologi Informasi</span>
      </div>
    </div>

    <!-- Sisi Kanan: Menu Profil Dropdown Terpadu (Instagram / SaaS Style) -->
    <div ref="refMenuProfil" class="relative shrink-0">
      <button
        type="button"
        class="flex items-center gap-2.5 p-1.5 md:px-3 md:py-1.5 min-h-[44px] rounded-2xl border border-[#E2E4DD] bg-white hover:border-[#8E938A] active:bg-[#F3F4F0] transition-all cursor-pointer shadow-2xs focus-visible:outline-2 focus-visible:outline-[#151815]"
        :aria-expanded="menuProfilTerbuka"
        aria-haspopup="true"
        aria-label="Menu profil dan akun"
        @click="menuProfilTerbuka = !menuProfilTerbuka"
      >
        <!-- Avatar Inisial Bulat -->
        <div class="w-8 h-8 rounded-xl bg-[#151815] text-[#D8EA5E] font-mono font-bold flex items-center justify-center text-xs shadow-2xs shrink-0">
          {{ inisialNama }}
        </div>

        <!-- Nama Admin & Indikator Chevron -->
        <div v-if="sesi.user" class="hidden sm:flex items-center gap-2 text-left">
          <span class="text-xs font-semibold text-[#151815] truncate max-w-[130px]">
            {{ sesi.user.name }}
          </span>
          <svg
            class="w-3.5 h-3.5 text-[#8E938A] transition-transform duration-200"
            :class="{ 'rotate-180': menuProfilTerbuka }"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
            aria-hidden="true"
          >
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </div>
      </button>

      <!-- Dropdown Popup Terpadu: Profil, Ganti Password, & Keluar -->
      <div
        v-if="menuProfilTerbuka"
        class="absolute right-0 top-full mt-2 w-64 rounded-2xl bg-white shadow-xl border border-[#E2E4DD] py-2 z-50 animate-in fade-in zoom-in-95 duration-150"
        role="menu"
      >
        <!-- Header Profil Pengguna -->
        <div class="px-4 py-2.5 border-b border-[#E2E4DD] flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-[#151815] text-[#D8EA5E] font-mono font-bold flex items-center justify-center text-sm shrink-0">
            {{ inisialNama }}
          </div>
          <div class="min-w-0">
            <p class="text-xs font-bold text-[#151815] truncate">
              {{ sesi.user?.name || 'Admin IT' }}
            </p>
            <p class="text-[11px] font-mono text-[#5C6159]">
              @{{ sesi.user?.username || 'admin' }} &bull; Petugas IT
            </p>
          </div>
        </div>

        <!-- Menu Pilihan Akun -->
        <div class="py-1.5 px-1.5 space-y-0.5">
          <!-- Ganti Password -->
          <button
            type="button"
            role="menuitem"
            class="w-full flex items-center gap-2.5 px-3 py-2.5 min-h-[44px] rounded-xl text-xs font-medium text-[#151815] hover:bg-[#F3F4F0] transition-colors text-left cursor-pointer"
            @click="bukaGantiPassword"
          >
            <svg class="w-4 h-4 text-[#5C6159]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
            </svg>
            <span>Ganti Password</span>
          </button>
        </div>

        <div class="border-t border-[#E2E4DD] my-1"></div>

        <!-- Tombol Keluar Sesi -->
        <div class="px-1.5 pb-0.5">
          <button
            type="button"
            role="menuitem"
            class="w-full flex items-center gap-2.5 px-3 py-2.5 min-h-[44px] rounded-xl text-xs font-medium text-rose-600 hover:bg-rose-50 hover:text-rose-700 transition-colors text-left cursor-pointer"
            @click="lakukanKeluar"
          >
            <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            <span>Keluar dari Sesi</span>
          </button>
        </div>
      </div>
    </div>
  </header>
</template>
