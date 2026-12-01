<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { authApi, initCsrf } from '@/api'
import fotoRuangIt from '@/assets/images/baground.jpeg'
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
  <div class="grid grid-cols-1 lg:grid-cols-12 rounded-[20px] bg-[#FDFBF7] border border-[#E6E0D5] shadow-[0_12px_36px_-16px_rgba(31,27,22,0.10)] overflow-hidden">
    <!-- Kolom Kiri: Formulir Masuk Admin -->
    <section class="lg:col-span-6 p-8 sm:p-10 lg:p-12 flex flex-col justify-between bg-[#FDFBF7]">
      <div class="space-y-6">
        <!-- Header Kontekstual -->
        <div class="space-y-2">
          <h1 class="text-2xl sm:text-[28px] font-medium text-[#1F1B16] leading-tight">
            Masuk Panel Admin
          </h1>
          <p class="text-sm text-[#5E554A] leading-relaxed max-w-md">
            Gunakan akun petugas IT untuk mengelola stok, memantau peminjaman, dan memverifikasi pengembalian perangkat.
          </p>
        </div>

        <!-- UI-08: pesan sesi berakhir -->
        <div
          v-if="sesiBerakhir"
          class="p-4 rounded-xl bg-[#FBF5E6] border border-[#EBD9B2] text-[#7A4E0E] text-xs flex items-start gap-3"
          role="alert"
        >
          <svg class="w-4 h-4 text-[#925E12] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
          </svg>
          <div class="space-y-1">
            <p class="font-medium text-[#5E3A08]">Sesi telah berakhir</p>
            <p class="text-[#7A4E0E] leading-relaxed">Silakan masuk kembali untuk melanjutkan pengelolaan inventaris.</p>
          </div>
        </div>

        <PesanGalat v-if="pesanGalat" :pesan="pesanGalat" />

        <form class="space-y-5" @submit.prevent="masuk">
          <FormField
            id="username"
            label="Username"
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
                placeholder="Nama pengguna"
                required
                :disabled="sedangMasuk"
                class="w-full min-h-[44px] pl-10 pr-4 bg-[#F7F4EE] hover:bg-[#F3EFE7] border border-[#E6E0D5] rounded-xl text-sm text-[#1F1B16] placeholder:text-[#7B7266] focus:bg-[#FDFBF7] focus:outline-none focus:border-[#A35A18] focus:ring-2 focus:ring-[#A35A18]/15 transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] font-sans"
              />
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#7B7266]" aria-hidden="true">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
              </div>
            </div>
          </FormField>

          <FormField
            id="password"
            label="Kata sandi"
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
                placeholder="Kata sandi"
                required
                :disabled="sedangMasuk"
                class="w-full min-h-[44px] pl-10 pr-12 bg-[#F7F4EE] hover:bg-[#F3EFE7] border border-[#E6E0D5] rounded-xl text-sm text-[#1F1B16] placeholder:text-[#7B7266] focus:bg-[#FDFBF7] focus:outline-none focus:border-[#A35A18] focus:ring-2 focus:ring-[#A35A18]/15 transition-[background-color,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] font-sans"
              />
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#7B7266]" aria-hidden="true">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
              </div>
              <button
                type="button"
                @click="lihatPassword = !lihatPassword"
                class="absolute inset-y-0 right-0 px-3 min-w-[44px] flex items-center justify-center text-[#7B7266] hover:text-[#1F1B16] transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-[#A35A18] rounded-r-xl cursor-pointer"
                :aria-label="lihatPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                :title="lihatPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
              >
                <svg v-if="lihatPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                </svg>
                <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
              </button>
            </div>
          </FormField>

          <div class="pt-1">
            <TombolBesar
              tipe="submit"
              varian="aksen"
              ukuran="besar"
              lebar-penuh
              :memuat="sedangMasuk"
            >
              Masuk
            </TombolBesar>
          </div>
        </form>
      </div>

      <!-- Catatan Ringan di Bawah Formulir -->
      <p class="pt-8 text-xs text-[#7B7266] leading-relaxed">
        Akses khusus petugas Divisi Teknologi Informasi. Setiap aktivitas sesi tercatat di jejak audit.
      </p>
    </section>

    <!-- Kolom Kanan: Panel Visual Ruang Inventaris IT (Desktop) -->
    <aside class="hidden lg:flex lg:col-span-6 relative bg-[#191613] min-h-[520px] overflow-hidden flex-col justify-end p-10">
      <img
        :src="fotoRuangIt"
        alt=""
        aria-hidden="true"
        fetchpriority="high"
        class="absolute inset-0 w-full h-full object-cover object-center select-none pointer-events-none"
      />
      <!-- Gradien Espresso Hangat dari Bawah untuk Keterbacaan Teks Tanpa Menggelapkan Bagian Atas Foto -->
      <div
        aria-hidden="true"
        class="absolute inset-0 bg-gradient-to-t from-[#191613]/94 via-[#191613]/68 via-42% to-[#191613]/10 pointer-events-none"
      />

      <div class="relative z-10 space-y-2 max-w-sm">
        <p class="text-xs font-medium text-[#E6A962]">
          Solopos Media Group
        </p>
        <h2 class="text-xl font-medium text-[#FDFBF7] leading-snug [text-shadow:0_2px_12px_rgba(25,22,19,0.5)]">
          Kelola inventaris dan verifikasi perangkat kerja
        </h2>
        <p class="text-sm text-[#EFE9DE]/90 leading-relaxed [text-shadow:0_1px_8px_rgba(25,22,19,0.5)]">
          Meja IT Lantai 2, hari kerja 08.00 sampai 17.00 WIB
        </p>
      </div>
    </aside>
  </div>
</template>

