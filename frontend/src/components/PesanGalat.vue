<script setup>
defineProps({
  judul: {
    type: String,
    default: '',
  },
  pesan: {
    type: String,
    required: true,
  },
  bisaDicobaLagi: {
    type: Boolean,
    default: false,
  },
  teksCobaLagi: {
    type: String,
    default: 'Coba Lagi',
  },
})

defineEmits(['cobaLagi'])
</script>

<template>
  <div
    class="w-full p-3.5 rounded-lg border border-rose-200 bg-rose-50/70 text-rose-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs"
    role="alert"
  >
    <div class="flex items-start gap-2.5">
      <svg
        class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
        aria-hidden="true"
      >
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
      </svg>
      <div>
        <h4 v-if="judul" class="text-xs font-semibold text-rose-950 mb-0.5">
          {{ judul }}
        </h4>
        <p class="text-xs text-rose-800 leading-snug">
          {{ pesan }}
        </p>
      </div>
    </div>

    <button
      v-if="bisaDicobaLagi"
      type="button"
      class="min-h-[36px] px-3 py-1.5 self-start sm:self-auto text-xs font-mono font-medium bg-rose-600 text-white rounded-md hover:bg-rose-700 cursor-pointer focus-visible:outline-2 focus-visible:outline-rose-600 shrink-0 shadow-2xs"
      @click="$emit('cobaLagi')"
    >
      {{ teksCobaLagi }}
    </button>
  </div>
</template>
