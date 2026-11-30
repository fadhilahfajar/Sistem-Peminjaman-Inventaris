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
        class="fixed bottom-6 right-6 z-50 max-w-sm w-full p-3.5 rounded-xl shadow-xl border flex items-center justify-between gap-3 bg-white"
        :class="[
          tipe === 'sukses' && 'border-emerald-500/40 text-zinc-900',
          tipe === 'galat' && 'border-rose-500/40 text-zinc-900',
          tipe === 'peringatan' && 'border-amber-500/40 text-zinc-900',
          tipe === 'info' && 'border-zinc-300 text-zinc-900',
        ]"
        role="status"
        aria-live="polite"
      >
        <div class="flex items-center gap-3 min-w-0">
          <!-- Ikon Sukses -->
          <div
            v-if="tipe === 'sukses'"
            class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-200/70 flex items-center justify-center shrink-0"
          >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
            </svg>
          </div>

          <!-- Ikon Galat -->
          <div
            v-else-if="tipe === 'galat'"
            class="w-6 h-6 rounded-full bg-rose-50 text-rose-600 border border-rose-200/70 flex items-center justify-center shrink-0"
          >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </div>

          <!-- Ikon Peringatan/Info -->
          <div
            v-else
            class="w-6 h-6 rounded-full bg-zinc-100 text-zinc-700 border border-zinc-200 flex items-center justify-center shrink-0"
          >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>

          <p class="text-xs md:text-sm font-medium leading-snug truncate">
            {{ pesan }}
          </p>
        </div>

        <button
          type="button"
          class="min-h-[36px] min-w-[36px] -my-1 -mr-1 flex items-center justify-center text-zinc-400 hover:text-zinc-800 cursor-pointer rounded-lg focus-visible:outline-2 focus-visible:outline-zinc-500 transition-colors"
          aria-label="Tutup notifikasi"
          @click="tutup"
        >
          <span aria-hidden="true" class="text-lg leading-none">&times;</span>
        </button>
      </div>
    </Transition>
  </Teleport>
</template>
