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
      'group relative flex flex-col justify-between rounded-2xl border p-5 transition-[border-color,background-color,box-shadow] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] bg-white shadow-[0_1px_2px_rgba(11,12,14,0.04)]',
      habis
        ? 'border-[#E5E7EB] bg-[#F3F4F6]/70 opacity-80'
        : 'border-[#E5E7EB] hover:border-[#D1D5DB] hover:shadow-[0_1px_2px_rgba(11,12,14,0.06),0_8px_20px_-10px_rgba(11,12,14,0.14)]',
    ]"
  >
    <div class="space-y-4">
      <!-- Tag Kategori & Status Ketersediaan -->
      <div class="flex items-center justify-between gap-2 min-w-0">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-[#F3F4F6] text-[#565B64] text-xs font-medium max-w-[152px] truncate border border-[#E5E7EB] min-w-0">
          <span class="truncate">{{ kategoriNama || 'Tanpa Kategori' }}</span>
        </span>

        <!-- Status Ketersediaan -->
        <span
          v-if="!habis"
          class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-md bg-[#ECFDF3] text-[#166534] border border-[#BBF7D0] whitespace-nowrap shrink-0 tabular-nums"
        >
          <span class="w-1.5 h-1.5 rounded-full bg-[#166534] shrink-0" aria-hidden="true"></span>
          <span>Tersedia {{ tersedia }}</span>
        </span>
        <span
          v-else
          class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-md bg-[#F3F4F6] text-[#636973] border border-[#E5E7EB] whitespace-nowrap shrink-0"
        >
          <span class="w-1.5 h-1.5 rounded-full bg-[#636973] shrink-0" aria-hidden="true"></span>
          <span>Stok habis</span>
        </span>
      </div>

      <!-- Wadah Foto Barang -->
      <div class="relative w-full h-44 rounded-xl overflow-hidden bg-[#F3F4F6] border border-[#E5E7EB] flex items-center justify-center">
        <img
          v-if="barang.foto_url"
          :src="barang.foto_url"
          :alt="barang.nama"
          width="280"
          height="176"
          class="w-full h-full object-cover"
          loading="lazy"
        />
        <div v-else class="flex flex-col items-center justify-center text-[#636973] gap-2 py-6">
          <svg class="w-8 h-8 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
          </svg>
          <span class="text-xs text-[#636973]">Belum ada foto</span>
        </div>
      </div>

      <!-- Nama Barang & Deskripsi Singkat -->
      <div>
        <h3
          :class="[
            'text-base font-semibold tracking-[-0.01em] leading-snug line-clamp-2 transition-colors duration-150',
            habis ? 'text-[#636973]' : 'text-[#0B0C0E]',
          ]"
        >
          {{ barang.nama }}
        </h3>
        <p v-if="barang.deskripsi" class="text-xs text-[#565B64] mt-1.5 line-clamp-2 leading-relaxed">
          {{ barang.deskripsi }}
        </p>
      </div>
    </div>

    <!-- Tombol Tindakan -->
    <div class="mt-5 pt-4 border-t border-[#E5E7EB]">
      <TombolBesar
        v-if="!habis"
        varian="aksen"
        ukuran="sedang"
        lebar-penuh
        @click="onPilih"
      >
        <span>Pilih Barang</span>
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
