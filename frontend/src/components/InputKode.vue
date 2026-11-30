<script setup>
import { onMounted, ref } from 'vue'

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  },
  placeholder: {
    type: String,
    default: 'PJM-XXXXXX',
  },
  maksPanjang: {
    type: Number,
    default: 12,
  },
  dinonaktifkan: {
    type: Boolean,
    default: false,
  },
  id: {
    type: String,
    default: '',
  },
  fokusOtomatis: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['update:modelValue'])
const inputRef = ref(null)

onMounted(() => {
  if (props.fokusOtomatis && inputRef.value) {
    inputRef.value.focus()
  }
})

function onInput(e) {
  const kapital = (e.target.value || '').toUpperCase()
  emit('update:modelValue', kapital)
}
</script>

<template>
  <input
    :id="id || undefined"
    ref="inputRef"
    type="text"
    :value="modelValue"
    :maxlength="maksPanjang"
    :placeholder="placeholder"
    :disabled="dinonaktifkan"
    class="w-full min-h-[52px] px-4 text-center font-mono text-lg md:text-xl font-bold tracking-widest text-[#151815] bg-[#F3F4F0] border border-[#E2E4DD] rounded-2xl uppercase transition-all focus:bg-white focus:border-[#151815] focus:outline-none focus:ring-1 focus:ring-[#151815] disabled:bg-[#F3F4F0] disabled:opacity-50 disabled:cursor-not-allowed shadow-2xs placeholder:text-[#8E938A] placeholder:font-normal"
    autocomplete="off"
    autocapitalize="characters"
    spellcheck="false"
    @input="onInput"
  >
</template>
