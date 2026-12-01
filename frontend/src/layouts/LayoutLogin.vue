<template>
  <div class="min-h-screen bg-[#F7F4EE] text-[#1F1B16] font-sans selection:bg-[#F6E9D8] selection:text-[#1F1B16] flex flex-col justify-between px-4 py-6 sm:px-6 lg:px-8">
    <!-- Header Ringkas dengan Satu Akses Kembali ke Kiosk -->
    <header class="w-full max-w-5xl mx-auto flex items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-[#191613] flex items-center justify-center font-mono font-medium text-[#E6A962] text-xs shrink-0">
          IT
        </div>
        <div class="leading-tight">
          <div class="text-sm font-medium text-[#1F1B16]">
            Inventaris IT
          </div>
          <div class="text-xs text-[#7B7266]">
            Panel Admin
          </div>
        </div>
      </div>

      <router-link
        to="/"
        class="inline-flex items-center gap-2 px-4 py-2 min-h-[44px] rounded-xl text-xs sm:text-sm font-medium text-[#1F1B16] bg-[#FDFBF7] hover:bg-[#F3EFE7] border border-[#E6E0D5] hover:border-[#D6CEC1] transition-[background-color,border-color,color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] focus-visible:outline-2 focus-visible:outline-[#A35A18] focus-visible:outline-offset-2"
      >
        <svg class="w-4 h-4 text-[#7B7266] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        <span>Kembali ke Kiosk</span>
      </router-link>
    </header>

    <!-- Kontainer Utama Login -->
    <main class="w-full max-w-5xl mx-auto my-auto py-8">
      <RouterView />
    </main>

    <!-- Footer Ringkas -->
    <footer class="w-full max-w-5xl mx-auto text-xs text-[#7B7266] flex flex-col sm:flex-row items-center justify-between gap-2 pt-2">
      <span>Solopos Media Group</span>
      <span>&copy; {{ new Date().getFullYear() }} Divisi Teknologi Informasi</span>
    </footer>
  </div>
</template>

