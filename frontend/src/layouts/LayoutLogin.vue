<template>
  <div class="min-h-screen bg-[#F8F8F9] text-[#0B0C0E] font-sans selection:bg-[#E9EEFD] selection:text-[#0B0C0E] flex flex-col justify-between px-4 py-6 sm:px-6 lg:px-8">
    <!-- Header Ringkas dengan Satu Akses Kembali ke Kiosk -->
    <header class="w-full max-w-5xl mx-auto flex items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <div class="relative w-9 h-9 rounded-xl bg-[#0B0C0E] flex items-center justify-center font-mono font-semibold text-white text-xs shrink-0">
          IT
          <span class="absolute -top-0.5 -right-0.5 w-2 h-2 rounded-full bg-[#FF6B1A] ring-2 ring-[#F8F8F9]" aria-hidden="true"></span>
        </div>
        <div class="leading-tight">
          <div class="text-sm font-semibold tracking-[-0.01em] text-[#0B0C0E]">
            Inventaris IT
          </div>
          <div class="text-xs text-[#636973]">
            Panel Admin
          </div>
        </div>
      </div>

      <router-link
        to="/"
        class="inline-flex items-center gap-2 px-4 py-2 min-h-[44px] rounded-full text-xs sm:text-sm font-medium text-[#0B0C0E] bg-white hover:bg-[#F3F4F6] border border-[#E5E7EB] hover:border-[#D1D5DB] transition-[background-color,border-color,color] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] focus-visible:outline-2 focus-visible:outline-[#1F4FE0] focus-visible:outline-offset-2"
      >
        <svg class="w-4 h-4 text-[#565B64] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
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
    <footer class="w-full max-w-5xl mx-auto text-xs text-[#636973] flex flex-col sm:flex-row items-center justify-between gap-2 pt-2">
      <span>Solopos Media Group</span>
      <span>&copy; {{ new Date().getFullYear() }} Divisi Teknologi Informasi</span>
    </footer>
  </div>
</template>

