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
    class="w-full p-4 rounded-xl border border-[#F2CFCB] bg-[#FDF1EF] text-[#8F281E] flex flex-col sm:flex-row sm:items-center justify-between gap-3"
    role="alert"
  >
    <div class="flex items-start gap-2.5">
      <svg
        class="w-4 h-4 text-[#B9382C] shrink-0 mt-0.5"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
        aria-hidden="true"
      >
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
      </svg>
      <div>
        <h4 v-if="judul" class="text-xs font-medium text-[#752017] mb-0.5">
          {{ judul }}
        </h4>
        <p class="text-xs text-[#8F281E] leading-relaxed">
          {{ pesan }}
        </p>
      </div>
    </div>

    <button
      v-if="bisaDicobaLagi"
      type="button"
      class="min-h-[36px] px-3 py-1.5 self-start sm:self-auto text-xs font-medium bg-[#B9382C] text-[#FDFBF7] rounded-lg hover:bg-[#9D2E23] transition-colors duration-150 cursor-pointer focus-visible:outline-2 focus-visible:outline-[#B9382C] shrink-0"
      @click="$emit('cobaLagi')"
    >
      {{ teksCobaLagi }}
    </button>
  </div>
</template>
