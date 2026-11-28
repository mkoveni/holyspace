<template>
  <section class="directory-surface cal">
    <header class="cal__bar">
      <div class="cal__nav">
        <v-btn
          aria-label="Previous month"
          density="comfortable"
          icon="mdi-chevron-left"
          variant="tonal"
          @click="shift(-1)"
        />

        <v-btn
          aria-label="Next month"
          density="comfortable"
          icon="mdi-chevron-right"
          variant="tonal"
          @click="shift(1)"
        />

        <v-btn
          class="ml-1"
          variant="tonal"
          @click="today"
        >
          Today
        </v-btn>
      </div>

      <h2
        aria-live="polite"
        class="cal__title"
      >
        {{ monthTitle }}
      </h2>

      <div class="cal__filters">
        <v-text-field
          v-model="search"
          clearable
          density="compact"
          hide-details
          label="Search events"
          prepend-inner-icon="mdi-magnify"
        />

        <v-select
          v-model="status"
          clearable
          density="compact"
          hide-details
          :items="[
            { title: 'Scheduled', value: 'SCHEDULED' },
            { title: 'Cancelled', value: 'CANCELLED' },
          ]"
          label="Status"
        />
      </div>
    </header>

    <v-progress-linear
      :active="loading"
      aria-label="Loading occurrences"
      class="cal__progress"
      height="2"
      indeterminate
    />

    <v-alert
      v-if="error"
      class="ma-4"
      type="error"
      variant="tonal"
    >
      {{ error }}
    </v-alert>

    <div class="cal__body">
      <div
        aria-label="Month calendar"
        class="cal__grid"
        role="grid"
      >
        <div
          v-for="name in weekdays"
          :key="name"
          class="cal__weekday"
          role="columnheader"
        >
          {{ name }}
        </div>

        <div
          v-for="cell in cells"
          :key="cell.key"
          class="cal__cell"
          :class="{
            'cal__cell--outside': !cell.inMonth,
            'cal__cell--today': cell.key === todayKey,
            'cal__cell--selected': cell.key === selected,
          }"
          role="gridcell"
          @click="select(cell.key)"
        >
          <button
            :aria-label="cell.label"
            :aria-pressed="cell.key === selected"
            class="cal__day"
            type="button"
            @click.stop="select(cell.key)"
          >
            {{ cell.day }}
          </button>

          <ul
            v-if="cell.items.length > 0"
            class="cal__pills"
          >
            <li
              v-for="item in cell.items.slice(0, 3)"
              :key="item.occurrence.id"
            >
              <RouterLink
                class="cal__pill"
                :class="{
                  'cal__pill--cancelled': item.occurrence.status === 'CANCELLED',
                }"
                :style="{ '--pill': tone(item.type) }"
                :title="item.title"
                :to="'/events/occurrences/' + item.occurrence.id"
                @click.stop
              >
                <span class="cal__pill-time">{{ time(item) }}</span>
                <span class="cal__pill-title">{{ item.title }}</span>
              </RouterLink>
            </li>

            <li v-if="cell.items.length > 3">
              <button
                class="cal__more"
                type="button"
                @click.stop="select(cell.key)"
              >
                +{{ cell.items.length - 3 }} more
              </button>
            </li>
          </ul>

          <span
            v-if="cell.items.length > 0"
            aria-hidden="true"
            class="cal__dots"
          >
            <i
              v-for="item in cell.items.slice(0, 4)"
              :key="item.occurrence.id"
              :style="{ '--pill': tone(item.type) }"
            />
          </span>
        </div>
      </div>

      <aside
        aria-label="Day agenda"
        class="cal__panel"
      >
        <div class="d-flex align-center ga-2 mb-3">
          <div class="mr-auto">
            <span class="directory-eyebrow">{{
              selected ? 'SELECTED DAY' : 'COMING UP'
            }}</span>

            <h3 class="cal__panel-title">
              {{ selected ? longDay(selected) : 'Next gatherings' }}
            </h3>
          </div>

          <v-btn
            v-if="selected"
            aria-label="Clear day selection"
            density="comfortable"
            icon="mdi-close"
            variant="text"
            @click="selected = ''"
          />
        </div>

        <article
          v-for="item in agenda"
          :key="item.occurrence.id"
          class="cal__item"
          :style="{ '--pill': tone(item.type) }"
        >
          <div class="d-flex align-center ga-2 mb-1">
            <span class="cal__item-time">
              {{ selected ? time(item) : shortDate(item) + ' · ' + time(item) }}
            </span>

            <v-chip
              v-if="item.occurrence.status === 'CANCELLED'"
              color="warning"
              size="x-small"
            >
              Cancelled
            </v-chip>
          </div>

          <h3 class="cal__item-title">{{ item.title }}</h3>

          <p class="directory-muted cal__item-meta">
            <v-icon
              icon="mdi-map-marker-outline"
              size="16"
            />
            {{ item.occurrence.venueName }}
          </p>

          <p
            v-if="item.registrations.confirmed + item.registrations.waitlisted > 0"
            class="directory-muted cal__item-meta"
          >
            <v-icon
              icon="mdi-account-multiple-outline"
              size="16"
            />
            {{ item.registrations.confirmed }} confirmed
            <template v-if="item.registrations.waitlisted > 0">
              · {{ item.registrations.waitlisted }} waitlisted
            </template>
          </p>

          <div class="d-flex ga-2 flex-wrap mt-2">
            <v-btn
              color="primary"
              size="small"
              :to="'/events/occurrences/' + item.occurrence.id"
              variant="tonal"
            >
              Open occurrence
            </v-btn>

            <v-btn
              size="small"
              :to="'/events/' + item.occurrence.eventId"
              variant="text"
            >
              Event details
            </v-btn>
          </div>
        </article>

        <div
          v-if="!loading && agenda.length === 0"
          class="cal__empty"
        >
          <v-icon
            color="primary"
            icon="mdi-calendar-blank-outline"
            size="36"
          />

          <p class="mt-2">
            {{
              selected
                ? 'Nothing is scheduled for this day.'
                : 'No upcoming gatherings in the next 90 days.'
            }}
          </p>
        </div>
      </aside>
    </div>
  </section>
