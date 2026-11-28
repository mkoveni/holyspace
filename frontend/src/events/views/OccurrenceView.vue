<template>
  <div class="directory-workspace">
    <DirectoryHeading
      eyebrow="ONE DATE. EVERY DETAIL."
      subtitle="Keep the gathering, its bookings and every change in one place."
      :title="details?.title || 'Occurrence'"
    >
      <v-btn
        v-if="details"
        prepend-icon="mdi-arrow-left"
        :to="'/events/' + details.occurrence.eventId"
        variant="text"
      >
        Event details
      </v-btn>
    </DirectoryHeading>

    <v-alert
      v-if="error"
      type="error"
      variant="tonal"
    >
      {{ error }}
    </v-alert>

    <v-progress-linear
      v-if="loading"
      indeterminate
    />

    <template v-if="details">
      <section class="directory-surface occurrence-hero">
        <div class="occurrence-hero__main">
          <div class="d-flex ga-2 flex-wrap align-center mb-2">
            <v-chip
              :color="scheduled ? 'success' : 'warning'"
              size="small"
            >
              {{ scheduled ? 'Scheduled' : 'Cancelled' }}
            </v-chip>

            <v-chip
              v-if="details.occurrence.overridden"
              size="small"
              variant="outlined"
            >
              Individual change
            </v-chip>
          </div>

          <h2 class="occurrence-hero__when">
            {{
              dateLabel(details.occurrence.startsAt, details.occurrence.timeZone)
            }}
          </h2>

          <p class="directory-muted">
            Until
            {{
              dateLabel(details.occurrence.endsAt, details.occurrence.timeZone)
            }}
            · {{ details.occurrence.timeZone }}
          </p>

          <p class="mt-2">
            <v-icon
              class="mr-1"
              icon="mdi-map-marker-outline"
              size="18"
            />
            {{ details.occurrence.venueName }}
            <span
              v-if="details.occurrence.venueAddress"
              class="directory-muted"
            >
              · {{ details.occurrence.venueAddress }}
            </span>
          </p>
        </div>

        <div class="occurrence-hero__actions">
          <v-btn
            v-if="manage && scheduled && upcoming"
            color="primary"
            variant="tonal"
            @click="startChange('RESCHEDULE')"
          >
            Reschedule
          </v-btn>

          <v-btn
            v-if="manage && scheduled && notEnded"
            color="warning"
            variant="tonal"
            @click="startChange('CANCEL')"
          >
            Cancel occurrence
          </v-btn>

          <v-btn
            v-if="manage && !scheduled && upcoming"
            color="primary"
            variant="tonal"
            @click="startChange('RESTORE')"
          >
            Restore occurrence
          </v-btn>

          <v-btn
            prepend-icon="mdi-history"
            variant="text"
            @click="showHistory('occurrences', id)"
          >
            View occurrence history
          </v-btn>
        </div>

        <dl
          v-if="readRegistrations"
          class="occurrence-stats"
        >
          <div>
            <dt>Confirmed</dt>
            <dd>{{ details.registrations.confirmed }}</dd>
          </div>

          <div>
            <dt>Waitlisted</dt>
            <dd>{{ details.registrations.waitlisted }}</dd>
          </div>

          <div>
            <dt>Registration</dt>

            <dd>
              {{ details.registrationPolicy.open ? 'Open' : 'Closed' }}

              <small class="directory-muted">
                {{
                  details.registrationPolicy.capacity === null
                    ? 'No seat limit'
                    : details.registrationPolicy.capacity + ' places'
                }}
                ·
                {{
                  details.registrationPolicy.waitlistEnabled
                    ? 'Waitlist on'
                    : 'No waitlist'
                }}
              </small>
            </dd>
          </div>
        </dl>
      </section>

      <v-alert
        v-if="noticeQueued"
        class="mb-4"
        type="success"
        variant="tonal"
      >
        Reviewed notice queued.
        <RouterLink to="/events/email-deliveries">
          Track email delivery
        </RouterLink>
      </v-alert>

      <section
        v-if="tabs.length > 0"
        class="directory-surface occurrence-tabs"
      >
        <v-tabs
          v-model="tab"
          color="primary"
          show-arrows
        >
          <v-tab
            v-for="item in tabs"
            :key="item.value"
            :prepend-icon="item.icon"
            :value="item.value"
          >
            {{ item.title }}
          </v-tab>
        </v-tabs>

        <v-divider />

        <v-window
          v-model="tab"
          :touch="false"
        >
          <v-window-item
            v-if="readRegistrations"
            value="bookings"
          >
            <div
              id="event-bookings"
              class="occurrence-pane"
            >
              <div class="d-flex flex-wrap ga-2 align-center mb-3">
                <h2 class="mr-auto mb-0">Bookings</h2>

                <v-select
                  v-model="registrationStatus"
                  class="occurrence-filter"
                  clearable
                  density="compact"
                  hide-details
                  :items="['CONFIRMED', 'WAITLISTED', 'CANCELLED']"
                  label="Registration status"
                  @update:model-value="
                    () => {
                      registrationOffset = 0
                      loadRegistrations()
                    }
                  "
                />

                <v-btn
                  v-if="manageRegistrations && notEnded && scheduled"
                  variant="tonal"
                  @click="configure"
                >
                  Registration settings
                </v-btn>

                <v-btn
                  v-if="
                    canRegister &&
                      upcoming &&
                      scheduled &&
                      details.registrationPolicy.open
                  "
                  color="primary"
                  @click="startRegister()"
                >
                  Register person
                </v-btn>
              </div>

              <v-alert
                v-if="registrationError"
                type="error"
                variant="tonal"
              >
                {{ registrationError }}
              </v-alert>

              <v-progress-linear
                v-if="registrationsLoading"
                indeterminate
              />

              <div class="occurrence-table">
                <v-table density="compact">
                  <thead>
                    <tr>
                      <th>Person</th>
                      <th>Status</th>
                      <th>Queue order</th>

                      <th class="text-right">
                        Actions
                      </th>
                    </tr>
                  </thead>

                  <tbody>
                    <tr
                      v-for="item in registrations"
                      :key="item.registration.id"
                    >
                      <td>{{ item.name }}</td>

                      <td>
                        <v-chip
                          :color="
                            item.registration.status === 'CONFIRMED'
                              ? 'success'
                              : undefined
                          "
                          size="small"
                        >
                          {{ item.registration.status }}
                        </v-chip>
                      </td>

                      <td>{{ item.registration.position }}</td>

                      <td class="text-right text-no-wrap">
                        <v-btn
                          v-if="auth.hasPermission('events.communications.send')"
                          aria-label="Prepare email notice"
                          density="comfortable"
                          icon="mdi-email-outline"
                          title="Prepare email notice"
                          variant="text"
                          @click="startNotice(item)"
                        />

                        <v-btn
                          aria-label="Booking history"
                          density="comfortable"
                          icon="mdi-history"
                          title="Booking history"
                          variant="text"
                          @click="showHistory('registrations', item.registration.id)"
                        />

                        <v-btn
                          v-if="
                            manageRegistrations &&
                              notEnded &&
                              item.registration.status !== 'CANCELLED'
                          "
                          aria-label="Cancel booking"
                          density="comfortable"
                          icon="mdi-close-circle-outline"
                          title="Cancel booking"
                          variant="text"
                          @click="startCancel(item.registration)"
                        />

                        <v-btn
                          v-if="
                            canRegister &&
                              upcoming &&
                              scheduled &&
                              details.registrationPolicy.open &&
                              item.registration.status === 'CANCELLED'
                          "
                          aria-label="Register again"
                          density="comfortable"
                          icon="mdi-account-plus-outline"
                          title="Register again"
                          variant="text"
                          @click="startRegister(item.registration)"
                        />
                      </td>
                    </tr>
                  </tbody>
                </v-table>
              </div>

              <p
                v-if="!registrationsLoading && registrations.length === 0"
                class="directory-muted pa-4"
              >
                No registrations in this view.
              </p>

              <div class="d-flex justify-end align-center ga-2 mt-2">
                <span class="directory-muted">{{ registrationTotal }} records</span>

                <v-btn
                  aria-label="Previous page"
                  density="comfortable"
                  :disabled="registrationOffset === 0 || registrationsLoading"
                  icon="mdi-chevron-left"
                  variant="text"
                  @click="
                    () => {
                      registrationOffset -= 25
                      loadRegistrations()
                    }
                  "
                />

                <v-btn
                  aria-label="Next page"
                  density="comfortable"
                  :disabled="
                    registrationOffset + 25 >= registrationTotal ||
                      registrationsLoading
                  "
                  icon="mdi-chevron-right"
                  variant="text"
                  @click="
                    () => {
                      registrationOffset += 25
                      loadRegistrations()
                    }
                  "
                />
              </div>
            </div>
          </v-window-item>

          <v-window-item
            v-if="canAttend"
            value="attendance"
          >
            <div class="occurrence-pane">
              <VisitorCheckInPanel
                v-if="canVisitors"
                :occurrence-id="id"
                @changed="load"
              />

              <AttendancePanel
                v-if="auth.hasPermission('events.attendance.read')"
                :occurrence-id="id"
                :time-zone="details.occurrence.timeZone"
                @changed="load"
              />
            </div>
          </v-window-item>

          <v-window-item
            v-if="canTickets"
            value="tickets"
          >
            <div class="occurrence-pane">
              <TicketSalesPanel :occurrence-id="id" />
            </div>
          </v-window-item>

          <v-window-item
            v-if="manage"
            value="readiness"
          >
            <div class="occurrence-pane">
              <EventReadinessPanel
                :occurrence-id="id"
                :revision="readinessRevision"
                :time-zone="details.occurrence.timeZone"
              />
            </div>
          </v-window-item>
        </v-window>
      </section>

      <EventNoticeDialog
        v-model="noticeOpen"
        :booking-status="noticeTarget?.registration.status || ''"
        :name="noticeTarget?.name || ''"
        :registration-id="noticeTarget?.registration.id || ''"
        @saved="noticeSaved"
      />

      <EventDialog
        v-model="changeOpen"
        :keep-open="reviewingChange"
        :save-label="changePreview ? 'Apply reviewed change' : 'Preview change'"
        :submit="saveChange"
        :submit-disabled="!change"
        subtitle="Review the exact dates and affected registrations before applying this change."
        :title="
          action === 'CANCEL'
            ? 'Cancel gathering'
            : action === 'RESTORE'
              ? 'Restore gathering'
              : 'Reschedule gathering'
        "
        @reload="
          () => {
            changeOpen = false
            load()
          }
        "
        @saved="load"
      >
        <template v-if="change">
          <v-select
            v-if="action !== 'RESTORE'"
            v-model="change.scope"
            :items="[
              { title: 'This occurrence only', value: 'THIS' },
              {
                title: 'This and future dates in this series',
                value: 'FUTURE',
              },
            ]"
            label="Apply to"
          />

          <template v-if="action === 'RESCHEDULE'">
            <DateSelector
              v-if="change.scope === 'THIS'"
              v-model="change.date"
              label="New date"
              :rules="[required]"
            />

            <div class="event-grid-fields">
              <v-text-field
                v-model="change.startsAt"
                label="Starts at"
                :rules="[required]"
              />

              <v-text-field
                v-model="change.endsAt"
                label="Ends at"
                :rules="[required]"
              />
            </div>

            <v-number-input
              v-model="change.endDayOffset"
              label="Ends days after start"
              :max="7"
              :min="0"
            />

            <VenuePicker v-model="changeVenue" />

            <p class="directory-muted mb-3">
              {{ details.occurrence.timeZone }}. Future changes retain
              recurrence dates and preserve individual overrides.
            </p>
          </template>

          <v-alert
            v-if="action === 'CANCEL'"
            class="mb-4"
            type="warning"
            variant="tonal"
          >
            Cancellation includes individually edited future dates in the
            selected scope and cancels all active bookings. Recorded attendance
            remains in history.
          </v-alert>

          <v-alert
            v-if="action === 'RESTORE'"
            class="mb-4"
            type="info"
            variant="tonal"
          >
            Restores this date only. Registration remains closed and previously
            cancelled bookings are not restored.
          </v-alert>

          <v-textarea
            v-model="reason"
            label="Reason for change"
            maxlength="1000"
            :rules="[required]"
          />

          <div
            v-if="changePreview"
            aria-label="Change preview"
            class="event-preview"
          >
            <strong>
              {{ changePreview.changes.length }} dates ·
              {{ changePreview.confirmedAffected }} confirmed ·
              {{ changePreview.waitlistedAffected }} waitlisted ·
              {{ changePreview.attendedAffected || 0 }} attended
            </strong>

            <p
              v-if="changePreview.skipped.length > 0"
              class="directory-muted mt-2"
            >
              {{ changePreview.skipped.length }} individually edited, cancelled
              or started dates preserved.
            </p>

            <div
              v-for="item in changePreview.changes"
              :key="item.before.id"
              class="event-change"
            >
              <div>
                {{ dateLabel(item.before.startsAt, item.before.timeZone) }} ·
                {{ item.before.venueName }}
              </div>

              <strong>
                →
                {{
                  item.after.status === 'CANCELLED'
                    ? 'Cancelled'
                    : dateLabel(item.after.startsAt, item.after.timeZone) +
                      ' · ' +
                      item.after.venueName
                }}
              </strong>
            </div>
          </div>
        </template>
      </EventDialog>

      <EventDialog
        v-model="policyOpen"
        :submit="savePolicy"
        subtitle="Set the seat limit and let a fair queue handle the next available place. Registration is free."
        title="Registration settings"
        @reload="
          () => {
            policyOpen = false
            load()
          }
        "
        @saved="load"
      >
        <v-switch
          v-model="policy.open"
          color="primary"
          label="Registration open"
        />

        <v-switch
          v-model="unlimited"
          color="primary"
          label="No seat limit"
        />

        <v-number-input
          v-if="!unlimited"
          v-model="policy.capacity"
          label="Places"
          :max="10000"
          :min="1"
        />

        <v-switch
          v-model="policy.waitlistEnabled"
          color="primary"
          label="Enable waitlist when full"
        />

        <v-textarea
          v-model="policyReason"
          label="Reason for change"
          maxlength="1000"
          :rules="[required]"
        />

        <p class="directory-muted">
          Increasing capacity promotes the longest-waiting people first.
        </p>
      </EventDialog>

      <EventDialog
        v-model="registerOpen"
        :submit="saveRegistration"
        subtitle="A full gathering uses its waitlist when enabled. Existing waitlisted people have priority."
        :title="rejoining ? 'Register person again' : 'Register a person'"
        @reload="
          () => {
            registerOpen = false
            load()
          }
        "
        @saved="load"
      >
        <PersonPicker
          v-if="!rejoining"
          v-model="personId"
          label="Find a person"
          :rules="[required]"
        />

        <p
          v-else
          class="directory-muted"
        >
          This creates a new place in queue order for the cancelled booking.
        </p>
      </EventDialog>

      <EventDialog
        v-model="cancelOpen"
        :submit="cancelBooking"
        subtitle="The next eligible waitlisted person receives the available place automatically."
        title="Cancel a booking"
        @reload="
          () => {
            cancelOpen = false
            load()
          }
        "
        @saved="load"
      >
        <v-textarea
          v-model="cancelReason"
          label="Reason for cancellation"
          maxlength="1000"
          :rules="[required]"
        />
      </EventDialog>

      <v-dialog
        v-model="historyOpen"
        max-width="760"
        scrollable
      >
        <v-card class="directory-form">
          <div class="directory-form__header">
            <h2>
              {{
                historyKind === 'occurrences'
                  ? 'Occurrence history'
                  : 'Registration history'
              }}
            </h2>

            <v-btn
              aria-label="Close history"
              icon="mdi-close"
              variant="text"
              @click="historyOpen = false"
            />
          </div>

          <v-card-text>
            <v-alert
              v-if="historyError"
              type="error"
              variant="tonal"
            >
              {{ historyError }}
            </v-alert>

            <v-progress-linear
              v-if="historyLoading"
              indeterminate
            />

            <div
              v-for="entry in history"
              :key="entry.id"
              class="event-change"
            >
              <strong>{{ entry.action }}</strong>
              <p>{{ entry.reason }}</p>

              <p
                v-if="entry.startsAt"
                class="directory-muted"
              >
                {{ dateLabel(entry.startsAt, details.occurrence.timeZone) }} ·
                {{ entry.venueName }}
              </p>

              <p class="directory-muted mt-2">
                {{ dateLabel(entry.occurredAt) }}
              </p>
            </div>

            <p v-if="!historyLoading && history.length === 0">
              No history on this page.
            </p>
          </v-card-text>

          <v-card-actions>
            <v-btn
              :disabled="historyOffset === 0 || historyLoading"
              @click="
                () => {
                  historyOffset -= 25
                  loadHistory()
                }
              "
            >
              Previous
            </v-btn>

            <v-spacer />

            <v-btn
              :disabled="history.length < 25 || historyLoading"
              @click="
                () => {
                  historyOffset += 25
                  loadHistory()
                }
              "
            >
              Next
            </v-btn>
          </v-card-actions>
        </v-card>
      </v-dialog>
    </template>
  </div>
