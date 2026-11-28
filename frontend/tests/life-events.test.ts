import type { LifeEvent, Occurrence } from '@/lifeEvents/api'
import { beforeEach, expect, it, vi } from 'vitest'
import { useApi } from '@/composables/useApi'
import { lifeEventsApi } from '@/lifeEvents/api'
import {
  buildMonthGrid,
  describeDigest,
  describeEventDate,
  groupByDay,
  occurrenceSubtitle,
  parseEventDate,
  shiftMonth,
  toEventDate,
  weekdayLabels,
} from '@/lifeEvents/presentation'

vi.mock('@/composables/useApi', () => ({ useApi: vi.fn() }))

const person = { id: 'p1', name: 'Thandi Mabasa' }
function occurrence (on: string, extra: Partial<Occurrence> = {}): Occurrence {
  return { eventId: `e-${on}`, typeCode: 'BIRTHDAY', typeLabel: 'Birthday', on, isToday: false, years: null, people: [person], description: '', ...extra }
}
const event: LifeEvent = {
  id: 'e1', typeCode: 'BIRTHDAY', typeLabel: 'Birthday', date: '--03-14', yearKnown: false, people: [person],
  description: '', notes: null, visibility: 'STAFF', status: 'ACTIVE', version: 4,
}

beforeEach(() => vi.resetAllMocks())

it('reads and writes dates with an optional year and never uses a time zone', () => {
  expect(parseEventDate('1990-07-02')).toEqual({ year: 1990, month: 7, day: 2 })
  expect(parseEventDate('--03-14')).toEqual({ year: null, month: 3, day: 14 })
  expect(parseEventDate('14 March')).toBeNull()
  expect(toEventDate({ year: 1990, month: 7, day: 2 })).toBe('1990-07-02')
  expect(toEventDate({ year: null, month: 3, day: 14 })).toBe('--03-14')
  expect(toEventDate({ year: undefined, month: 12, day: 1 })).toBe('--12-01')
  expect(describeEventDate('--03-14')).toBe('14 March')
  expect(describeEventDate('1990-07-02')).toBe('2 July 1990')
})

it('describes milestones in plain words', () => {
  expect(occurrenceSubtitle(occurrence('2026-11-14', { years: 36 }))).toBe('Birthday · turns 36')
  expect(occurrenceSubtitle(occurrence('2026-11-14'))).toBe('Birthday')
  expect(occurrenceSubtitle(occurrence('2026-11-14', { typeCode: 'MARRIAGE', typeLabel: 'Marriage anniversary', years: 1 }))).toBe('Anniversary · 1 year')
  expect(occurrenceSubtitle(occurrence('2026-11-14', { typeCode: 'BAPTISM', typeLabel: 'Baptism', years: 5 }))).toBe('Baptism · 5 years')
})

