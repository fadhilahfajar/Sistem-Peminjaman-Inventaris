<script setup>
defineProps({
  teks: {
    type: String,
    default: 'Memuat data...',
  },
  tipe: {
    type: String,
    default: 'spinner',
    validator: (v) => ['spinner', 'skeleton'].includes(v),
  },
  baris: {
    type: Number,
    default: 3,
  },
})
</script>

<template>
  <div
    class="w-full flex flex-col items-center justify-center p-6 text-zinc-500 animate-fade-in"
    role="status"
    aria-live="polite"
  >
    <!-- Spinner mode -->
    <template v-if="tipe === 'spinner'">
      <div class="flex items-center gap-3">
        <svg
          class="animate-spin h-5 w-5 text-zinc-900"
          fill="none"
          viewBox="0 0 24 24"
          aria-hidden="true"
        >
          <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
          <path class="opacity-80" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
        </svg>
        <span class="text-xs font-mono font-medium text-zinc-600">{{ teks }}</span>
      </div>
    </template>

    <!-- Skeleton mode for tables / cards -->
    <template v-else>
      <div class="w-full space-y-2.5">
        <div
          v-for="i in baris"
          :key="i"
          class="h-10 skeleton-shimmer rounded-lg border border-zinc-200/60 w-full"
        />
        <span class="sr-only">{{ teks }}</span>
      </div>
    </template>
  </div>
</template>
