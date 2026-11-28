<template>
  <div>
    <PageHeader eyebrow="Milestones & moments" subtitle="Birthdays, anniversaries, baptisms and dedications" title="Life Events">
      <template #actions>
        <v-btn
          v-if="auth.hasPermission('life_events.settings.manage')"
          aria-label="Life event settings"
          icon="mdi-cog-outline"
          variant="text"
          @click="settingsDialog = true"
        />

        <v-btn
          v-if="auth.hasPermission('life_events.manage')"
          color="primary"
          prepend-icon="mdi-plus"
          variant="flat"
          @click="createDialog = true"
        >
          Record event
        </v-btn>
      </template>
    </PageHeader>

    <v-card>
      <v-tabs v-model="tab" color="primary" show-arrows>
        <v-tab value="week">This week</v-tab>
        <v-tab value="month">This month</v-tab>
        <v-tab value="year">This year</v-tab>
        <v-tab value="records">All records</v-tab>
      </v-tabs>

      <v-divider />

      <v-card-text>
        <v-row class="mb-2">
          <v-col cols="12" md="4" sm="6">
            <v-select
              v-model="typeFilter"
              clearable
              hide-details
              item-title="label"
              item-value="code"
              :items="types"
              label="Filter by type"
            />
          </v-col>

          <v-col v-if="tab === 'records'" cols="12" md="4" sm="6">
            <v-select
              v-model="statusFilter"
              clearable
              hide-details
              :items="statusOptions"
              label="Status"
            />
          </v-col>
        </v-row>

        <v-alert v-if="loadError" class="mb-3" type="warning" variant="tonal">
          {{ loadError }}
          <v-btn size="small" variant="text" @click="reload">Retry</v-btn>
        </v-alert>

        <template v-if="tab === 'week' || tab === 'year'">
          <p v-if="upcoming" class="text-caption mb-3">
            {{ describeDay(upcoming.from) }} to {{ describeDay(upcoming.to) }}{{ tab === 'year' ? ` ${upcoming.to.slice(0, 4)}` : '' }}
            · church time ({{ upcoming.timeZone }})
          </p>

          <v-progress-linear v-if="loading" class="mb-2" indeterminate />
          <OccurrenceList :items="upcoming?.items ?? []" />
        </template>

        <LifeEventsCalendar v-else-if="tab === 'month'" :type="typeFilter" />

        <v-data-table-server
          v-else
          :headers="headers"
          item-value="id"
          :items="records"
          :items-length="total"
          :items-per-page="pageSize"
          :loading="loading"
          :page="page"
          @update:options="onOptions"
        >
          <template #item.typeLabel="{ item }">
            <router-link class="table-identity" :to="`/life-events/${item.id}`">
              <span class="table-monogram"><v-icon :icon="typeIcon(item.typeCode)" size="18" /></span>
              <span><strong>{{ item.typeLabel }}</strong><small>{{ item.description || 'View details' }}</small></span>
            </router-link>
          </template>

          <template #item.date="{ item }">{{ describeEventDate(item.date) }}</template>
          <template #item.people="{ item }">{{ item.people.map(person => person.name).join(' & ') }}</template>

          <template #item.status="{ item }">
            <v-chip :color="item.status === 'ACTIVE' ? 'success' : undefined" size="small" variant="tonal">
              {{ item.status === 'ACTIVE' ? 'Active' : 'Archived' }}
            </v-chip>
          </template>

          <template #item.actions="{ item }">
            <v-btn
              :aria-label="`Open ${item.typeLabel}`"
              icon="mdi-eye-outline"
              size="small"
              :to="`/life-events/${item.id}`"
              variant="text"
            />
          </template>

          <template #no-data>
            <EmptyState icon="mdi-calendar-star" text="Record a birthday, marriage, baptism or dedication to see it here." title="No life events" />
          </template>
        </v-data-table-server>
      </v-card-text>
    </v-card>

    <LifeEventFormDialog v-model="createDialog" :default-type="typeFilter ?? undefined" @saved="reload" />
    <SettingsDialog v-model="settingsDialog" @saved="reload" />
  </div>
