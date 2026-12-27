<script setup>
/** 에셋의 입력 항목(fields)을 보고 폼 전체를 자동으로 만들어요. */
import FieldInput from './FieldInput.vue'

const props = defineProps({
  sectionType: { type: Object, required: true },
  modelValue: { type: Object, required: true },
  errors: { type: Object, default: () => ({}) },
})

const emit = defineEmits(['update:modelValue'])

function updateField(name, value) {
  emit('update:modelValue', { ...props.modelValue, [name]: value })
}
</script>

<template>
  <div class="section-form">
    <div class="section-form__help">
      <p v-if="sectionType.description" class="text-sm">{{ sectionType.description }}</p>
      <p class="text-muted text-xs">글자 안에 {기간}처럼 쓰면 페이지 설정의 변수 값으로 바뀝니다.</p>
    </div>

    <FieldInput
      v-for="field in sectionType.fields"
      :key="field.name"
      :field="field"
      :model-value="modelValue[field.name]"
      :errors="errors"
      :error-key="`content.${field.name}`"
      @update:model-value="(value) => updateField(field.name, value)"
    />
  </div>
</template>

<style scoped>
.section-form__help {
  margin-bottom: var(--space-5);
  padding: var(--space-3) var(--space-4);
  border-radius: var(--radius-md);
  background: var(--color-primary-50);
  color: var(--color-primary-700);
}
</style>
