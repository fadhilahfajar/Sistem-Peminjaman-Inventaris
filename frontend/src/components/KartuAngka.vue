<script setup>
defineProps({
  label: {
    type: String,
    required: true,
  },
  nilai: {
    type: Number,
    default: 0,
  },
  // Varian warna mengikuti tabel status DESAIN 10.5 dan palet screenshot.
  varian: {
    type: String,
    default: 'netral',
    validator: (v) => ['netral', 'biru', 'merah', 'kuning', 'hijau', 'ungu'].includes(v),
  },
  keterangan: {
    type: String,
    default: '',
  },
})

const konfigurasiVarian = {
  netral: {
    bgIkon: 'bg-[#F3F4F0]',
    teksIkon: 'text-[#5C6159]',
    border: 'border-[#E2E4DD] hover:border-[#8E938A]',
    badge: 'bg-[#F3F4F0] text-[#5C6159] border-[#E2E4DD]',
  },
  biru: {
    bgIkon: 'bg-sky-50',
    teksIkon: 'text-sky-700',
    border: 'border-[#E2E4DD] hover:border-sky-300',
    badge: 'bg-sky-50 text-sky-800 border-sky-200',
  },
  merah: {
    bgIkon: 'bg-rose-50',
    teksIkon: 'text-rose-700',
    border: 'border-[#E2E4DD] hover:border-rose-300',
    badge: 'bg-rose-50 text-rose-800 border-rose-200',
  },
  kuning: {
    bgIkon: 'bg-amber-50',
    teksIkon: 'text-amber-700',
    border: 'border-[#E2E4DD] hover:border-amber-300',
    badge: 'bg-amber-50 text-amber-800 border-amber-200',
  },
  hijau: {
    bgIkon: 'bg-[#D8EA5E]/20',
    teksIkon: 'text-[#3E4A08]',
    border: 'border-[#E2E4DD] hover:border-[#D8EA5E]',
    badge: 'bg-[#D8EA5E]/20 text-[#3E4A08] border-[#D8EA5E]/40',
  },
  ungu: {
    bgIkon: 'bg-violet-50',
    teksIkon: 'text-violet-700',
    border: 'border-[#E2E4DD] hover:border-violet-300',
    badge: 'bg-violet-50 text-violet-800 border-violet-200',
  },
}
</script>

<template>
  <div
    class="bg-white rounded-2xl p-6 border shadow-2xs hover:shadow-md transition-all duration-200 flex flex-col items-center justify-center text-center select-none group hover:-translate-y-0.5"
    :class="konfigurasiVarian[varian]?.border || konfigurasiVarian.netral.border"
  >
    <!-- Ikon Badge di Tengah Atas (Model Screenshot) -->
    <div
      class="w-14 h-14 rounded-2xl flex items-center justify-center mb-3 group-hover:scale-105 transition-transform"
      :class="[
        konfigurasiVarian[varian]?.bgIkon || konfigurasiVarian.netral.bgIkon,
        konfigurasiVarian[varian]?.teksIkon || konfigurasiVarian.netral.teksIkon,
      ]"
    >
      <!-- Ikon Dinamis per Varian atau Kustom Slot -->
      <slot name="ikon">
        <!-- Ungu: Stok Rusak / Perbaikan Hardware -->
        <svg
          v-if="varian === 'ungu'"
          class="w-7 h-7"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
          aria-hidden="true"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>

        <!-- Biru: Sedang Dipinjam / Sirkulasi Perangkat -->
        <svg
          v-else-if="varian === 'biru'"
          class="w-7 h-7"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
          aria-hidden="true"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
        </svg>

        <!-- Merah: Peminjaman Terlambat / Peringatan Urgensi -->
        <svg
          v-else-if="varian === 'merah'"
          class="w-7 h-7"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
          aria-hidden="true"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>

        <!-- Kuning: Menunggu Verifikasi / Checklist Klaim -->
        <svg
          v-else-if="varian === 'kuning'"
          class="w-7 h-7"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
          aria-hidden="true"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
        </svg>

        <!-- Hijau: Selesai / Tersedia Siap Pakai -->
        <svg
          v-else-if="varian === 'hijau'"
          class="w-7 h-7"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
          aria-hidden="true"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>

        <!-- Netral / Bawaan: Total Inventaris / Aset IT -->
        <svg
          v-else
          class="w-7 h-7"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
          aria-hidden="true"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
        </svg>
      </slot>
    </div>

    <!-- Angka Besar di Tengah -->
    <div class="text-3xl md:text-4xl font-extrabold text-[#151815] tabular-nums tracking-tight">
      {{ nilai }}
    </div>

    <!-- Label Subtitle di Bawah Angka -->
    <div class="text-sm font-semibold text-[#5C6159] mt-1">
      {{ label }}
    </div>

    <!-- Keterangan Opsional -->
    <span
      v-if="keterangan"
      class="mt-2 text-[11px] font-medium px-2 py-0.5 rounded-full border"
      :class="konfigurasiVarian[varian]?.badge || konfigurasiVarian.netral.badge"
    >
      {{ keterangan }}
    </span>
  </div>
</template>
