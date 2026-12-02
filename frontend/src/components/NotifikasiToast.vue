<script setup>
import { onUnmounted, watch } from 'vue'

const props = defineProps({
  terbuka: {
    type: Boolean,
    default: false,
  },
  pesan: {
    type: String,
    default: '',
  },
  tipe: {
    type: String,
    default: 'sukses',
    validator: (v) => ['sukses', 'galat', 'info', 'peringatan'].includes(v),
  },
  durasi: {
    type: Number,
    default: 4000,
  },
})

const emit = defineEmits(['update:terbuka', 'tutup'])

let timer = null

function tutup() {
  clearTimeout(timer)
  emit('update:terbuka', false)
  emit('tutup')
}

watch(
  () => props.terbuka,
  (terbuka) => {
    clearTimeout(timer)
    if (terbuka && props.durasi > 0) {
      timer = setTimeout(() => {
        tutup()
      }, props.durasi)
    }
  },
  { immediate: true },
)

onUnmounted(() => {
  clearTimeout(timer)
})
</script>

<template>
  <Teleport to="body">
    <Transition name="toast">
      <div
        v-if="terbuka"
        class="fixed bottom-6 right-6 z-50 max-w-sm w-full p-4 rounded-xl shadow-[0_12px_32px_rgba(25,22,19,0.14)] border flex items-center justify-between gap-3 bg-[#FDFBF7] text-[#1F1B16]"
        :class="[
          tipe === 'sukses' && 'border-[#CFE2D7]',
          tipe === 'galat' && 'border-[#EBCAC5]',
          tipe === 'peringatan' && 'border-[#E6D4A8]',
          tipe === 'info' && 'border-[#E6E0D5]',
        ]"
        role="status"
        aria-live="polite"
      >
        <div class="flex items-center gap-3 min-w-0">
          <!-- Ikon Sukses -->
          <div
            v-if="tipe === 'sukses'"
            class="w-7 h-7 rounded-lg bg-[#EDF5F0] text-[#2E6A4E] border border-[#CFE2D7] flex items-center justify-center shrink-0"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7" />
            </svg>
          </div>

          <!-- Ikon Galat -->
          <div
            v-else-if="tipe === 'galat'"
            class="w-7 h-7 rounded-lg bg-[#FDF1EF] text-[#B9382C] border border-[#EBCAC5] flex items-center justify-center shrink-0"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </div>

          <!-- Ikon Peringatan/Info -->
          <div
            v-else
            class="w-7 h-7 rounded-lg bg-[#EFEAE1] text-[#5E554A] border border-[#E6E0D5] flex items-center justify-center shrink-0"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>

          <p class="text-xs md:text-sm font-medium leading-snug truncate text-[#1F1B16]">
            {{ pesan }}
          </p>
        </div>

        <button
          type="button"
          class="min-h-[36px] min-w-[36px] -my-1 -mr-1 flex items-center justify-center text-[#7B7266] hover:text-[#1F1B16] hover:bg-[#EFEAE1] cursor-pointer rounded-lg focus-visible:outline-2 focus-visible:outline-[#A35A18] transition-colors duration-150"
          aria-label="Tutup notifikasi"
          @click="tutup"
        >
          <span aria-hidden="true" class="text-lg leading-none">&times;</span>
        </button>
      </div>
    </Transition>
  </Teleport>
</template>
