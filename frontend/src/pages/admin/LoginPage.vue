<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { authApi, initCsrf } from '@/api'
import FormField from '@/components/FormField.vue'
import PesanGalat from '@/components/PesanGalat.vue'
import TombolBesar from '@/components/TombolBesar.vue'
import { useGalat } from '@/composables/useGalat'
import { useSesiStore } from '@/stores/sesi'

const route = useRoute()
const router = useRouter()
const sesi = useSesiStore()
const { errors, pesanGalat, memuat: sedangMasuk, tanganiGalat, bersihkan } = useGalat()

const username = ref('')
const password = ref('')
const lihatPassword = ref(false)

// UI-08: diarahkan dari sesi yang berakhir (401 interceptor/guard, pernah masuk).
const sesiBerakhir = ref(false)

onMounted(async () => {
  sesiBerakhir.value = route.query.sesi === 'berakhir'

  // Hapus parameter setelah dibaca agar muat ulang tidak menampilkannya lagi.
  if ('sesi' in route.query) {
    const { sesi: _sesi, ...sisa } = route.query
    await router.replace({ query: sisa })
  }
})

async function masuk() {
  if (sedangMasuk.value) return

  bersihkan()
  sedangMasuk.value = true

  try {
    // Pastikan cookie CSRF tersedia sebelum POST login.
    await initCsrf().catch(() => {})

    await authApi.login({
      username: username.value.trim(),
      password: password.value,
    })

    // Muat profil (paksa) agar guard melihat sesi aktif dan penanda "pernah masuk" terset.
    await sesi.muatProfil({ paksa: true })

    const redirect = route.query.redirect
    const tujuan = typeof redirect === 'string' && redirect.startsWith('/admin')
      ? redirect
      : { name: 'admin.dasbor' }

    await router.replace(tujuan)
  } catch (err) {
    tanganiGalat(err)
  } finally {
    sedangMasuk.value = false
  }
}
</script>

