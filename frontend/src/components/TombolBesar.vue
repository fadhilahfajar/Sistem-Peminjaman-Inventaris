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
      'inline-flex items-center justify-center font-medium rounded-lg transition-all duration-120 cursor-pointer select-none border tracking-tight',
      'focus-visible:outline-2 focus-visible:outline-offset-2 active:scale-[0.99]',
      ukuran === 'besar'
        ? 'min-h-[50px] px-5 py-3 text-base md:text-lg gap-2.5 shadow-xs font-semibold'
        : ukuran === 'kecil'
          ? 'min-h-[32px] px-2.5 py-1 text-xs gap-1.5 shadow-2xs'
          : 'min-h-[38px] px-3.5 py-1.5 text-xs md:text-sm gap-2 shadow-2xs',
      lebarPenuh ? 'w-full' : '',
      varian === 'aksen' && 'bg-[#D8EA5E] hover:bg-[#C9DC4F] active:bg-[#B8CB40] text-[#151815] font-semibold border-[#D8EA5E] shadow-sm shadow-[#D8EA5E]/20 focus-visible:outline-[#151815]',
      varian === 'primer' && 'bg-[#151815] hover:bg-[#222922] active:bg-[#0D100D] text-white border-[#151815] shadow-xs focus-visible:outline-[#151815]',
      varian === 'sekunder' && 'bg-white hover:bg-[#F3F4F0] active:bg-[#E9EAE4] text-[#151815] border-[#E2E4DD] hover:border-[#CCD0C7] focus-visible:outline-[#151815]',
      varian === 'bahaya' && 'bg-rose-600 hover:bg-rose-700 text-white border-rose-600 hover:shadow-xs focus-visible:outline-rose-600',
      varian === 'sukses' && 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-600 hover:shadow-xs focus-visible:outline-emerald-600',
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