</template>
<script setup lang="ts">
  import { computed, onMounted, ref, watch } from 'vue'
  import { useRoute, useRouter } from 'vue-router'
  import DateSelector from '@/components/common/DateSelector.vue'
  import DirectoryHeading from '@/directory/components/DirectoryHeading.vue'
  import PersonPicker from '@/directory/components/PersonPicker.vue'
  import { useAuthStore } from '@/stores/auth'
  import {
    type Change,
    type ChangePreview,
    dateLabel,
    type Details,
    errorMessage,
    eventApi,
    type History,
    type Registration,
    required,
  } from '../api'
  import AttendancePanel from '../components/AttendancePanel.vue'
  import EventDialog from '../components/EventDialog.vue'
  import EventNoticeDialog from '../components/EventNoticeDialog.vue'
  import EventReadinessPanel from '../components/EventReadinessPanel.vue'
  import TicketSalesPanel from '../components/TicketSalesPanel.vue'
  import VenuePicker from '../components/VenuePicker.vue'
  import VisitorCheckInPanel from '../components/VisitorCheckInPanel.vue'
  import '@/directory/directory.scss'
  import '../events.css'
  const readinessRevision = ref(0)
  const noticeOpen = ref(false),
        noticeQueued = ref(false),
        noticeTarget = ref<{ registration: Registration, name: string }>()
  function noticeSaved () {
    noticeQueued.value = true
    readinessRevision.value++
  }
  function startNotice (item: { registration: Registration, name: string }) {
    noticeTarget.value = item
    noticeQueued.value = false
    noticeOpen.value = true
  }
  const route = useRoute(),
        router = useRouter(),
        id = String(route.params.id),
        auth = useAuthStore(),
        manage = computed(() => auth.hasPermission('events.manage')),
        readRegistrations = computed(() =>
          auth.hasPermission('events.registrations.read'),
        ),
        manageRegistrations = computed(() =>
          auth.hasPermission('events.registrations.manage'),
        ),
        canRegister = computed(
          () => manageRegistrations.value && auth.hasPermission('people.read'),
        ),
        canVisitors = computed(
          () =>
            auth.hasPermission('events.attendance.manage')
            || auth.hasPermission('events.visitors.read'),
        ),
        canAttend = computed(
          () => canVisitors.value || auth.hasPermission('events.attendance.read'),
        ),
        canTickets = computed(
          () =>
            auth.hasPermission('events.tickets.read')
            || auth.hasPermission('events.tickets.manage'),
        )
  // One workspace per concern instead of one long page; ?tab= makes a tab linkable.
  type WorkspaceTab = { value: string, title: string, icon: string }
  const tabs = computed(() => {
    const items: WorkspaceTab[] = []
    if (readRegistrations.value) {
      items.push({
        value: 'bookings',
        title: 'Bookings',
        icon: 'mdi-account-group-outline',
      })
    }
    if (canAttend.value) {
      items.push({
        value: 'attendance',
        title: 'Attendance',
        icon: 'mdi-account-check-outline',
      })
    }
    if (canTickets.value) {
      items.push({
        value: 'tickets',
        title: 'Tickets',
        icon: 'mdi-ticket-confirmation-outline',
      })
    }
    if (manage.value) {
      items.push({
        value: 'readiness',
        title: 'Readiness',
        icon: 'mdi-clipboard-check-outline',
      })
    }
    return items
  })
  const tab = computed({
    get: () =>
      (tabs.value.find(item => item.value === route.query.tab) ?? tabs.value[0])
        ?.value,
    set: value => {
      void router.replace({ query: { ...route.query, tab: value } })
    },
  })
  const details = ref<Details>(),
        loading = ref(false),
        error = ref(''),
        scheduled = computed(
          () => details.value?.occurrence.status === 'SCHEDULED',
        ),
        upcoming = computed(() => future(details.value?.occurrence.startsAt)),
        notEnded = computed(() => future(details.value?.occurrence.endsAt))
  function future (value?: string) {
    return Boolean(value && Date.parse(value) > Date.now())
  }
  const registrations = ref<{ registration: Registration, name: string }[]>([]),
        registrationStatus = ref<string | null>(null),
        registrationOffset = ref(0),
        registrationTotal = ref(0),
        registrationsLoading = ref(false),
        registrationError = ref('')
  async function loadRegistrations () {
    if (!readRegistrations.value) return
    registrationsLoading.value = true
    try {
      const page = await eventApi.registrations(
        id,
        registrationStatus.value || undefined,
        registrationOffset.value,
      )
      registrations.value = page.registrations
      registrationTotal.value = page.total
      registrationError.value = ''
    } catch (error_) {
      registrationError.value = errorMessage(error_)
    } finally {
      registrationsLoading.value = false
    }
  }
  async function load () {
    loading.value = true
    try {
      details.value = await eventApi.occurrence(id)
      readinessRevision.value++
      error.value = ''
      await loadRegistrations()
    } catch (error_) {
      error.value = errorMessage(error_)
    } finally {
      loading.value = false
    }
  }
  const changeOpen = ref(false),
        action = ref(''),
        change = ref<Change>(),
        changeVenue = ref<string | null>(null),
        changePreview = ref<ChangePreview>(),
        reason = ref(''),
        reviewingChange = ref(false)
  watch(
    [change, changeVenue],
    () => {
      changePreview.value = undefined
    },
    { deep: true },
  )
  function startChange (value: string) {
    if (!details.value) return
    const o = details.value.occurrence
    action.value = value
    change.value = {
      occurrenceId: id,
      expectedVersion: o.version,
      action: value,
      scope: 'THIS',
      date: o.originDate,
      startsAt: details.value.series.startsAt,
      endsAt: details.value.series.endsAt,
      endDayOffset: details.value.series.endDayOffset,
      venueId: o.venueId,
    }
    if (value === 'RESCHEDULE') {
      const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: o.timeZone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
      }).formatToParts(new Date(o.startsAt))
      const part = (key: string) =>
        parts.find(p => p.type === key)?.value || ''
      change.value.date = part('year') + '-' + part('month') + '-' + part('day')
      change.value.startsAt = part('hour') + ':' + part('minute')
      const endParts = new Intl.DateTimeFormat('en-CA', {
        timeZone: o.timeZone,
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
      }).formatToParts(new Date(o.endsAt))
      change.value.endsAt
        = (endParts.find(p => p.type === 'hour')?.value || '00')
          + ':'
          + (endParts.find(p => p.type === 'minute')?.value || '00')
    }
    changeVenue.value = o.venueId
    changePreview.value = undefined
    reason.value = ''
    changeOpen.value = true
  }
  async function saveChange () {
    if (!change.value) return
    const draft = {
      ...change.value,
      venueId: changeVenue.value || change.value.venueId,
    }
    if (!changePreview.value) {
      reviewingChange.value = true
      changePreview.value = await eventApi.previewChange(draft)
      return
    }
    reviewingChange.value = false
    await eventApi.change(action.value, {
      draft,
      reviewHash: changePreview.value.hash,
      reason: reason.value,
    })
  }
  const policyOpen = ref(false),
        policy = ref({ open: false, capacity: 1, waitlistEnabled: false }),
        unlimited = ref(true),
        policyReason = ref('')
  function configure () {
    if (!details.value) return
    const p = details.value.registrationPolicy
    policy.value = {
      open: p.open,
      capacity: p.capacity || 1,
      waitlistEnabled: p.waitlistEnabled,
    }
    unlimited.value = p.capacity === null
    policyReason.value = ''
    policyOpen.value = true
  }
  async function savePolicy () {
    if (!details.value) return
    await eventApi.policy(id, {
      expectedVersion: details.value.registrationPolicy.version,
      ...policy.value,
      capacity: unlimited.value ? null : policy.value.capacity,
      reason: policyReason.value,
    })
  }
  const registerOpen = ref(false),
        personId = ref<string | null>(null),
        rejoining = ref<Registration>()
  let registrationRequest = crypto.randomUUID()
  watch(personId, () => {
    registrationRequest = crypto.randomUUID()
  })
  function startRegister (registration?: Registration) {
    rejoining.value = registration
    personId.value = registration?.personId || null
    registrationRequest = crypto.randomUUID()
    registerOpen.value = true
  }
  async function saveRegistration () {
    await eventApi.register(id, {
      requestId: registrationRequest,
      personId: personId.value,
      expectedVersion: rejoining.value?.version,
    })
  }
  const cancelOpen = ref(false),
        cancelledRegistration = ref<Registration>(),
        cancelReason = ref('')
  function startCancel (registration: Registration) {
    cancelledRegistration.value = registration
    cancelReason.value = ''
    cancelOpen.value = true
  }
  async function cancelBooking () {
    if (!cancelledRegistration.value) return
    await eventApi.cancelRegistration(cancelledRegistration.value.id, {
      expectedVersion: cancelledRegistration.value.version,
      reason: cancelReason.value,
    })
  }
  const historyOpen = ref(false),
        historyKind = ref<'occurrences' | 'registrations'>('occurrences'),
        historyId = ref(''),
        history = ref<History[]>([]),
        historyOffset = ref(0),
        historyLoading = ref(false),
        historyError = ref('')
  function showHistory (kind: 'occurrences' | 'registrations', target: string) {
    historyKind.value = kind
    historyId.value = target
    historyOffset.value = 0
    history.value = []
    historyOpen.value = true
    loadHistory()
  }
  async function loadHistory () {
    historyLoading.value = true
    try {
      history.value = await eventApi.history(
        historyKind.value,
        historyId.value,
        historyOffset.value,
      )
      historyError.value = ''
    } catch (error_) {
      historyError.value = errorMessage(error_)
    } finally {
      historyLoading.value = false
    }
  }
  onMounted(load)
