<template>
  <label class="field">
    <span class="field-label">{{ label }}</span>
    <span class="field-box" :class="{ 'field-box--focus': focused }">
      <ion-icon :icon="icon" />
      <ion-input
        :value="modelValue"
        :type="resolvedType"
        :placeholder="placeholder"
        :autocomplete="autocomplete"
        :required="required"
        @ion-input="$emit('update:modelValue', $event.detail.value ?? '')"
        @ion-focus="focused = true"
        @ion-blur="focused = false"
      />
      <button
        v-if="type === 'password'"
        type="button"
        class="field-toggle"
        :aria-label="reveal ? t('auth.hidePassword') : t('auth.showPassword')"
        @click="reveal = !reveal"
      >
        <ion-icon :icon="reveal ? eyeOffOutline : eyeOutline" />
      </button>
    </span>
  </label>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { IonIcon, IonInput } from '@ionic/vue';
import { eyeOffOutline, eyeOutline } from 'ionicons/icons';
import type { AutocompleteTypes } from '@ionic/core';

const { t } = useI18n();

const props = withDefaults(defineProps<{
  modelValue: string;
  label: string;
  icon: string;
  type?: 'text' | 'email' | 'password' | 'tel';
  placeholder?: string;
  autocomplete?: AutocompleteTypes;
  required?: boolean;
}>(), {
  type: 'text',
  placeholder: '',
  autocomplete: 'off',
  required: false,
});

defineEmits<{ 'update:modelValue': [value: string] }>();

const focused = ref(false);
const reveal = ref(false);
const resolvedType = computed(() => (props.type === 'password' && reveal.value ? 'text' : props.type));
</script>

<style scoped>
.field {
  display: block;
  margin-bottom: var(--app-space-md);
}

.field-label {
  display: block;
  font-size: 12.5px;
  font-weight: 600;
  color: var(--app-ink-soft);
  margin-bottom: 6px;
}

.field-box {
  display: flex;
  align-items: center;
  gap: 10px;
  height: 50px;
  padding: 0 14px;
  background: var(--ion-background-color);
  border: 1.5px solid var(--app-line);
  border-radius: var(--app-radius-md);
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.field-box ion-icon:first-child {
  flex: none;
  font-size: 18px;
  color: var(--app-ink-soft);
}

.field-box ion-input {
  flex: 1;
  --padding-start: 0;
  --padding-end: 0;
  --placeholder-color: #9aaba5;
  font-size: 15px;
}

.field-box--focus {
  border-color: var(--ion-color-primary);
  box-shadow: 0 0 0 3px rgba(var(--ion-color-primary-rgb), 0.12);
}

.field-toggle {
  flex: none;
  background: none;
  border: none;
  padding: 4px;
  color: var(--app-ink-soft);
  font-size: 17px;
  line-height: 1;
}
</style>
