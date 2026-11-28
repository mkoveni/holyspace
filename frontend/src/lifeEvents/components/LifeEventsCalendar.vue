<template>
  <div class="life-calendar">
    <div class="life-calendar__bar">
      <h2 aria-live="polite" class="life-calendar__title">{{ monthNames[month - 1] }} {{ year }}</h2>

      <div class="life-calendar__nav">
        <v-btn
          aria-label="Previous month"
          icon="mdi-chevron-left"
          size="small"
          variant="text"
          @click="go(-1)"
        />

        <v-btn size="small" variant="tonal" @click="goToToday">Today</v-btn>

        <v-btn
          aria-label="Next month"
          icon="mdi-chevron-right"
          size="small"
          variant="text"
          @click="go(1)"
        />
      </div>
    </div>

    <v-alert
      v-if="error"
      class="mb-3"
      density="compact"
      type="warning"
      variant="tonal"
    >
      {{ error }}
      <v-btn size="small" variant="text" @click="load">Retry</v-btn>
    </v-alert>

    <v-progress-linear v-if="loading" class="mb-2" indeterminate />

    <table class="life-calendar__grid">
      <caption class="sr-only">Birthdays and anniversaries in {{ monthNames[month - 1] }} {{ year }}</caption>

      <thead>
        <tr>
          <th v-for="label in labels" :key="label" scope="col">{{ label }}</th>
        </tr>
      </thead>

      <tbody>
        <tr v-for="week in weeks" :key="week[0]!.iso">
          <td
            v-for="cell in week"
            :key="cell.iso"
            :class="{ 'is-outside': !cell.inMonth, 'is-today': cell.isToday }"
          >
            <span class="life-calendar__day">{{ cell.day }}</span>

            <template v-if="cell.inMonth">
              <router-link
                v-for="item in cell.items.slice(0, maxChips)"
                :key="item.eventId"
                class="life-calendar__chip"
                :title="`${occurrenceTitle(item)} · ${occurrenceSubtitle(item)}`"
                :to="`/life-events/${item.eventId}`"
              >
                <v-icon :icon="typeIcon(item.typeCode)" size="12" />
                <span>{{ occurrenceTitle(item) }}</span>
              </router-link>

              <span v-if="cell.items.length > maxChips" class="life-calendar__more">+{{ cell.items.length - maxChips }} more</span>
              <span v-if="cell.items.length > 0" aria-hidden="true" class="life-calendar__dots">{{ '•'.repeat(Math.min(cell.items.length, 3)) }}</span>
            </template>
          </td>
        </tr>
      </tbody>
    </table>

    <h3 class="life-calendar__agenda-title">This month</h3>
    <OccurrenceList :empty-text="`No birthdays or anniversaries in ${monthNames[month - 1]}.`" :items="items" />
  </div>
</template>

<script lang="ts" setup>
  import type { Occurrence } from '../api'
  import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
  import { extractErrorMessage } from '@/composables/apiErrors'
  import { lifeEventsApi } from '../api'
  import { buildMonthGrid, monthNames, occurrenceSubtitle, occurrenceTitle, shiftMonth, typeIcon, weekdayLabels } from '../presentation'
  import OccurrenceList from './OccurrenceList.vue'

  const props = withDefaults(defineProps<{ type?: string | null, maxChips?: number }>(), { type: null, maxChips: 2 })

  const year = ref(new Date().getFullYear())
  const month = ref(new Date().getMonth() + 1)
  const today = ref('')
  const weekStart = ref(1)
  const items = ref<Occurrence[]>([])
  const loading = ref(false)
  const error = ref('')
  let controller: AbortController | null = null

  const labels = computed(() => weekdayLabels(weekStart.value))
  const weeks = computed(() => buildMonthGrid(year.value, month.value, weekStart.value, today.value, items.value))

  async function load () {
    controller?.abort()
    const current = new AbortController()
    controller = current
    loading.value = true
    error.value = ''
    try {
      const [upcoming, settings] = await Promise.all([
        lifeEventsApi.upcoming({ scope: 'month', year: year.value, month: month.value, type: props.type ?? undefined }, current.signal),
        lifeEventsApi.settings(),
      ])
      if (current.signal.aborted) return
      items.value = upcoming.items
      today.value = upcoming.today
      weekStart.value = settings.weekStart
    } catch (error_) {
      if (current.signal.aborted) return
      error.value = extractErrorMessage(error_, 'Unable to load the calendar.')
    } finally {
      if (!current.signal.aborted) loading.value = false
    }
  }

  function go (delta: number) {
    const next = shiftMonth(year.value, month.value, delta)
    year.value = next.year
    month.value = next.month
  }

  function goToToday () {
    // The church's own "today" comes from the server; the browser clock is only a fallback before the first load.
    const parts = today.value ? today.value.split('-').map(Number) : [new Date().getFullYear(), new Date().getMonth() + 1]
    year.value = parts[0]!
    month.value = parts[1]!
  }

  watch([year, month, () => props.type], load)
  onMounted(load)
  onBeforeUnmount(() => controller?.abort())
</script>

<style scoped>
.life-calendar__bar { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px; flex-wrap: wrap; }
.life-calendar__title { font-size: 18px; font-weight: 700; margin: 0; }
.life-calendar__nav { display: flex; align-items: center; gap: 4px; }
.life-calendar__grid { width: 100%; table-layout: fixed; border-collapse: collapse; }
.life-calendar__grid th { padding: 6px 4px; font-size: 12px; font-weight: 600; color: var(--workspace-muted); text-align: left; }
.life-calendar__grid td { height: 92px; padding: 4px 6px; vertical-align: top; border: 1px solid var(--workspace-border); overflow: hidden; }
.life-calendar__grid td.is-outside { background: rgba(0, 0, 0, 0.03); color: var(--workspace-muted); }
.life-calendar__grid td.is-today { box-shadow: inset 0 0 0 2px rgb(var(--v-theme-primary)); }
.life-calendar__day { display: block; font-size: 12px; font-weight: 600; margin-bottom: 2px; }
.life-calendar__chip { display: flex; align-items: center; gap: 4px; margin-top: 2px; padding: 1px 6px; font-size: 11px; line-height: 1.5; border-radius: 6px; background: var(--workspace-tint); color: var(--workspace-ink); text-decoration: none; overflow: hidden; }
.life-calendar__chip span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.life-calendar__chip:hover, .life-calendar__chip:focus-visible { outline: 2px solid var(--workspace-blue); }
.life-calendar__more { display: block; margin-top: 2px; font-size: 11px; color: var(--workspace-muted); }
.life-calendar__dots { display: none; color: rgb(var(--v-theme-primary)); line-height: 1; }
.life-calendar__agenda-title { margin: 24px 0 8px; font-size: 15px; }
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; }

/* On a phone the grid shows only a dot per busy day; the list underneath carries the detail. */
@media (max-width: 600px) {
  .life-calendar__grid td { height: 52px; padding: 2px 3px; }
  .life-calendar__chip, .life-calendar__more { display: none; }
  .life-calendar__dots { display: block; }
}
</style>