</template>
<script setup lang="ts">
  import { computed, onMounted, ref, watch } from 'vue'
  import { type CalendarItem, errorMessage, eventApi } from '../api'

  type Cell = {
    key: string
    day: number
    inMonth: boolean
    label: string
    items: CalendarItem[]
  }

  const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
  const TONES = [
    'rgb(var(--v-theme-primary))',
    'rgb(var(--v-theme-info))',
    'rgb(var(--v-theme-success))',
    'rgb(var(--v-theme-secondary))',
    'rgb(var(--v-theme-warning))',
  ]
  const PAGE = 100
  const weekdays = WEEKDAYS

  function keyOf (date: Date) {
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    return `${date.getFullYear()}-${month}-${day}`
  }
  function parseKey (key: string) {
    const [y, m, d] = key.split('-').map(Number)
    return new Date(y, m - 1, d)
  }
  // The day an occurrence belongs to is its own church-local day, not the viewer's.
  function dayOf (item: CalendarItem) {
    return new Intl.DateTimeFormat('en-CA', {
      timeZone: item.occurrence.timeZone,
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
    }).format(new Date(item.occurrence.startsAt))
  }
  function time (item: CalendarItem) {
    return new Date(item.occurrence.startsAt).toLocaleTimeString(undefined, {
      hour: 'numeric',
      minute: '2-digit',
      timeZone: item.occurrence.timeZone,
    })
  }
  function shortDate (item: CalendarItem) {
    return new Date(item.occurrence.startsAt).toLocaleDateString(undefined, {
      weekday: 'short',
      day: 'numeric',
      month: 'short',
      timeZone: item.occurrence.timeZone,
    })
  }
  function longDay (key: string) {
    return parseKey(key).toLocaleDateString(undefined, {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
    })
  }
  function tone (type: string) {
    let hash = 0
    for (const char of type) hash = (hash * 31 + char.codePointAt(0)!) % 997
    return TONES[hash % TONES.length]
  }

  const now = new Date(),
        todayKey = keyOf(now),
        cursor = ref(new Date(now.getFullYear(), now.getMonth(), 1)),
        search = ref(''),
        status = ref<string | null>(null),
        selected = ref(''),
        entries = ref<CalendarItem[]>([]),
        upcoming = ref<CalendarItem[]>([]),
        loading = ref(false),
        error = ref('')

  const monthTitle = computed(() =>
    cursor.value.toLocaleDateString(undefined, {
      month: 'long',
      year: 'numeric',
    }),
  )
  const gridStart = computed(() => {
    const first = cursor.value
    return new Date(first.getFullYear(), first.getMonth(), 1 - first.getDay())
  })
  const byDay = computed(() => {
    const map = new Map<string, CalendarItem[]>()
    for (const item of entries.value) {
      const key = dayOf(item)
      map.set(key, [...(map.get(key) ?? []), item])
    }
    for (const list of map.values()) {
      list.sort((a, b) => a.occurrence.startsAt.localeCompare(b.occurrence.startsAt))
    }
    return map
  })
  const cells = computed<Cell[]>(() => {
    const start = gridStart.value
    return Array.from({ length: 42 }, (_, index) => {
      const date = new Date(start.getFullYear(), start.getMonth(), start.getDate() + index)
      const key = keyOf(date)
      const items = byDay.value.get(key) ?? []
      const count = items.length
      return {
        key,
        day: date.getDate(),
        inMonth: date.getMonth() === cursor.value.getMonth(),
        label:
          longDay(key)
          + (count === 0 ? '' : `, ${count} ${count === 1 ? 'event' : 'events'}`),
        items,
      }
    })
  })
  const agenda = computed(() =>
    selected.value ? (byDay.value.get(selected.value) ?? []) : upcoming.value,
  )

  let generation = 0
  async function fetchAll (from: Date, until: Date, limit = PAGE, max = 10) {
    const items: CalendarItem[] = []
    for (let page = 0; page < max; page++) {
      const result = await eventApi.calendar({
        from: from.toISOString(),
        until: until.toISOString(),
        search: search.value || undefined,
        status: status.value || undefined,
        limit,
        offset: page * limit,
      })
      items.push(...result.occurrences)
      if (items.length >= result.total || result.occurrences.length === 0) break
    }
    return items
  }
  async function load () {
    const current = ++generation
    loading.value = true
    error.value = ''
    try {
      const start = gridStart.value
      const end = new Date(start.getFullYear(), start.getMonth(), start.getDate() + 42)
      const soon = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 90)
      const [month, next] = await Promise.all([
        fetchAll(start, end),
        fetchAll(new Date(now.getFullYear(), now.getMonth(), now.getDate()), soon, 5, 1),
      ])
      if (current !== generation) return
      entries.value = month
      upcoming.value = next.filter(item => item.occurrence.status === 'SCHEDULED')
    } catch (error_) {
      if (current === generation) error.value = errorMessage(error_)
    } finally {
      if (current === generation) loading.value = false
    }
  }
  function shift (months: number) {
    cursor.value = new Date(cursor.value.getFullYear(), cursor.value.getMonth() + months, 1)
    selected.value = ''
  }
  function today () {
    cursor.value = new Date(now.getFullYear(), now.getMonth(), 1)
    selected.value = todayKey
  }
  function select (key: string) {
    selected.value = selected.value === key ? '' : key
    const date = parseKey(key)
    if (date.getMonth() !== cursor.value.getMonth()) {
      cursor.value = new Date(date.getFullYear(), date.getMonth(), 1)
    }
  }

  let timer: ReturnType<typeof setTimeout> | undefined
  watch([search, status], () => {
    clearTimeout(timer)
    timer = setTimeout(load, 300)
  })
  watch(cursor, load)
  onMounted(load)
  defineExpose({ load })
