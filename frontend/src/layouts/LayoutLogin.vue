<template>
  <div class="min-h-screen bg-[#09090b] text-zinc-900 font-sans selection:bg-zinc-800 selection:text-white flex flex-col justify-between p-4 sm:p-6 lg:p-8">
    <!-- Header Mini Lingkungan & Navigasi Cepat -->
    <header class="w-full max-w-5xl mx-auto flex items-center justify-between py-2 text-xs">
      <div class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-lg bg-zinc-900 border border-zinc-800 flex items-center justify-center font-mono font-bold text-white text-[11px] shadow-2xs">
          IT
        </div>
        <div class="flex items-center gap-2">
          <span class="font-medium text-zinc-300 tracking-tight">Inventaris &amp; Peminjaman</span>
          <span class="text-zinc-600 hidden sm:inline">•</span>
          <span class="text-zinc-400 font-mono text-[11px] hidden sm:inline">Portal Admin</span>
        </div>
      </div>

      <router-link
        to="/"
        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium text-zinc-300 hover:text-white bg-zinc-900/80 hover:bg-zinc-800 border border-zinc-800 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-400"
      >
        <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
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
    <footer class="w-full max-w-5xl mx-auto text-center py-2 text-[11px] font-mono text-zinc-400 flex flex-col sm:flex-row items-center justify-between gap-2 border-t border-zinc-800/80 pt-4">
      <div class="flex items-center gap-2 text-zinc-400">
        <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 animate-pulse" aria-hidden="true"></span>
        <span>Sistem Operasional IT Aktif</span>
      </div>
      <p class="text-zinc-400">
        Hak Cipta &copy; {{ new Date().getFullYear() }} Tim TI • Sesi Terproteksi Laravel Sanctum SPA
      </p>
    </footer>
  </div>
</template>

