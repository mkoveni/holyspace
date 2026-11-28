<template>
  <FormDialog
    ref="formRef"
    v-model="model"
    :error="error"
    :loading="saving"
    size="md"
    subtitle="How weeks are counted and the daily birthdays and anniversaries email."
    title="Life event settings"
    @submit="submit"
  >
    <v-select
      v-model="form.weekStart"
      item-title="title"
      item-value="value"
      :items="weekdayOptions"
      label="Week starts on"
    />

    <v-autocomplete
      v-model="form.churchTimeZone"
      class="mt-2"
      hint="Today, birthdays, ages and giving dates across the system follow this zone."
      :items="zones"
      label="Church time zone"
      persistent-hint
      :rules="[value => !!value || 'Choose a time zone.']"
    />

    <div class="mb-4" />

    <h3 class="text-subtitle-1 font-weight-bold mb-1">Daily email</h3>

    <p class="text-caption mb-2">
      Sent each day to active staff accounts that hold the permission "Receive the daily birthdays and anniversaries email"
      (give it to a staff role under Roles). Each person gets only what they may see, and private notes are never included.
    </p>

    <v-switch v-model="form.digestEnabled" color="primary" hide-details label="Send the daily email" />

    <v-row v-if="form.digestEnabled" class="mt-1">
      <v-col cols="12" sm="4">
        <v-text-field v-model="form.digestSendTime" label="Send at" :rules="[required, validTime]" type="time" />
      </v-col>

      <v-col cols="12" sm="8">
        <v-autocomplete
          v-model="form.digestTimeZone"
          clearable
          hint="Leave empty to use the church time zone"
          :items="zones"
          label="Time zone for sending"
          persistent-hint
        />
      </v-col>

      <v-col cols="12">
        <v-switch v-model="form.digestSendEmpty" color="primary" hide-details label="Also send on days with no birthdays or anniversaries" />
      </v-col>
    </v-row>

    <template v-if="settings">
      <v-divider class="my-4" />

      <div class="d-flex align-center mb-2">
        <h3 class="text-subtitle-1 font-weight-bold mr-auto">Today's emails</h3>

        <v-btn
          :loading="logLoading"
          prepend-icon="mdi-refresh"
          size="small"
          variant="text"
          @click="loadLog"
        >Refresh</v-btn>
      </div>

      <p v-if="logError" class="text-caption text-error">{{ logError }}</p>
      <p v-else-if="log.length === 0 && !logLoading" class="text-caption">No emails have been prepared today yet.</p>

      <v-list v-else class="py-0" density="compact">
        <v-list-item v-for="entry in log" :key="entry.id" :subtitle="describeDigest(entry).label" :title="entry.recipient">
          <template #append>
            <v-chip :color="chipColor(describeDigest(entry).tone)" size="x-small" variant="tonal">
              {{ entry.eventCount }} {{ entry.eventCount === 1 ? 'event' : 'events' }}
            </v-chip>
          </template>
        </v-list-item>
      </v-list>
    </template>
  </FormDialog>
</template>

<script lang="ts" setup>
  import type { DigestEntry, Settings } from '../api'
  import { computed, reactive, ref, watch } from 'vue'
  import FormDialog from '@/components/common/FormDialog.vue'
  import { extractErrorMessage } from '@/composables/apiErrors'
  import { useUiStore } from '@/stores/ui'
  import { required } from '@/utils/rules'
  import { lifeEventsApi } from '../api'
  import { describeDigest, weekdayOptions } from '../presentation'

  const props = defineProps<{ modelValue: boolean }>()
  const emit = defineEmits<{ 'update:model-value': [value: boolean], 'saved': [] }>()

  const ui = useUiStore()
  const formRef = ref()
  const settings = ref<Settings | null>(null)
  const log = ref<DigestEntry[]>([])
  const saving = ref(false)
  const logLoading = ref(false)
  const error = ref('')
  const logError = ref('')
  const form = reactive({ weekStart: 1, digestEnabled: false, digestSendTime: '06:00', digestTimeZone: null as string | null, digestSendEmpty: false, churchTimeZone: 'Africa/Johannesburg' })
  const model = computed({ get: () => props.modelValue, set: value => emit('update:model-value', value) })
  const zones = (() => {
    try {
      return Intl.supportedValuesOf('timeZone')
    } catch {
      return ['Africa/Johannesburg', 'UTC']
    }
  })()

  const validTime = (value: string) => /^(?:[01]\d|2[0-3]):[0-5]\d$/.test(value) || 'Use a time such as 06:00.'

  function chipColor (tone: string) {
    return tone === 'neutral' ? undefined : tone
  }

  async function loadLog () {
    logLoading.value = true
    logError.value = ''
    try {
      log.value = await lifeEventsApi.digests()
    } catch (error_) {
      logError.value = extractErrorMessage(error_, 'Unable to load the delivery log.')
    } finally {
      logLoading.value = false
    }
  }

  watch(() => props.modelValue, async open => {
    if (!open) return
    error.value = ''
    try {
      const loaded = await lifeEventsApi.settings()
      settings.value = loaded
      form.weekStart = loaded.weekStart
      form.digestEnabled = loaded.digestEnabled
      form.digestSendTime = loaded.digestSendTime
      form.digestTimeZone = loaded.digestTimeZone
      form.digestSendEmpty = loaded.digestSendEmpty
      form.churchTimeZone = loaded.timeZone
      void loadLog()
    } catch (error_) {
      error.value = extractErrorMessage(error_, 'Unable to load the settings.')
    }
  })

  async function submit () {
    if (saving.value || !settings.value) return
    const { valid } = await formRef.value.validate()
    if (!valid) return
    saving.value = true
    error.value = ''
    try {
      await lifeEventsApi.saveSettings({ ...form, digestTimeZone: form.digestTimeZone || null }, settings.value.version)
      ui.notifySuccess('Settings saved.')
      emit('saved')
      model.value = false
    } catch (error_) {
      error.value = extractErrorMessage(error_, 'Unable to save the settings.')
    } finally {
      saving.value = false
    }
  }
</script>