</script>
<style scoped>
  .cal {
    margin-bottom: 24px;
  }
  .cal__bar {
    display: grid;
    grid-template-columns: auto 1fr auto;
    align-items: center;
    gap: 12px 24px;
    padding: 18px 24px;
  }
  .cal__nav {
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .cal__title {
    font-size: 1.5rem;
    font-weight: 700;
    letter-spacing: -0.01em;
    margin: 0;
  }
  .cal__filters {
    display: flex;
    gap: 10px;
  }
  .cal__filters > * {
    width: 200px;
  }
  .cal__progress {
    margin: 0;
  }
  .cal__body {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 320px;
    border-top: 1px solid rgba(var(--v-theme-on-surface), 0.08);
  }
  .cal__grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
  }
  .cal__weekday {
    padding: 10px 12px;
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    opacity: 0.6;
    border-bottom: 1px solid rgba(var(--v-theme-on-surface), 0.08);
  }
  .cal__cell {
    position: relative;
    min-height: 112px;
    padding: 6px 6px 8px;
    border-right: 1px solid rgba(var(--v-theme-on-surface), 0.06);
    border-bottom: 1px solid rgba(var(--v-theme-on-surface), 0.06);
    cursor: pointer;
    transition: background-color 0.15s;
  }
  .cal__cell:nth-child(7n + 7) {
    border-right: 0;
  }
  .cal__cell:hover {
    background: rgba(var(--v-theme-primary), 0.04);
  }
  .cal__cell--outside {
    background: rgba(var(--v-theme-on-surface), 0.025);
  }
  .cal__cell--outside .cal__day {
    opacity: 0.4;
  }
  .cal__cell--selected {
    background: rgba(var(--v-theme-primary), 0.08);
    box-shadow: inset 0 0 0 2px rgb(var(--v-theme-primary));
  }
  .cal__day {
    display: inline-grid;
    place-items: center;
    min-width: 28px;
    height: 28px;
    padding: 0 6px;
    border-radius: 14px;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
  }
  .cal__day:focus-visible {
    outline: 2px solid rgb(var(--v-theme-primary));
    outline-offset: 2px;
  }
  .cal__cell--today .cal__day {
    background: rgb(var(--v-theme-primary));
    color: rgb(var(--v-theme-on-primary));
  }
  .cal__pills {
    list-style: none;
    margin: 4px 0 0;
    padding: 0;
    display: grid;
    gap: 3px;
  }
  .cal__pill {
    display: flex;
    gap: 6px;
    align-items: baseline;
    padding: 2px 7px;
    border-radius: 6px;
    border-left: 3px solid var(--pill);
    background: color-mix(in srgb, var(--pill) 14%, transparent);
    color: inherit;
    font-size: 0.74rem;
    line-height: 1.5;
    text-decoration: none;
    overflow: hidden;
  }
  .cal__pill:hover {
    background: color-mix(in srgb, var(--pill) 26%, transparent);
  }
  .cal__pill-time {
    flex: none;
    opacity: 0.7;
    font-variant-numeric: tabular-nums;
  }
  .cal__pill-title {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-weight: 600;
  }
  .cal__pill--cancelled {
    opacity: 0.55;
  }
  .cal__pill--cancelled .cal__pill-title {
    text-decoration: line-through;
  }
  .cal__more {
    padding: 0 7px;
    font-size: 0.72rem;
    font-weight: 600;
    opacity: 0.7;
    cursor: pointer;
  }
  .cal__dots {
    display: none;
  }
  .cal__panel {
    padding: 20px;
    border-left: 1px solid rgba(var(--v-theme-on-surface), 0.08);
    background: rgba(var(--v-theme-on-surface), 0.02);
    max-height: 720px;
    overflow: auto;
  }
  .cal__panel-title {
    font-size: 1.1rem;
    margin: 4px 0 0;
  }
  .cal__item {
    margin-bottom: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    border-left: 4px solid var(--pill);
    background: rgb(var(--v-theme-surface));
    box-shadow: 0 1px 8px rgba(var(--v-theme-on-surface), 0.06);
  }
  .cal__item-time {
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--pill);
  }
  .cal__item-title {
    font-size: 1rem;
    margin: 0 0 4px;
  }
  .cal__item-meta {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.82rem;
  }
  .cal__empty {
    padding: 28px 8px;
    text-align: center;
    opacity: 0.8;
  }
  @media (max-width: 1100px) {
    .cal__body {
      grid-template-columns: 1fr;
    }
    .cal__panel {
      border-left: 0;
      border-top: 1px solid rgba(var(--v-theme-on-surface), 0.08);
      max-height: none;
    }
    .cal__bar {
      grid-template-columns: 1fr;
    }
    .cal__filters > * {
      width: auto;
      flex: 1;
    }
  }
  @media (max-width: 720px) {
    .cal__bar {
      padding: 14px 16px;
    }
    .cal__cell {
      min-height: 58px;
      padding: 4px 2px;
      text-align: center;
    }
    .cal__weekday {
      padding: 8px 0;
      text-align: center;
    }
    .cal__pills {
      display: none;
    }
    .cal__dots {
      display: flex;
      justify-content: center;
      gap: 3px;
      margin-top: 2px;
    }
    .cal__dots i {
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: var(--pill);
    }
  }
</style>
