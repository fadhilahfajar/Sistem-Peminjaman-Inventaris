<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useSesiStore } from '@/stores/sesi'

defineProps({
  sidebarTerbuka: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['toggle-sidebar', 'keluar'])
const router = useRouter()
const route = useRoute()
const sesi = useSesiStore()

const menuProfilTerbuka = ref(false)
const refMenuProfil = ref(null)

const judulHalaman = computed(() => route.meta?.judul || 'Dasbor')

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
  <header class="flex items-center justify-between gap-4 border-b border-[#E6E0D5] bg-[#F7F4EE]/92 backdrop-blur-md px-4 md:px-6 py-3 sticky top-0 z-20">
    <!-- Tombol Menu Geser Layar Sempit & Breadcrumb Halaman -->
    <div class="flex items-center gap-3 min-w-0">
      <button
        type="button"
        class="inline-flex items-center justify-center min-w-[40px] min-h-[40px] rounded-xl border border-[#E6E0D5] bg-[#FDFBF7] text-[#1F1B16] hover:bg-[#F3EFE7] active:bg-[#EFEAE1] transition-colors duration-150 md:hidden shrink-0 cursor-pointer"
        :aria-expanded="sidebarTerbuka"
        aria-controls="sidebar-admin"
        aria-label="Buka menu navigasi"
        @click="emit('toggle-sidebar')"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
      </button>

      <!-- Breadcrumb Kontekstual -->
      <div class="flex items-center gap-2 text-xs font-normal truncate">
        <span class="text-[#7B7266]">Inventaris IT</span>
        <span class="text-[#C7BEB0]">/</span>
        <span class="font-medium text-[#1F1B16] truncate">{{ judulHalaman }}</span>
      </div>
    </div>

    <!-- Sisi Kanan: Menu Profil Petugas -->
    <div ref="refMenuProfil" class="relative shrink-0">
      <button
        type="button"
        class="flex items-center gap-2.5 p-1.5 md:px-3 md:py-1.5 min-h-[40px] rounded-xl border border-[#E6E0D5] bg-[#FDFBF7] hover:border-[#D6CEC1] hover:bg-[#F3EFE7] transition-[background-color,border-color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer focus-visible:outline-2 focus-visible:outline-[#A35A18]"
        :aria-expanded="menuProfilTerbuka"
        aria-haspopup="true"
        aria-label="Menu profil dan akun"
        @click="menuProfilTerbuka = !menuProfilTerbuka"
      >
        <!-- Avatar Inisial -->
        <div class="w-7 h-7 rounded-lg bg-[#191613] text-[#E6A962] font-mono font-medium flex items-center justify-center text-xs shrink-0">
          {{ inisialNama }}
        </div>

        <!-- Nama Admin & Indikator Chevron -->
        <div v-if="sesi.user" class="hidden sm:flex items-center gap-2 text-left">
          <span class="text-xs font-medium text-[#1F1B16] truncate max-w-[140px]">
            {{ sesi.user.name }}
          </span>
          <svg
            class="w-4 h-4 text-[#7B7266] transition-transform duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]"
            :class="{ 'rotate-180': menuProfilTerbuka }"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
            aria-hidden="true"
          >
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 9l-7 7-7-7" />
          </svg>
        </div>
      </button>

      <!-- Dropdown Popup: Profil, Ganti Password, & Keluar -->
      <div
        v-if="menuProfilTerbuka"
        class="absolute right-0 top-full mt-2 w-60 rounded-2xl bg-[#FDFBF7] shadow-[0_8px_24px_rgba(31,27,22,0.08)] border border-[#E6E0D5] py-2 z-50"
        role="menu"
      >
        <!-- Header Profil Pengguna -->
        <div class="px-4 py-2 border-b border-[#E6E0D5] flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-[#191613] text-[#E6A962] font-mono font-medium flex items-center justify-center text-xs shrink-0">
            {{ inisialNama }}
          </div>
          <div class="min-w-0">
            <p class="text-xs font-medium text-[#1F1B16] truncate">
              {{ sesi.user?.name || 'Admin IT' }}
            </p>
            <p class="text-xs text-[#7B7266] truncate">
              @{{ sesi.user?.username || 'admin' }} &bull; Petugas IT
            </p>
          </div>
        </div>

        <!-- Menu Pilihan Akun -->
        <div class="p-1.5 space-y-1">
          <!-- Ganti Password -->
          <button
            type="button"
            role="menuitem"
            class="w-full flex items-center gap-2.5 px-3 py-2 min-h-[36px] rounded-xl text-xs font-medium text-[#1F1B16] hover:bg-[#F3EFE7] transition-colors duration-150 text-left cursor-pointer"
            @click="bukaGantiPassword"
          >
            <svg class="w-4 h-4 text-[#7B7266]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
            </svg>
            <span>Ganti Password</span>
          </button>
        </div>

        <div class="border-t border-[#E6E0D5] my-1"></div>

        <!-- Tombol Keluar Sesi -->
        <div class="p-1.5">
          <button
            type="button"
            role="menuitem"
            class="w-full flex items-center gap-2.5 px-3 py-2 min-h-[36px] rounded-xl text-xs font-medium text-[#B9382C] hover:bg-[#FDF1EF] transition-colors duration-150 text-left cursor-pointer"
            @click="lakukanKeluar"
          >
            <svg class="w-4 h-4 text-[#B9382C]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            <span>Keluar dari Sesi</span>
          </button>
        </div>
      </div>
    </div>
  </header>
</template>
