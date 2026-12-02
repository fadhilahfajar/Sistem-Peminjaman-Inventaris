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
    class="w-full p-4 rounded-xl border border-[#FECACA] bg-[#FEF2F2] text-[#991B1B] flex flex-col sm:flex-row sm:items-center justify-between gap-3"
    role="alert"
  >
    <div class="flex items-start gap-2.5">
      <svg
        class="w-4 h-4 text-[#B91C1C] shrink-0 mt-0.5"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
        aria-hidden="true"
      >
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
      </svg>
      <div>
        <h4 v-if="judul" class="text-xs font-semibold text-[#7F1D1D] mb-0.5">
          {{ judul }}
        </h4>
        <p class="text-xs text-[#991B1B] leading-relaxed">
          {{ pesan }}
        </p>
      </div>
    </div>

    <button
      v-if="bisaDicobaLagi"
      type="button"
      class="min-h-[36px] px-4 py-1.5 self-start sm:self-auto text-xs font-medium bg-[#B91C1C] text-white rounded-full hover:bg-[#991B1B] transition-colors duration-150 cursor-pointer focus-visible:outline-2 focus-visible:outline-[#B91C1C] shrink-0"
      @click="$emit('cobaLagi')"
    >
      {{ teksCobaLagi }}
    </button>
  </div>
</template>
