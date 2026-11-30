<script setup>
import { computed } from 'vue'
import TombolBesar from './TombolBesar.vue'

const props = defineProps({
  barang: {
    type: Object,
    required: true,
  },
  kategoriNama: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['pilih'])

const tersedia = computed(() => Number(props.barang?.tersedia ?? 0))
const habis = computed(() => tersedia.value <= 0)

function onPilih() {
  if (habis.value) return
  emit('pilih', props.barang)
}
</script>

<template>
  <div
    :class="[
      'group relative flex flex-col justify-between rounded-2xl border p-5 transition-all duration-200 ease-out bg-white shadow-2xs',
      habis
        ? 'border-zinc-200 bg-zinc-50/70 opacity-80'
        : 'border-zinc-200/90 hover:border-zinc-400 hover:shadow-md hover:-translate-y-0.5',
    ]"
  >
    <div class="space-y-3.5">
      <!-- Tag Kategori & Status Ketersediaan (Tanpa animasi berkedip kasar) -->
      <div class="flex items-center justify-between gap-2 min-w-0">
        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F3F4F0] text-[#5C6159] text-xs font-medium max-w-[150px] truncate border border-[#E2E4DD] min-w-0">
          <svg class="w-3.5 h-3.5 text-[#8E938A] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
          </svg>
          <span class="truncate">{{ kategoriNama || 'Tanpa Kategori' }}</span>
        </div>

        <!-- Badge Ketersediaan Tenang & Terukur -->
        <span
          v-if="!habis"
          class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full bg-[#D8EA5E]/20 text-[#2C3600] border border-[#D8EA5E]/40 whitespace-nowrap shrink-0 tabular-nums"
        >
          <span class="w-2 h-2 rounded-full bg-[#859815] shrink-0" aria-hidden="true"></span>
          <span>Tersedia {{ tersedia }} unit</span>
        </span>
        <span
          v-else
          class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full bg-[#F3F4F0] text-[#8E938A] border border-[#E2E4DD] whitespace-nowrap shrink-0"
        >
          <span class="w-2 h-2 rounded-full bg-[#8E938A] shrink-0" aria-hidden="true"></span>
          <span>Stok Habis</span>
        </span>
      </div>

      <!-- Wadah Foto Barang -->
      <div class="relative w-full h-44 rounded-xl overflow-hidden bg-[#F3F4F0] border border-[#E2E4DD] flex items-center justify-center">
        <img
          v-if="barang.foto_url"
          :src="barang.foto_url"
          :alt="barang.nama"
          width="280"
          height="176"
          class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
          loading="lazy"
        />
        <div v-else class="flex flex-col items-center justify-center text-[#8E938A] gap-1.5 py-6">
          <svg class="w-10 h-10 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
          </svg>
          <span class="text-xs font-medium text-[#8E938A]">Belum ada foto barang</span>
        </div>
      </div>

      <!-- Nama Barang & Deskripsi Singkat -->
      <div>
        <h3
          :class="[
            'text-base font-bold tracking-tight leading-snug line-clamp-2 transition-colors',
            habis ? 'text-[#8E938A]' : 'text-[#151815] group-hover:text-black',
          ]"
        >
          {{ barang.nama }}
        </h3>
        <p v-if="barang.deskripsi" class="text-xs text-[#5C6159] mt-1.5 line-clamp-2 leading-relaxed">
          {{ barang.deskripsi }}
        </p>
      </div>
    </div>

    <!-- Tombol Tindakan -->
    <div class="mt-5 pt-3.5 border-t border-[#E2E4DD]">
      <TombolBesar
        v-if="!habis"
        varian="aksen"
        ukuran="sedang"
        lebar-penuh
        @click="onPilih"
      >
        <span>Pilih Barang Ini</span>
        <span class="text-[#151815]/70 group-hover:text-[#151815] transition-transform duration-150 group-hover:translate-x-0.5">&rarr;</span>
      </TombolBesar>

      <TombolBesar
        v-else
        varian="sekunder"
        ukuran="sedang"
        lebar-penuh
        dinonaktifkan
        aria-disabled="true"
      >
        <span>Stok Habis</span>
      </TombolBesar>
    </div>
  </div>
</template>
