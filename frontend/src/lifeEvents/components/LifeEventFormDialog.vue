<template>
  <FormDialog
    ref="formRef"
    v-model="model"
    :error="saveError"
    :loading="saving"
    size="md"
    :submit-label="isEdit ? 'Save changes' : 'Record event'"
    :title="isEdit ? 'Edit life event' : 'Record life event'"
    @submit="submit"
  >
    <v-row>
      <v-col cols="12">
        <v-select
          v-model="form.typeCode"
          :disabled="isEdit"
          item-title="label"
          item-value="code"
          :items="types"
          label="Event type"
          :loading="typesLoading"
          :rules="[required]"
        />
      </v-col>

      <v-col cols="12" sm="5">
        <v-select v-model="form.month" :items="monthOptions" label="Month" :rules="[required]" />
      </v-col>

      <v-col cols="6" sm="3">
        <v-text-field
          v-model.number="form.day"
          label="Day"
          max="31"
          min="1"
          :rules="[required, validDay]"
          type="number"
        />
      </v-col>

      <v-col cols="6" sm="4">
        <v-text-field
          v-model.number="form.year"
          hint="Leave blank if the year is not known"
          label="Year (optional)"
          max="2200"
          min="1800"
          persistent-hint
          :rules="[validYear]"
          type="number"
        />
      </v-col>

      <v-col cols="12">
        <template v-if="isBirthday && isEdit">
          <div class="text-body-2 font-weight-medium">{{ event?.people[0]?.name }}</div>

          <p class="text-caption mt-1">
            A birthday belongs to one person. To record it for someone else, archive this one and add a new one.
          </p>
        </template>

        <template v-else>
          <PersonPicker
            v-model="form.first"
            :initial-person="initialFirst"
            :label="selected && selected.maxParticipants > 1 ? 'First person' : 'Person'"
          />

          <PersonPicker
            v-if="selected && selected.maxParticipants > 1"
            v-model="form.second"
            class="mt-3"
            :exclude="form.first ? [form.first] : []"
            :initial-person="initialSecond"
            label="Second person (optional)"
          />

          <p v-if="peopleError" class="text-caption text-error mt-1" role="alert">{{ peopleError }}</p>

          <p v-else-if="selected && selected.maxParticipants > 1" class="text-caption mt-1">
            Add both people when both are in the system.
          </p>
        </template>
      </v-col>

      <v-col cols="12">
        <v-text-field v-model="form.description" counter="300" label="Description (optional)" maxlength="300" />
      </v-col>

      <template v-if="canReadNotes">
        <v-col cols="12">
          <v-textarea
            v-model="form.notes"
            counter="2000"
            label="Private notes (optional)"
            maxlength="2000"
            rows="3"
          />

          <p class="text-caption">Private notes are never included in emails.</p>
        </v-col>

        <v-col cols="12">
          <v-select v-model="form.visibility" :items="visibilityOptions" label="Who can see this event" />
        </v-col>
      </template>
    </v-row>
  </FormDialog>
</template>