<template>
  <div class="grid grid-cols-1 lg:grid-cols-12 rounded-3xl bg-white border border-zinc-200/90 shadow-2xl overflow-hidden">
    <!-- Kolom Kiri: Formulir Masuk Admin -->
    <section class="lg:col-span-7 p-6 sm:p-10 lg:p-12 flex flex-col justify-between">
      <div class="space-y-6">
        <!-- Header Sambutan & Status Akses -->
        <div>
          <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-zinc-100 border border-zinc-200 text-[11px] font-mono text-zinc-700">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse" aria-hidden="true"></span>
            <span>PORTAL ADMINISTRASI IT</span>
          </div>

          <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-zinc-950 mt-3">
            Selamat Datang
          </h1>
          <p class="text-xs sm:text-sm text-zinc-600 mt-1.5 leading-relaxed">
            Masuk dengan kredensial akun IT Anda untuk mengelola inventaris perangkat, verifikasi peminjaman, dan persetujuan pengembalian unit.
          </p>
        </div>

        <!-- UI-08: pesan sesi berakhir -->
        <div
          v-if="sesiBerakhir"
          class="p-4 rounded-xl bg-amber-50 border border-amber-200/90 text-amber-900 text-xs font-medium flex items-start gap-3"
          role="alert"
        >
          <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
          </svg>
          <div>
            <p class="font-semibold text-amber-950">Sesi Berakhir</p>
            <p class="text-amber-800 mt-0.5">Sesi Anda telah kedaluwarsa. Silakan masuk kembali untuk melanjutkan pekerjaan.</p>
          </div>
        </div>

        <PesanGalat v-if="pesanGalat" :pesan="pesanGalat" />

        <form class="space-y-4" @submit.prevent="masuk">
          <FormField
            id="username"
            label="USERNAME"
            wajib
            :galat="errors.username?.[0]"
          >
            <div class="relative">
              <input
                id="username"
                v-model="username"
                type="text"
                name="username"
                autocomplete="username"
                autocapitalize="off"
                spellcheck="false"
                placeholder="Masukkan username akun IT"
                required
                :disabled="sedangMasuk"
                class="w-full min-h-[44px] pl-10 pr-3.5 bg-zinc-50/60 hover:bg-white border border-zinc-200 rounded-xl text-sm text-zinc-900 placeholder:text-zinc-400 focus:bg-white focus:outline-none focus:border-zinc-900 focus:ring-1 focus:ring-zinc-900 transition-all font-sans"
              />
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-zinc-400" aria-hidden="true">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
              </div>
            </div>
          </FormField>

          <FormField
            id="password"
            label="PASSWORD"
            wajib
            :galat="errors.password?.[0]"
          >
            <div class="relative">
              <input
                id="password"
                v-model="password"
                :type="lihatPassword ? 'text' : 'password'"
                name="password"
                autocomplete="current-password"
                placeholder="Masukkan kata sandi"
                required
                :disabled="sedangMasuk"
                class="w-full min-h-[44px] pl-10 pr-11 bg-zinc-50/60 hover:bg-white border border-zinc-200 rounded-xl text-sm text-zinc-900 placeholder:text-zinc-400 focus:bg-white focus:outline-none focus:border-zinc-900 focus:ring-1 focus:ring-zinc-900 transition-all font-sans"
              />
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-zinc-400" aria-hidden="true">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
              </div>
              <button
                type="button"
                @click="lihatPassword = !lihatPassword"
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-zinc-400 hover:text-zinc-700 focus:outline-none focus-visible:text-zinc-900 cursor-pointer"
                :aria-label="lihatPassword ? 'Sembunyikan password' : 'Lihat password'"
                :title="lihatPassword ? 'Sembunyikan password' : 'Lihat password'"
              >
                <svg v-if="lihatPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                </svg>
                <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
              </button>
            </div>
          </FormField>

          <div class="pt-2">
            <TombolBesar
              tipe="submit"
              varian="primer"
              ukuran="besar"
              lebar-penuh
              :memuat="sedangMasuk"
            >
              Masuk ke Panel Admin
            </TombolBesar>
          </div>
        </form>
      </div>

      <!-- Footer Kolom Kiri -->
      <div class="pt-6 mt-6 border-t border-zinc-100 flex items-center justify-between text-xs text-zinc-500">
        <span>Sesi Aman (Sanctum SPA)</span>
        <router-link to="/" class="text-zinc-700 hover:text-zinc-950 font-medium underline underline-offset-2">
          Mode Kiosk Peminjam &rarr;
        </router-link>
      </div>
    </section>

    <!-- Kolom Kanan: Panel Info & Keunggulan IT (Desktop) -->
    <aside class="hidden lg:flex lg:col-span-5 bg-zinc-950 text-white p-10 flex-col justify-between border-l border-zinc-800/80 relative overflow-hidden">
      <div class="space-y-6 relative z-10">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-xl bg-zinc-900 border border-zinc-800 flex items-center justify-center font-mono font-bold text-white text-sm">
            IT
          </div>
          <div>
            <h2 class="text-sm font-semibold tracking-tight text-zinc-100">Sistem Peminjaman &amp; Inventaris</h2>
            <p class="text-[11px] font-mono text-zinc-400">Departemen Teknologi Informasi</p>
          </div>
        </div>

        <div class="space-y-3.5 pt-4">
          <div class="p-3.5 rounded-2xl bg-zinc-900/80 border border-zinc-800/80 flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 flex items-center justify-center shrink-0 mt-0.5">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
              </svg>
            </div>
            <div>
              <p class="text-xs font-semibold text-zinc-200">Buku Besar Stok Transparan</p>
              <p class="text-[11px] text-zinc-400 mt-0.5 leading-relaxed">Setiap mutasi stok tercatat otomatis secara append-only untuk integritas data yang tidak dapat diubah.</p>
            </div>
          </div>

          <div class="p-3.5 rounded-2xl bg-zinc-900/80 border border-zinc-800/80 flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-400 border border-blue-500/20 flex items-center justify-center shrink-0 mt-0.5">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <div>
              <p class="text-xs font-semibold text-zinc-200">Verifikasi &amp; Klaim Cepat</p>
              <p class="text-[11px] text-zinc-400 mt-0.5 leading-relaxed">Persetujuan peminjaman dan pengembalian unit dengan kode transaksi unik dan verifikasi status instan.</p>
            </div>
          </div>

          <div class="p-3.5 rounded-2xl bg-zinc-900/80 border border-zinc-800/80 flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-400 border border-purple-500/20 flex items-center justify-center shrink-0 mt-0.5">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
              </svg>
            </div>
            <div>
              <p class="text-xs font-semibold text-zinc-200">Jejak Audit &amp; Kontrol Akses</p>
              <p class="text-[11px] text-zinc-400 mt-0.5 leading-relaxed">Pengawasan keamanan transaksi dan pencatatan riwayat operasional sesuai kebijakan tim IT.</p>
            </div>
          </div>
        </div>
      </div>

      <div class="pt-6 border-t border-zinc-800/80 text-[11px] font-mono text-zinc-400 space-y-1 relative z-10">
        <p class="text-zinc-300 font-medium">Kebijakan Keamanan</p>
        <p>Akses terbatas hanya untuk staf IT yang memiliki wewenang operasional inventaris.</p>
      </div>
    </aside>
  </div>
</template>

