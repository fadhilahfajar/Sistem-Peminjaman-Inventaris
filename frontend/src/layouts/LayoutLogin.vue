<template>
  <div class="min-h-screen bg-[#151815] text-[#151815] font-sans selection:bg-[#D8EA5E] selection:text-[#151815] flex flex-col justify-between p-4 sm:p-6 lg:p-8">
    <!-- Header Mini Lingkungan & Navigasi Cepat -->
    <header class="w-full max-w-5xl mx-auto flex items-center justify-between py-2 text-xs">
      <div class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-lg bg-[#1C211C] border border-[#283028] flex items-center justify-center font-mono font-bold text-[#D8EA5E] text-[11px] shadow-2xs">
          IT
        </div>
        <div class="flex items-center gap-2">
          <span class="font-medium text-[#F3F4F0] tracking-tight">Inventaris &amp; Peminjaman</span>
          <span class="text-[#5C6159] hidden sm:inline">•</span>
          <span class="text-[#8E938A] font-mono text-[11px] hidden sm:inline">Portal Admin</span>
        </div>
      </div>

      <router-link
        to="/"
        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium text-[#E2E4DD] hover:text-[#D8EA5E] bg-[#1C211C] hover:bg-[#252C25] border border-[#283028] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D8EA5E]"
      >
        <svg class="w-3.5 h-3.5 text-[#8E938A]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        <span>Mode Kiosk Peminjam</span>
      </router-link>
    </header>

    <!-- Kontainer Utama Login (Mendukung Split View Modern) -->
    <main class="w-full max-w-5xl mx-auto my-auto py-6">
      <RouterView />
    </main>

    <!-- Footer Minimalis -->
    <footer class="w-full max-w-5xl mx-auto text-center py-2 text-[11px] font-mono text-[#8E938A] flex flex-col sm:flex-row items-center justify-between gap-2 border-t border-[#283028] pt-4">
      <div class="flex items-center gap-2 text-[#8E938A]">
        <span class="inline-block w-2 h-2 rounded-full bg-[#D8EA5E] animate-pulse" aria-hidden="true"></span>
        <span>Sistem Operasional IT Aktif</span>
      </div>
      <p class="text-[#8E938A]">
        Hak Cipta &copy; {{ new Date().getFullYear() }} Tim TI • Sesi Terproteksi Laravel Sanctum SPA
      </p>
    </footer>
  </div>
</template>

