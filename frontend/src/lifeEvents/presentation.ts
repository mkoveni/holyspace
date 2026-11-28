import type { DigestEntry, Occurrence, Visibility } from './api'

const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
const WEEKDAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']

export const monthNames = MONTHS
export const monthOptions = MONTHS.map((title, index) => ({ title, value: index + 1 }))
export const weekdayOptions = WEEKDAYS.map((title, index) => ({ title, value: index + 1 }))
export const visibilityOptions: { title: string, value: Visibility }[] = [
  { title: 'Everyone who can see life events', value: 'STAFF' },
  { title: 'Only people who can read private notes', value: 'RESTRICTED' },
]

export interface DateParts { year: number | null, month: number, day: number }

/** Reads YYYY-MM-DD or --MM-DD as the backend sends them; no time zone is ever involved. */
export function parseEventDate (value: string): DateParts | null {
  const full = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value)
  if (full) {
    return { year: Number(full[1]), month: Number(full[2]), day: Number(full[3]) }
  }
  const partial = /^--(\d{2})-(\d{2})$/.exec(value)
  if (partial) {
    return { year: null, month: Number(partial[1]), day: Number(partial[2]) }
  }
  return null
}

/** Builds the API date; a missing year gives the month-and-day form. */
export function toEventDate (parts: { year: number | null | undefined, month: number, day: number }): string {
  const month = String(parts.month).padStart(2, '0')
  const day = String(parts.day).padStart(2, '0')
  return parts.year ? `${String(parts.year).padStart(4, '0')}-${month}-${day}` : `--${month}-${day}`
}

/** "14 March" when the year is unknown, "14 March 1990" when it is known. */
export function describeEventDate (value: string): string {
  const parts = parseEventDate(value)
  if (!parts) {
    return value
  }
  const base = `${parts.day} ${MONTHS[parts.month - 1]}`
  return parts.year ? `${base} ${parts.year}` : base
}

/** Short day label for a list row, e.g. "Sat 14 Nov". */
export function describeDay (iso: string): string {
  const parts = parseEventDate(iso)
  if (!parts?.year) {
    return iso
  }
  const weekday = new Date(Date.UTC(parts.year, parts.month - 1, parts.day)).getUTCDay()
  return `${['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][weekday]} ${parts.day} ${MONTHS[parts.month - 1]!.slice(0, 3)}`
}

function names (occurrence: Pick<Occurrence, 'people'>): string {
  return occurrence.people.map(person => person.name).join(' & ')
}

/** "Thandi Mabasa" is shown as the headline; the type and milestone go in the subtitle. */
export function occurrenceTitle (occurrence: Occurrence): string {
  return names(occurrence)
}

export function occurrenceSubtitle (occurrence: Occurrence): string {
  const years = occurrence.years
  if (occurrence.typeCode === 'BIRTHDAY') {
    return years !== null && years > 0 ? `Birthday · turns ${years}` : 'Birthday'
  }
  if (occurrence.typeCode === 'MARRIAGE') {
    return years !== null && years > 0 ? `Anniversary · ${years} ${years === 1 ? 'year' : 'years'}` : 'Anniversary'
  }
  return years !== null && years > 0 ? `${occurrence.typeLabel} · ${years} ${years === 1 ? 'year' : 'years'}` : occurrence.typeLabel
}

export function typeIcon (typeCode: string): string {
  switch (typeCode) {
    case 'BIRTHDAY': { return 'mdi-cake-variant-outline' }
    case 'MARRIAGE': { return 'mdi-ring' }
    case 'BAPTISM': { return 'mdi-water-outline' }
    case 'DEDICATION': { return 'mdi-hand-heart-outline' }
    default: { return 'mdi-calendar-star' }
  }
}

export interface CalendarCell {
  iso: string
  day: number
  inMonth: boolean
  isToday: boolean
  items: Occurrence[]
}