</template>

<script lang="ts" setup>
  import type { EventStatus, LifeEvent, LifeEventType, Upcoming } from '@/lifeEvents/api'
  import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
  import { useRoute, useRouter } from 'vue-router'
  import EmptyState from '@/components/common/EmptyState.vue'
  import PageHeader from '@/components/common/PageHeader.vue'
  import { extractErrorMessage } from '@/composables/apiErrors'
  import { lifeEventsApi } from '@/lifeEvents/api'
  import LifeEventFormDialog from '@/lifeEvents/components/LifeEventFormDialog.vue'
  import LifeEventsCalendar from '@/lifeEvents/components/LifeEventsCalendar.vue'
  import OccurrenceList from '@/lifeEvents/components/OccurrenceList.vue'
  import SettingsDialog from '@/lifeEvents/components/SettingsDialog.vue'
  import { describeDay, describeEventDate, typeIcon } from '@/lifeEvents/presentation'
  import { useAuthStore } from '@/stores/auth'

  const tabs = ['week', 'month', 'year', 'records'] as const
  type Tab = typeof tabs[number]

  const auth = useAuthStore()
  const route = useRoute()
  const router = useRouter()

  const initial = tabs.find(name => name === route.query.tab) ?? 'week'
  const tab = ref<Tab>(initial)
  const typeFilter = ref<string | null>(null)
  const statusFilter = ref<EventStatus | null>(null)
  const types = ref<LifeEventType[]>([])
  const upcoming = ref<Upcoming | null>(null)
  const records = ref<LifeEvent[]>([])
  const total = ref(0)
  const page = ref(1)
  const pageSize = 25
  const loading = ref(false)
  const loadError = ref('')
  const createDialog = ref(false)
  const settingsDialog = ref(false)
  let controller: AbortController | null = null

  const statusOptions = [{ title: 'Active', value: 'ACTIVE' }, { title: 'Archived', value: 'ARCHIVED' }]
  const headers = [
    { title: 'Event', key: 'typeLabel', sortable: false },
    { title: 'Date', key: 'date', sortable: false },
    { title: 'People', key: 'people', sortable: false },
    { title: 'Status', key: 'status', sortable: false },
    { title: '', key: 'actions', sortable: false, align: 'end' },
  ] as const

  async function reload () {
    if (tab.value === 'month') return
    controller?.abort()
    const current = new AbortController()
    controller = current
    loading.value = true
    loadError.value = ''
    try {
      if (tab.value === 'records') {
        const result = await lifeEventsApi.list({ type: typeFilter.value ?? undefined, status: statusFilter.value ?? undefined, limit: pageSize, offset: (page.value - 1) * pageSize }, current.signal)
        if (current.signal.aborted) return
        records.value = result.items
        total.value = result.total
      } else {
        const result = await lifeEventsApi.upcoming({ scope: tab.value, type: typeFilter.value ?? undefined }, current.signal)
        if (current.signal.aborted) return
        upcoming.value = result
      }
    } catch (error) {
      if (current.signal.aborted) return
      loadError.value = extractErrorMessage(error, 'Unable to load life events.')
    } finally {
      if (!current.signal.aborted) loading.value = false
    }
  }

  function onOptions (options: { page: number }) {
    if (options.page === page.value) return
    page.value = options.page
    void reload()
  }

  watch(tab, name => {
    void router.replace({ query: { ...route.query, tab: name } })
    page.value = 1
    void reload()
  })
  watch([typeFilter, statusFilter], () => {
    page.value = 1
    void reload()
  })

  onMounted(async () => {
    try {
      types.value = await lifeEventsApi.types()
    } catch (error) {
      loadError.value = extractErrorMessage(error, 'Unable to load event types.')
    }
    await reload()
  })
  onBeforeUnmount(() => controller?.abort())
</script>
