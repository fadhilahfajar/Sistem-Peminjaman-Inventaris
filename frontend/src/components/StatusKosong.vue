<script setup>
defineProps({
  judul: {
    type: String,
    default: 'Belum ada data',
  },
  pesan: {
    type: String,
    default: '',
  },
})
</script>

<template>
  <div class="flex flex-col items-center justify-center p-8 md:p-10 text-center bg-zinc-50/60 border border-dashed border-zinc-200 rounded-xl w-full">
    <div class="w-9 h-9 mb-2.5 rounded-lg bg-zinc-100 flex items-center justify-center text-zinc-400 border border-zinc-200/80">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
      </svg>
    </div>

    <h3 class="text-xs md:text-sm font-semibold text-zinc-800">
      {{ judul }}
    </h3>

    <p v-if="pesan" class="mt-1 text-xs text-zinc-500 max-w-sm leading-relaxed">
      {{ pesan }}
    </p>

    <div v-if="$slots.default" class="mt-3.5 flex items-center gap-2">
      <slot />
    </div>
  </div>
</template>
