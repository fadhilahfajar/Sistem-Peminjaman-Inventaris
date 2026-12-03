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
        class="fixed bottom-6 right-6 z-50 max-w-sm w-full p-4 rounded-2xl shadow-[0_1px_2px_rgba(11,12,14,0.08),0_12px_32px_-10px_rgba(11,12,14,0.2)] border flex items-center justify-between gap-3 bg-white text-[#0B0C0E]"
        :class="[
          tipe === 'sukses' && 'border-[#BBF7D0]',
          tipe === 'galat' && 'border-[#FECACA]',
          tipe === 'peringatan' && 'border-[#FED7AA]',
          tipe === 'info' && 'border-[#E5E7EB]',
        ]"
        role="status"
        aria-live="polite"
      >
        <div class="flex items-center gap-3 min-w-0">
          <!-- Ikon Sukses -->
          <div
            v-if="tipe === 'sukses'"
            class="w-7 h-7 rounded-lg bg-[#ECFDF3] text-[#166534] border border-[#BBF7D0] flex items-center justify-center shrink-0"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7" />
            </svg>
          </div>

          <!-- Ikon Galat -->
          <div
            v-else-if="tipe === 'galat'"
            class="w-7 h-7 rounded-lg bg-[#FEF2F2] text-[#B91C1C] border border-[#FECACA] flex items-center justify-center shrink-0"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </div>

          <!-- Ikon Peringatan/Info -->
          <div
            v-else
            class="w-7 h-7 rounded-lg bg-[#E9EEFD] text-[#1F4FE0] border border-[#C7D6FA] flex items-center justify-center shrink-0"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>

          <p class="text-xs md:text-sm font-medium leading-snug truncate text-[#0B0C0E]">
            {{ pesan }}
          </p>
        </div>

        <button
          type="button"
          class="min-h-[36px] min-w-[36px] -my-1 -mr-1 flex items-center justify-center text-[#636973] hover:text-[#0B0C0E] hover:bg-[#F3F4F6] cursor-pointer rounded-lg focus-visible:outline-2 focus-visible:outline-[#1F4FE0] transition-colors duration-150"
          aria-label="Tutup notifikasi"
          @click="tutup"
        >
          <span aria-hidden="true" class="text-lg leading-none">&times;</span>
        </button>
      </div>
    </Transition>
  </Teleport>
</template>