it('lays a month out in whole weeks starting on the church week start', () => {
  const monday = buildMonthGrid(2026, 11, 1, '2026-11-14', [occurrence('2026-11-14')])
  // 1 November 2026 is a Sunday, so a Monday-first week needs six rows.
  expect(monday).toHaveLength(6)
  expect(monday.every(week => week.length === 7)).toBe(true)
  expect(monday[0]![0]!.iso).toBe('2026-10-26')
  expect(monday[0]![6]!.iso).toBe('2026-11-01')
  expect(monday[0]![6]!.inMonth).toBe(true)
  const saturday = monday[2]!.find(cell => cell.iso === '2026-11-14')!
  expect(saturday.isToday).toBe(true)
  expect(saturday.items).toHaveLength(1)

  const sunday = buildMonthGrid(2026, 11, 7, '2026-11-14', [])
  expect(sunday[0]![0]!.iso).toBe('2026-11-01')
  expect(sunday).toHaveLength(5)
  expect(weekdayLabels(7)).toEqual(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'])
})

it('handles February in leap and common years, and six-row months', () => {
  const common = buildMonthGrid(2027, 2, 1, '2027-02-01', [])
  expect(common).toHaveLength(4)
  expect(common.flat().filter(cell => cell.inMonth)).toHaveLength(28)
  const leap = buildMonthGrid(2028, 2, 1, '2028-02-01', [])
  expect(leap.flat().filter(cell => cell.inMonth)).toHaveLength(29)
  expect(buildMonthGrid(2026, 3, 7, '2026-03-01', [])).toHaveLength(5)
  expect(buildMonthGrid(2026, 8, 1, '2026-08-01', [])).toHaveLength(6)
})

it('moves between months across year boundaries', () => {
  expect(shiftMonth(2026, 12, 1)).toEqual({ year: 2027, month: 1 })
  expect(shiftMonth(2026, 1, -1)).toEqual({ year: 2025, month: 12 })
  expect(shiftMonth(2026, 6, 0)).toEqual({ year: 2026, month: 6 })
})

it('groups a chronological list by day', () => {
  const groups = groupByDay([occurrence('2026-11-14'), occurrence('2026-11-14', { eventId: 'x' }), occurrence('2026-11-16')])
  expect(groups.map(group => [group.on, group.items.length])).toEqual([['2026-11-14', 2], ['2026-11-16', 1]])
})

it('sends the version it read so a stale edit is refused, and a request id so a retry is safe', async () => {
  const post = vi.fn().mockResolvedValue({ data: { id: 'e1' } })
  const put = vi.fn().mockResolvedValue({})
  vi.mocked(useApi).mockReturnValue({ post, put } as unknown as ReturnType<typeof useApi>)
  const input = { typeCode: 'BIRTHDAY', date: '--03-14', personIds: ['p1'], description: '', notes: '', visibility: 'STAFF' as const }

  expect(await lifeEventsApi.record(input, 'request-1')).toBe('e1')
  expect(post).toHaveBeenCalledWith('/api/life-events', { ...input, requestId: 'request-1' })
  await lifeEventsApi.edit(event, input)
  expect(put).toHaveBeenCalledWith('/api/life-events/e1', { ...input, expectedVersion: 4 })
  await lifeEventsApi.archive(event)
  expect(post).toHaveBeenCalledWith('/api/life-events/e1/archive', { expectedVersion: 4 })
})

it('asks for the month the calendar is showing', async () => {
  const get = vi.fn().mockResolvedValue({ data: { items: [] } })
  vi.mocked(useApi).mockReturnValue({ get } as unknown as ReturnType<typeof useApi>)
  await lifeEventsApi.upcoming({ scope: 'month', year: 2027, month: 1 })
  expect(get).toHaveBeenCalledWith('/api/life-events/upcoming', { params: { scope: 'month', year: 2027, month: 1 }, signal: undefined })
})

it('tells an operator what became of each recipient in plain words', () => {
  const entry = { outcome: 'QUEUED' as const, deliveryStatus: null as string | null, retries: 0, eventCount: 2 }
  expect(describeDigest({ ...entry, deliveryStatus: 'DELIVERED' })).toEqual({ label: 'Delivered', tone: 'success' })
  expect(describeDigest({ ...entry, deliveryStatus: 'QUEUED' }).label).toBe('Waiting to send')
  expect(describeDigest({ ...entry, deliveryStatus: 'FAILED', retries: 0 })).toEqual({ label: 'Failed. Will try again', tone: 'warning' })
  expect(describeDigest({ ...entry, deliveryStatus: 'FAILED', retries: 2 }).tone).toBe('error')
  expect(describeDigest({ ...entry, deliveryStatus: 'UNKNOWN' }).label).toContain('Not resent')
  expect(describeDigest({ ...entry, outcome: 'SKIPPED_NO_ACCESS' }).tone).toBe('warning')
  expect(describeDigest({ ...entry, outcome: 'QUEUE_FAILED', retries: 2 }).label).toBe('Could not be prepared (2 of 3 tries)')
})

it('saves the schedule with the version it read', async () => {
  const put = vi.fn().mockResolvedValue({})
  vi.mocked(useApi).mockReturnValue({ put } as unknown as ReturnType<typeof useApi>)
  const input = { weekStart: 7, digestEnabled: true, digestSendTime: '06:30', digestTimeZone: null, digestSendEmpty: false }
  await lifeEventsApi.saveSettings(input, 3)
  expect(put).toHaveBeenCalledWith('/api/life-events-settings', { ...input, expectedVersion: 3 })
})
