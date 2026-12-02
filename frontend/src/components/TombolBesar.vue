<script setup>
defineProps({
  varian: {
    type: String,
    default: 'primer',
    validator: (v) => ['primer', 'sekunder', 'bahaya', 'sukses', 'aksen'].includes(v),
  },
  tipe: {
    type: String,
    default: 'button',
  },
  memuat: {
    type: Boolean,
    default: false,
  },
  dinonaktifkan: {
    type: Boolean,
    default: false,
  },
  ukuran: {
    type: String,
    default: 'besar',
    validator: (v) => ['besar', 'sedang', 'kecil'].includes(v),
  },
  lebarPenuh: {
    type: Boolean,
    default: false,
  },
})

defineEmits(['click'])
</script>

<template>
  <button
    :type="tipe"
    :disabled="dinonaktifkan || memuat"
    :class="[
      'inline-flex items-center justify-center font-medium transition-[background-color,border-color,color,transform] duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-pointer select-none border',
      'focus-visible:outline-2 focus-visible:outline-offset-2 active:scale-[0.98]',
      ukuran === 'besar'
        ? 'min-h-[48px] px-6 py-3 rounded-full text-sm md:text-base gap-2 shadow-[0_1px_2px_rgba(11,12,14,0.08)]'
        : ukuran === 'kecil'
          ? 'min-h-[32px] px-3 py-1 rounded-lg text-xs gap-1.5'
          : 'min-h-[40px] px-5 py-2 rounded-full text-xs md:text-sm gap-2',
      lebarPenuh ? 'w-full' : '',
      varian === 'aksen' && 'bg-[#1F4FE0] hover:bg-[#1840BD] active:bg-[#14359E] text-white border-[#1F4FE0] focus-visible:outline-[#1F4FE0]',
      varian === 'primer' && 'bg-[#0B0C0E] hover:bg-[#1E2128] active:bg-[#050608] text-white border-[#0B0C0E] focus-visible:outline-[#1F4FE0]',
      varian === 'sekunder' && 'bg-white hover:bg-[#F3F4F6] active:bg-[#E5E7EB] text-[#0B0C0E] border-[#E5E7EB] hover:border-[#D1D5DB] focus-visible:outline-[#1F4FE0]',
      varian === 'bahaya' && 'bg-[#B91C1C] hover:bg-[#991B1B] text-white border-[#B91C1C] focus-visible:outline-[#B91C1C]',
      varian === 'sukses' && 'bg-[#166534] hover:bg-[#14532D] text-white border-[#166534] focus-visible:outline-[#166534]',
      (dinonaktifkan || memuat) && '!opacity-50 !cursor-not-allowed !pointer-events-none !transform-none !shadow-none',
    ]"
    @click="$emit('click', $event)"
  >
    <svg
      v-if="memuat"
      class="animate-spin h-4 w-4 text-current shrink-0"
      fill="none"
      viewBox="0 0 24 24"
      aria-hidden="true"
    >
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
    </svg>
    <slot />
  </button>
</template>
