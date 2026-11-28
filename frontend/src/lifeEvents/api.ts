import { useApi } from '@/composables/useApi'

export type Scope = 'today' | 'week' | 'month' | 'year'
export type Visibility = 'STAFF' | 'RESTRICTED'
export type EventStatus = 'ACTIVE' | 'ARCHIVED'
export type MetricStatus = 'OK' | 'STALE' | 'UNAVAILABLE'
export type DashboardPeriod = 'week' | 'month' | 'year'

export interface PersonRef { id: string, name: string }

export interface LifeEventType {
  code: string
  label: string
  recursAnnually: boolean
  minParticipants: number
  maxParticipants: number
  shownInCalendar: boolean
}

/** `date` is YYYY-MM-DD, or --MM-DD when the year is unknown. */
export interface LifeEvent {
  id: string
  typeCode: string
  typeLabel: string
  date: string
  yearKnown: boolean
  people: PersonRef[]
  description: string
  /** null when the viewer may not read private notes. */
  notes: string | null
  visibility: Visibility
  status: EventStatus
  version: number
}

export interface Occurrence {
  eventId: string
  typeCode: string
  typeLabel: string
  on: string
  isToday: boolean
  /** Whole years since the recorded year, or null when the year is unknown. */
  years: number | null
  people: PersonRef[]
  description: string
}

export interface Upcoming {
  scope: Scope
  from: string
  to: string
  today: string
  timeZone: string
  items: Occurrence[]
}

export interface EventPage { items: LifeEvent[], total: number }

export interface EventInput {
  typeCode: string
  date: string
  personIds: string[]
  description: string
  /** null leaves the stored notes alone; setting them needs the private-notes permission. */
  notes: string | null
  /** null leaves the stored visibility alone; setting it needs the private-notes permission. */
  visibility: Visibility | null
}

export interface Settings {
  weekStart: number
  /** The church time zone every day and week is worked out in. */
  timeZone: string
  digestEnabled: boolean
  /** HH:MM on a 24-hour clock. */
  digestSendTime: string
  /** null sends on the church's clock. */
  digestTimeZone: string | null
  digestSendEmpty: boolean
  version: number
}
export type SettingsInput = Omit<Settings, 'timeZone' | 'version'> & { churchTimeZone?: string }

export type DigestOutcome = 'QUEUED' | 'SKIPPED_EMPTY' | 'SKIPPED_NO_ACCESS' | 'SKIPPED_NO_EMAIL' | 'QUEUE_FAILED'
/** One recipient's daily email. Holds no address or message text. */
export interface DigestEntry {
  id: string
  accountId: string
  recipient: string
  outcome: DigestOutcome
  eventCount: number
  retries: number
  errorCode: string
  deliveryStatus: string | null
  deliveryAttempts: number | null
  deliveryError: string | null
  updatedAt: string
}

export interface Metric {
  key: string
  label: string
  definition: string
  period: string
  value: number | null
  status: MetricStatus
  note: string | null
  asOf: string
}

export interface Dashboard {
  period: DashboardPeriod
  from: string
  to: string
  timeZone: string
  metrics: Metric[]
  lifeEvents: { today: Occurrence[], upcomingCount: number, upcomingDays: number } | null
  lifeEventsUnavailable: boolean
}

export interface UpcomingQuery { scope: Scope, type?: string, year?: number, month?: number }
export interface EventListQuery { type?: string, status?: EventStatus, limit?: number, offset?: number }

export const lifeEventsApi = {
  async types () {
    return (await useApi().get<{ items: LifeEventType[] }>('/api/life-events/types')).data.items
  },
  async upcoming (query: UpcomingQuery, signal?: AbortSignal) {
    return (await useApi().get<Upcoming>('/api/life-events/upcoming', { params: query, signal })).data
  },
  async list (query: EventListQuery = {}, signal?: AbortSignal) {
    return (await useApi().get<EventPage>('/api/life-events', { params: { limit: 25, offset: 0, ...query }, signal })).data
  },
  async forPerson (personId: string) {
    return (await useApi().get<{ items: LifeEvent[] }>(`/api/life-events/people/${personId}`)).data.items
  },
  async get (id: string) {
    return (await useApi().get<LifeEvent>(`/api/life-events/${id}`)).data
  },
  /** A fresh request id makes a retried save return the same event instead of a duplicate. */
  async record (input: EventInput, requestId: string = crypto.randomUUID()) {
    return (await useApi().post<{ id: string }>('/api/life-events', { ...input, requestId })).data.id
  },
  async edit (event: LifeEvent, input: EventInput) {
    await useApi().put(`/api/life-events/${event.id}`, { ...input, expectedVersion: event.version })
  },
  async archive (event: LifeEvent) {
    await useApi().post(`/api/life-events/${event.id}/archive`, { expectedVersion: event.version })
  },
  async restore (event: LifeEvent) {
    await useApi().post(`/api/life-events/${event.id}/restore`, { expectedVersion: event.version })
  },
  async settings () {
    return (await useApi().get<Settings>('/api/life-events-settings')).data
  },
  async saveSettings (input: SettingsInput, expectedVersion: number) {
    await useApi().put('/api/life-events-settings', { ...input, expectedVersion })
  },
  async digests (date?: string) {
    return (await useApi().get<{ items: DigestEntry[] }>('/api/life-events-digests', { params: date ? { date } : {} })).data.items
  },
  async dashboard (period: DashboardPeriod, signal?: AbortSignal) {
    return (await useApi().get<Dashboard>('/api/dashboard', { params: { period }, signal })).data
  },
}