<script lang="ts" setup>
  import type { EventInput, LifeEvent, LifeEventType, PersonRef } from '../api'
  import type { PersonSummary } from '@/directory/types'
  import { computed, reactive, ref, watch } from 'vue'
  import FormDialog from '@/components/common/FormDialog.vue'
  import { extractErrorMessage } from '@/composables/apiErrors'
  import PersonPicker from '@/directory/components/PersonPicker.vue'
  import { useAuthStore } from '@/stores/auth'
  import { useUiStore } from '@/stores/ui'
  import { required } from '@/utils/rules'
  import { lifeEventsApi } from '../api'
  import { monthOptions, parseEventDate, toEventDate, visibilityOptions } from '../presentation'

  const props = defineProps<{ modelValue: boolean, event?: LifeEvent | null, defaultType?: string }>()
  const emit = defineEmits<{ 'update:model-value': [value: boolean], 'saved': [id: string] }>()

  const auth = useAuthStore()
  const ui = useUiStore()
  const formRef = ref()
  const types = ref<LifeEventType[]>([])
  const typesLoading = ref(false)
  const saving = ref(false)
  const saveError = ref('')
  // One id per opening of the dialog: pressing Save again after a lost response returns the same event.
  let requestId = crypto.randomUUID()

  const model = computed({
    get: () => props.modelValue,
    set: value => emit('update:model-value', value),
  })
  const isEdit = computed(() => Boolean(props.event))
  const canReadNotes = computed(() => auth.hasPermission('life_events.notes.read'))
  const form = reactive({
    typeCode: '',
    month: 1,
    day: null as number | null,
    year: null as number | null,
    first: null as string | null,
    second: null as string | null,
    description: '',
    notes: '',
    visibility: 'STAFF' as EventInput['visibility'],
  })

  const selected = computed(() => types.value.find(type => type.code === form.typeCode))
  const isBirthday = computed(() => form.typeCode === 'BIRTHDAY')
  const personIds = computed(() => [form.first, form.second].flatMap(id => id ? [id] : []))
  const peopleError = ref('')
  // The picker shows a chosen person by name; when editing, only the name is known, so a stand-in carries it.
  const initialFirst = computed(() => stub(props.event?.people[0]))
  const initialSecond = computed(() => stub(props.event?.people[1]))

  function stub (person?: PersonRef): PersonSummary | undefined {
    if (!person) return undefined
    const words = person.name.split(' ')
    const lastName = words.length > 1 ? (words.pop() ?? '') : ''
    return { id: person.id, details: { firstName: words.join(' '), lastName } } as PersonSummary
  }

  function checkPeople () {
    const type = selected.value
    const count = personIds.value.length
    if (!type) return ''
    if (count < type.minParticipants) return `Choose at least ${type.minParticipants} ${type.minParticipants === 1 ? 'person' : 'people'}.`
    if (count > type.maxParticipants) return `Choose at most ${type.maxParticipants} ${type.maxParticipants === 1 ? 'person' : 'people'}.`
    return ''
  }

  function daysIn (month: number, year: number | null) {
    // With no year, February 29 is allowed: the date recurs and is observed on 28 February in common years.
    return new Date(Date.UTC(year ?? 2000, month, 0)).getUTCDate()
  }

  function validDay (value: number | null) {
    if (!value) return true
    return value >= 1 && value <= daysIn(form.month, form.year || null) ? true : 'That day does not exist in this month.'
  }

  function validYear (value: number | null) {
    if (!value) return true
    return value >= 1800 && value <= 2200 ? true : 'Enter a year from 1800 to 2200.'
  }

  async function loadTypes () {
    typesLoading.value = true
    try {
      types.value = await lifeEventsApi.types()
    } catch (error) {
      saveError.value = extractErrorMessage(error, 'Unable to load event types.')
    } finally {
      typesLoading.value = false
    }
  }

  watch(() => props.modelValue, open => {
    if (!open) return
    saveError.value = ''
    requestId = crypto.randomUUID()
    const parts = props.event ? parseEventDate(props.event.date) : null
    form.typeCode = props.event?.typeCode ?? props.defaultType ?? ''
    form.month = parts?.month ?? 1
    form.day = parts?.day ?? null
    form.year = parts?.year ?? null
    form.first = props.event?.people[0]?.id ?? null
    form.second = props.event?.people[1]?.id ?? null
    peopleError.value = ''
    form.description = props.event?.description ?? ''
    form.notes = props.event?.notes ?? ''
    form.visibility = props.event?.visibility ?? 'STAFF'
    void loadTypes()
  })

  async function submit () {
    if (saving.value) return
    const { valid } = await formRef.value.validate()
    peopleError.value = checkPeople()
    if (!valid || peopleError.value || form.day === null) return
    const input: EventInput = {
      typeCode: form.typeCode,
      date: toEventDate({ year: form.year || null, month: form.month, day: form.day }),
      personIds: personIds.value,
      description: form.description.trim(),
      // Someone without the notes permission never sees the notes, so they send nothing and the stored ones stay.
      notes: canReadNotes.value ? form.notes.trim() : null,
      visibility: canReadNotes.value ? form.visibility : null,
    }
    saving.value = true
    saveError.value = ''
    try {
      if (props.event) {
        await lifeEventsApi.edit(props.event, input)
        ui.notifySuccess('Life event updated.')
        emit('saved', props.event.id)
      } else {
        const id = await lifeEventsApi.record(input, requestId)
        ui.notifySuccess('Life event recorded.')
        emit('saved', id)
      }
      model.value = false
    } catch (error) {
      saveError.value = extractErrorMessage(error, 'Unable to save the life event.')
    } finally {
      saving.value = false
    }
  }
</script>
