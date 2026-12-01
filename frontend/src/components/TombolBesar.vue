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
        ? 'min-h-[48px] px-5 py-3 rounded-xl text-sm md:text-base gap-2 shadow-[0_1px_2px_rgba(31,27,22,0.06)]'
        : ukuran === 'kecil'
          ? 'min-h-[32px] px-3 py-1 rounded-lg text-xs gap-1.5'
          : 'min-h-[40px] px-4 py-2 rounded-lg text-xs md:text-sm gap-2',
      lebarPenuh ? 'w-full' : '',
      varian === 'aksen' && 'bg-[#A35A18] hover:bg-[#8C4B12] active:bg-[#783F0E] text-[#FDFBF7] border-[#965115] focus-visible:outline-[#A35A18]',
      varian === 'primer' && 'bg-[#1F1B16] hover:bg-[#2F2A24] active:bg-[#14110E] text-[#FDFBF7] border-[#1F1B16] focus-visible:outline-[#A35A18]',
      varian === 'sekunder' && 'bg-[#FDFBF7] hover:bg-[#F3EFE7] active:bg-[#EFEAE1] text-[#1F1B16] border-[#E6E0D5] hover:border-[#D6CEC1] focus-visible:outline-[#A35A18]',
      varian === 'bahaya' && 'bg-[#B9382C] hover:bg-[#9D2E23] text-[#FDFBF7] border-[#B9382C] focus-visible:outline-[#B9382C]',
      varian === 'sukses' && 'bg-[#2F6F4E] hover:bg-[#265C40] text-[#FDFBF7] border-[#2F6F4E] focus-visible:outline-[#2F6F4E]',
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