/** Labels for the seven columns, starting on the church's first weekday (1 Monday to 7 Sunday). */
export function weekdayLabels (weekStart: number): string[] {
  return Array.from({ length: 7 }, (_, index) => WEEKDAYS[(weekStart - 1 + index) % 7]!.slice(0, 3))
}

export function shiftMonth (year: number, month: number, delta: number): { year: number, month: number } {
  const index = year * 12 + (month - 1) + delta
  return { year: Math.floor(index / 12), month: (index % 12) + 1 }
}

/**
 * The month as whole weeks, with days of the neighbouring months included so each row is complete.
 * Pure calendar arithmetic in UTC: the browser's time zone cannot move a birthday to another day.
 */
export function buildMonthGrid (year: number, month: number, weekStart: number, today: string, items: Occurrence[]): CalendarCell[][] {
  const byDay = new Map<string, Occurrence[]>()
  for (const item of items) {
    byDay.set(item.on, [...(byDay.get(item.on) ?? []), item])
  }
  const first = new Date(Date.UTC(year, month - 1, 1))
  const isoWeekday = first.getUTCDay() === 0 ? 7 : first.getUTCDay()
  const lead = (isoWeekday - weekStart + 7) % 7
  const days = new Date(Date.UTC(year, month, 0)).getUTCDate()
  const rows = Math.ceil((lead + days) / 7)
  const weeks: CalendarCell[][] = []
  for (let row = 0; row < rows; row++) {
    const week: CalendarCell[] = []
    for (let column = 0; column < 7; column++) {
      const date = new Date(Date.UTC(year, month - 1, 1 - lead + row * 7 + column))
      const iso = date.toISOString().slice(0, 10)
      week.push({
        iso,
        day: date.getUTCDate(),
        inMonth: date.getUTCMonth() === month - 1,
        isToday: iso === today,
        items: byDay.get(iso) ?? [],
      })
    }
    weeks.push(week)
  }
  return weeks
}

/** Groups occurrences by day for the agenda list under the calendar and for the week and year views. */
export function groupByDay (items: Occurrence[]): { on: string, items: Occurrence[] }[] {
  const groups: { on: string, items: Occurrence[] }[] = []
  for (const item of items) {
    const last = groups.at(-1)
    if (last?.on === item.on) {
      last.items.push(item)
    } else {
      groups.push({ on: item.on, items: [item] })
    }
  }
  return groups
}

export interface DigestStatus { label: string, tone: 'success' | 'warning' | 'error' | 'neutral' }

/** What an operator should read for one recipient: the outcome, and for a queued email how the send ended. */
export function describeDigest (entry: Pick<DigestEntry, 'outcome' | 'deliveryStatus' | 'retries' | 'eventCount'>): DigestStatus {
  switch (entry.outcome) {
    case 'SKIPPED_EMPTY': { return { label: 'Skipped: no birthdays or anniversaries', tone: 'neutral' } }
    case 'SKIPPED_NO_ACCESS': { return { label: 'Skipped: no access to life events', tone: 'warning' } }
    case 'SKIPPED_NO_EMAIL': { return { label: 'Skipped: no email address', tone: 'warning' } }
    case 'QUEUE_FAILED': { return { label: `Could not be prepared (${entry.retries} of 3 tries)`, tone: 'error' } }
    default: { break }
  }
  switch (entry.deliveryStatus) {
    case 'DELIVERED': { return { label: 'Delivered', tone: 'success' } }
    case 'SENT': { return { label: 'Sent', tone: 'success' } }
    case 'FAILED': {
      return entry.retries >= 2
        ? { label: 'Failed after 3 attempts. Needs attention', tone: 'error' }
        : { label: 'Failed. Will try again', tone: 'warning' }
    }
    case 'UNKNOWN': { return { label: 'Outcome uncertain. Not resent, to avoid a duplicate', tone: 'warning' } }
    case 'BLOCKED': { return { label: 'Blocked: access or address changed', tone: 'warning' } }
    case 'CANCELLED': { return { label: 'Cancelled', tone: 'neutral' } }
    default: { return { label: 'Waiting to send', tone: 'neutral' } }
  }
}
