<template>
  <div v-if="groups.length > 0" class="occurrences">
    <section v-for="group in groups" :key="group.on" class="occurrences__day">
      <h3 class="occurrences__heading">
        {{ describeDay(group.on) }}
        <v-chip
          v-if="group.items.some(item => item.isToday)"
          class="ml-2"
          color="primary"
          size="x-small"
          variant="flat"
        >Today</v-chip>
      </h3>

      <v-list class="py-0" density="comfortable">
        <v-list-item
          v-for="item in group.items"
          :key="item.eventId + item.on"
          :subtitle="occurrenceSubtitle(item)"
          :title="occurrenceTitle(item)"
          :to="`/life-events/${item.eventId}`"
        >
          <template #prepend>
            <v-avatar class="mr-3" color="primary" size="36" variant="tonal">
              <v-icon :icon="typeIcon(item.typeCode)" size="20" />
            </v-avatar>
          </template>
        </v-list-item>
      </v-list>
    </section>
  </div>

  <EmptyState v-else icon="mdi-calendar-blank-outline" :text="emptyText" title="Nothing to show" />
</template>

<script lang="ts" setup>
  import type { Occurrence } from '../api'
  import { computed } from 'vue'
  import EmptyState from '@/components/common/EmptyState.vue'
  import { describeDay, groupByDay, occurrenceSubtitle, occurrenceTitle, typeIcon } from '../presentation'

  const props = withDefaults(defineProps<{ items: Occurrence[], emptyText?: string }>(), { emptyText: 'No birthdays or anniversaries in this period.' })
  const groups = computed(() => groupByDay(props.items))
</script>

<style scoped>
.occurrences__heading {
  margin: 16px 0 4px;
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0.02em;
  color: var(--workspace-muted);
}
.occurrences__day:first-child .occurrences__heading { margin-top: 0; }
</style>
