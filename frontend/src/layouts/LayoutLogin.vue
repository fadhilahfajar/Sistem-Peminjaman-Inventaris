<template>
  <div class="min-h-screen bg-[#151815] text-[#151815] font-sans selection:bg-[#D8EA5E] selection:text-[#151815] flex flex-col justify-between p-4 sm:p-6 lg:p-8">
    <!-- Header Mini Lingkungan & Navigasi Cepat -->
    <header class="w-full max-w-5xl mx-auto flex items-center justify-between py-2 text-xs">
      <div class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-lg bg-[#1C211C] border border-[#283028] flex items-center justify-center font-mono font-bold text-[#D8EA5E] text-[11px] shadow-2xs">
          IT
        </div>
        <div class="flex items-center gap-2">
          <span class="font-medium text-[#F3F4F0] tracking-tight">Inventaris IT</span>
          <span class="text-[#5C6159] hidden sm:inline">•</span>
          <span class="text-[#8E938A] text-xs hidden sm:inline">Panel Admin</span>
        </div>
      </div>

      <router-link
        to="/"
        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium text-[#E2E4DD] hover:text-[#D8EA5E] bg-[#1C211C] hover:bg-[#252C25] border border-[#283028] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D8EA5E]"
      >
        <svg class="w-3.5 h-3.5 text-[#8E938A]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        <span>Menuju Kiosk</span>
      </router-link>
    </header>

    <!-- Kontainer Utama Login (Mendukung Split View) -->
    <main class="w-full max-w-5xl mx-auto my-auto py-6">
      <RouterView />
    </main>

    <!-- Footer Minimalis -->
    <footer class="w-full max-w-5xl mx-auto text-xs text-[#8E938A] flex flex-col sm:flex-row items-center justify-between gap-2 border-t border-[#283028] pt-4">
      <div>
        Solopos Media Group
      </div>
      <p>
        &copy; {{ new Date().getFullYear() }} Tim Teknologi Informasi
      </p>
    </footer>
  </div>
</template>

