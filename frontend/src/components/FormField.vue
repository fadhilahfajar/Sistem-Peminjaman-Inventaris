<script setup>
defineProps({
  id: {
    type: String,
    default: '',
  },
  label: {
    type: String,
    required: true,
  },
  wajib: {
    type: Boolean,
    default: false,
  },
  galat: {
    type: String,
    default: '',
  },
  bantuan: {
    type: String,
    default: '',
  },
})
</script>

<template>
  <div class="flex flex-col gap-2 w-full">
    <label
      v-if="label"
      :for="id || undefined"
      class="text-xs font-medium text-[#1F1B16] flex items-center justify-between"
    >
      <span>
        {{ label }}
        <span v-if="wajib" class="text-[#B9382C] font-medium ml-0.5" aria-hidden="true">*</span>
      </span>
    </label>

    <div class="relative">
      <slot :id="id" :aria-describedby="galat ? `${id}-error` : bantuan ? `${id}-help` : undefined" />
    </div>

    <p
      v-if="bantuan && !galat"
      :id="id ? `${id}-help` : undefined"
      class="text-xs text-[#7B7266] font-normal leading-relaxed"
    >
      {{ bantuan }}
    </p>

    <p
      v-if="galat"
      :id="id ? `${id}-error` : undefined"
      class="text-xs font-medium text-[#B9382C] flex items-center gap-1.5 mt-0.5"
      role="alert"
    >
      <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
      </svg>
      <span>{{ galat }}</span>
    </p>
  </div>
</template>
