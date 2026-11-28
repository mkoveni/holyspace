<template>
  <div v-if="event">
    <PageHeader eyebrow="Milestones & moments" :subtitle="describeEventDate(event.date)" :title="`${event.typeLabel} · ${names}`">
      <template #actions>
        <v-btn prepend-icon="mdi-arrow-left" to="/life-events" variant="text">Back</v-btn>

        <template v-if="auth.hasPermission('life_events.manage')">
          <v-btn v-if="event.status === 'ACTIVE'" prepend-icon="mdi-pencil-outline" variant="tonal" @click="editDialog = true">Edit</v-btn>

          <v-btn
            v-if="event.status === 'ACTIVE'"
            color="error"
            :loading="busy"
            prepend-icon="mdi-archive-outline"
            variant="tonal"
            @click="archive"
          >
            Archive
          </v-btn>

          <v-btn
            v-else
            color="success"
            :loading="busy"
            prepend-icon="mdi-restore"
            variant="tonal"
            @click="restore"
          >Restore</v-btn>
        </template>
      </template>
    </PageHeader>

    <v-alert v-if="actionError" class="mb-4" type="error" variant="tonal">{{ actionError }}</v-alert>

    <v-row>
      <v-col cols="12" md="7">
        <v-card>
          <v-card-title class="d-flex align-center justify-space-between">
            Details
            <v-chip :color="event.status === 'ACTIVE' ? 'success' : undefined" size="small" variant="tonal">
              {{ event.status === 'ACTIVE' ? 'Active' : 'Archived' }}
            </v-chip>
          </v-card-title>

          <v-divider />

          <v-card-text>
            <dl class="detail-grid">
              <div class="detail-field"><dt>Event type</dt><dd>{{ event.typeLabel }}</dd></div>

              <div class="detail-field">
                <dt>Date</dt>
                <dd>{{ describeEventDate(event.date) }}<small v-if="!event.yearKnown" class="text-medium-emphasis"> (year not recorded)</small></dd>
              </div>

              <div v-if="event.description" class="detail-field"><dt>Description</dt><dd>{{ event.description }}</dd></div>

              <div v-if="event.notes !== null" class="detail-field">
                <dt>Visible to</dt>
                <dd>{{ event.visibility === 'STAFF' ? 'Everyone who can see life events' : 'Only people who can read private notes' }}</dd>
              </div>
            </dl>

            <div v-if="event.notes !== null" class="detail-note">
              <span class="detail-label">Private notes</span>
              <p>{{ event.notes || 'No notes recorded for this event.' }}</p>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" md="5">
        <v-card>
          <v-card-title>{{ event.people.length > 1 ? 'People' : 'Person' }}</v-card-title>
          <v-divider />

          <v-list>
            <v-list-item
              v-for="person in event.people"
              :key="person.id"
              :title="person.name"
              :to="auth.hasPermission('people.read') ? `/people/${person.id}` : undefined"
            >
              <template #prepend><v-icon color="primary" icon="mdi-account-outline" /></template>
            </v-list-item>
          </v-list>
        </v-card>
      </v-col>
    </v-row>

    <LifeEventFormDialog v-model="editDialog" :event="event" @saved="load" />
  </div>

  <v-alert v-else-if="loadError" type="warning" variant="tonal">
    {{ loadError }}
    <v-btn size="small" variant="text" @click="load">Retry</v-btn>
    <v-btn size="small" to="/life-events" variant="text">Back to life events</v-btn>
  </v-alert>

  <v-skeleton-loader v-else type="article" />
</template>

<script lang="ts" setup>
  import type { LifeEvent } from '@/lifeEvents/api'
  import { computed, onMounted, ref, watch } from 'vue'
  import PageHeader from '@/components/common/PageHeader.vue'
  import { extractErrorMessage } from '@/composables/apiErrors'
  import { lifeEventsApi } from '@/lifeEvents/api'
  import LifeEventFormDialog from '@/lifeEvents/components/LifeEventFormDialog.vue'
  import { describeEventDate } from '@/lifeEvents/presentation'
  import { useAuthStore } from '@/stores/auth'
  import { useUiStore } from '@/stores/ui'

  const props = defineProps<{ id: string }>()

  const auth = useAuthStore()
  const ui = useUiStore()
  const event = ref<LifeEvent | null>(null)
  const editDialog = ref(false)
  const busy = ref(false)
  const loadError = ref('')
  const actionError = ref('')
  const names = computed(() => event.value?.people.map(person => person.name).join(' & ') ?? '')

  async function load () {
    loadError.value = ''
    try {
      event.value = await lifeEventsApi.get(props.id)
    } catch (error) {
      event.value = null
      loadError.value = extractErrorMessage(error, 'Unable to load this life event.')
    }
  }

  async function run (action: (current: LifeEvent) => Promise<void>, done: string) {
    if (!event.value || busy.value) return
    busy.value = true
    actionError.value = ''
    try {
      await action(event.value)
      ui.notifySuccess(done)
      await load()
    } catch (error) {
      actionError.value = extractErrorMessage(error, 'That change could not be saved. Refresh and try again.')
    } finally {
      busy.value = false
    }
  }

  async function archive () {
    const confirmed = await ui.confirmAction({
      title: 'Archive this life event?',
      message: 'It will no longer appear in calendars or the daily email. The person is not affected, and you can restore it later.',
      confirmText: 'Archive',
      color: 'error',
    })
    if (confirmed) await run(current => lifeEventsApi.archive(current), 'Life event archived.')
  }

  const restore = () => run(current => lifeEventsApi.restore(current), 'Life event restored.')

  watch(() => props.id, load)
  onMounted(load)
</script>
