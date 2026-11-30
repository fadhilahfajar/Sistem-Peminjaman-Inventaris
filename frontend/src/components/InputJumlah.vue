<script setup>
const props = defineProps({
  modelValue: {
    type: Number,
    default: 1,
  },
  min: {
    type: Number,
    default: 1,
  },
  max: {
    type: Number,
    default: 999,
  },
  dinonaktifkan: {
    type: Boolean,
    default: false,
  },
  id: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['update:modelValue'])

function ubah(nilai) {
  const target = Math.min(props.max, Math.max(props.min, Number(nilai) || props.min))
  emit('update:modelValue', target)
}

function kurangi() {
  if (props.dinonaktifkan || props.modelValue <= props.min) return
  ubah(props.modelValue - 1)
}

function tambahi() {
  if (props.dinonaktifkan || props.modelValue >= props.max) return
  ubah(props.modelValue + 1)
}

function onInput(e) {
  const parsed = parseInt(e.target.value, 10)
  if (!Number.isNaN(parsed)) {
    ubah(parsed)
  }
}
</script>

<template>
  <div class="inline-flex items-center border border-zinc-300 rounded-lg overflow-hidden bg-white shadow-2xs">
    <button
      type="button"
      :disabled="dinonaktifkan || modelValue <= min"
      class="min-w-[44px] min-h-[44px] flex items-center justify-center text-zinc-700 hover:bg-zinc-100 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors text-lg font-bold select-none focus-visible:outline-2 focus-visible:outline-zinc-800"
      aria-label="Kurangi jumlah"
      @click="kurangi"
    >
      &minus;
    </button>

    <input
      :id="id || undefined"
      type="number"
      :value="modelValue"
      :min="min"
      :max="max"
      :disabled="dinonaktifkan"
      class="w-16 min-h-[44px] text-center font-mono font-bold text-zinc-900 border-x border-zinc-200 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[var(--color-aksen)] [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none text-sm"
      @input="onInput"
      @blur="ubah($event.target.value)"
    >

    <button
      type="button"
      :disabled="dinonaktifkan || modelValue >= max"
      class="min-w-[44px] min-h-[44px] flex items-center justify-center text-zinc-700 hover:bg-zinc-100 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors text-lg font-bold select-none focus-visible:outline-2 focus-visible:outline-zinc-800"
      aria-label="Tambah jumlah"
      @click="tambahi"
    >
      +
    </button>
  </div>
</template>