</script>
<style scoped>
  .occurrence-hero {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 12px 24px;
    align-items: start;
    padding: 20px 24px;
    margin: 16px 0;
  }
  .occurrence-hero__when {
    font-size: 1.3rem;
    margin: 0;
  }
  .occurrence-hero__actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 8px;
  }
  .occurrence-stats {
    grid-column: 1 / -1;
    display: flex;
    flex-wrap: wrap;
    gap: 8px 32px;
    margin: 4px 0 0;
    padding-top: 14px;
    border-top: 1px solid rgba(var(--v-theme-on-surface), 0.08);
  }
  .occurrence-stats dt {
    font-size: 0.72rem;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    opacity: 0.65;
  }
  .occurrence-stats dd {
    margin: 0;
    font-size: 1.15rem;
    font-weight: 600;
  }
  .occurrence-stats small {
    font-size: 0.8rem;
    font-weight: 400;
    margin-left: 6px;
  }
  .occurrence-tabs {
    margin: 16px 0;
  }
  .occurrence-pane {
    padding: 16px 20px 20px;
  }
  .occurrence-pane :deep(.event-section) {
    margin: 0 0 16px;
    box-shadow: none;
  }
  .occurrence-pane :deep(.event-section:last-child) {
    margin-bottom: 0;
  }
  .occurrence-filter {
    max-width: 220px;
  }
  .occurrence-table {
    max-height: 440px;
    overflow: auto;
  }
  .occurrence-table :deep(thead th) {
    position: sticky;
    top: 0;
    z-index: 1;
    background: rgb(var(--v-theme-surface));
  }
  @media (max-width: 720px) {
    .occurrence-hero {
      grid-template-columns: 1fr;
      padding: 16px;
    }
    .occurrence-hero__actions {
      justify-content: flex-start;
    }
    .occurrence-pane {
      padding: 12px;
    }
    .occurrence-filter {
      max-width: none;
      flex: 1 1 100%;
    }
  }
</style>
