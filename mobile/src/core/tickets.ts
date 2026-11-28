import createQr from "qrcode-generator";

export interface TicketFees {
  effectiveRatePpm: number;
  fixedMinor: number;
}
export interface PublicEventSummary {
  occurrenceId: string;
  title: string;
  startsAt: string;
  endsAt: string;
  timeZone: string;
  venueName: string;
  coverImageUrl: string | null;
  bannerImageUrl: string | null;
  fromPriceMinor: number | null;
  available: boolean;
}
export interface PublicTicketType {
  id: string;
  name: string;
  description: string;
  priceMinor: number;
  available: boolean;
}
export interface PublicEventDetail extends PublicEventSummary {
  description: string;
  venueAddress: string;
  maxPerOrder: number;
  ticketTypes: PublicTicketType[];
  fees: TicketFees;
}
export interface StartedOrder {
  id: string;
  accessToken: string | null;
  status: string;
  totalMinor: number;
  checkout: { id: string; url: string } | null;
}
export type OrderState =
  | "AWAITING_PAYMENT"
  | "PAID"
  | "EXPIRED"
  | "TEST_PAYMENT"
  | "REFUNDED"
  | "IN_REVIEW";
export interface OrderStatus {
  id: string;
  state: OrderState;
  totalMinor: number;
  seats: number;
  walletToken: string | null;
}
export interface WalletTicket {
  id: string;
  type: string;
  holder: string;
  status: "ISSUED" | "CHECKED_IN" | "VOID";
  code: string | null;
}
export interface Wallet {
  orderId: string;
  state: OrderState;
  event: {
    title: string;
    startsAt: string;
    endsAt: string;
    timeZone: string;
    venueName: string;
    venueAddress: string;
  };
  subtotalMinor: number;
  feeMinor: number;
  totalMinor: number;
  tickets: WalletTicket[];
}
/** What the phone remembers about an order: the buyer's access token (never shown) and, while unpaid, the checkout to resume. */
export interface StoredOrder {
  id: string;
  token: string;
  title: string;
  startsAt: string;
  timeZone: string;
  checkoutUrl: string | null;
  createdAt: string;
}

/** One of the signed-in member's orders as the church lists it, on any device. */
export interface MemberOrder {
  id: string;
  accessToken: string;
  state: OrderState;
  title: string;
  startsAt: string;
  timeZone: string;
  totalMinor: number;
  seats: number;
  createdAt: string;
}

const MILLION = 1_000_000;
/** The buyer's processing-fee preview; mirrors the server's integer maths. Only the server's number is ever charged. */
export function totalFor(subtotalMinor: number, fees: TicketFees): number {
  if (subtotalMinor <= 0) return 0;
  const denominator = MILLION - fees.effectiveRatePpm;
  return Math.floor(
    ((subtotalMinor + fees.fixedMinor) * MILLION + denominator - 1) /
      denominator,
  );
}
export function seatCount(quantities: Record<string, number>): number {
  return Object.values(quantities).reduce((sum, n) => sum + n, 0);
}
export function subtotal(
  quantities: Record<string, number>,
  types: PublicTicketType[],
): number {
  return types.reduce(
    (sum, t) => sum + (quantities[t.id] ?? 0) * t.priceMinor,
    0,
  );
}
/** Quantities with the zero lines dropped, as the server expects. */
export function orderLines(
  quantities: Record<string, number>,
): Record<string, number> {
  return Object.fromEntries(
    Object.entries(quantities).filter(([, n]) => n > 0),
  );
}
export function validEmail(value: string): boolean {
  return value.length <= 254 && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.trim());
}
/** Only Yoco's own hosted page may be opened for payment. */
export function providerCheckout(value: string): string {
  const url = new URL(value);
  if (
    url.protocol !== "https:" ||
    url.username ||
    url.password ||
    (url.port && url.port !== "443") ||
    url.hostname !== "c.yoco.com"
  )
    throw new Error("The provider checkout address could not be verified.");
  return url.href;
}
export function ticketQr(code: string): string {
  if (!code || code.length > 500) throw new Error("Invalid ticket code.");
  const qr = createQr(0, "M");
  qr.addData(code, "Byte");
  qr.make();
  return qr.createDataURL(6, 24);
}
export const ticketsKey = (accountId: string) =>
  `divinecommunityspace.tickets.${accountId}`;
export function parseOrders(raw: string | null): StoredOrder[] {
  if (!raw) return [];
  try {
    const list = JSON.parse(raw);
    if (!Array.isArray(list)) return [];
    return list.filter(
      (o): o is StoredOrder =>
        o &&
        typeof o.id === "string" &&
        typeof o.token === "string" &&
        typeof o.title === "string" &&
        typeof o.startsAt === "string" &&
        typeof o.timeZone === "string" &&
        typeof o.createdAt === "string" &&
        (o.checkoutUrl === null || typeof o.checkoutUrl === "string"),
    );
  } catch {
    return [];
  }
}
/** Newest first, one entry per order, at most 50. */
export function withOrder(
  list: StoredOrder[],
  order: StoredOrder,
): StoredOrder[] {
  return [order, ...list.filter((o) => o.id !== order.id)].slice(0, 50);
}
export function whenText(iso: string, timeZone: string): string {
  return new Intl.DateTimeFormat("en-ZA", {
    timeZone,
    weekday: "short",
    day: "numeric",
    month: "short",
    hour: "2-digit",
    minute: "2-digit",
  }).format(new Date(iso));
}
export function stateText(state: OrderState): string {
  return {
    AWAITING_PAYMENT: "Awaiting payment",
    PAID: "Tickets ready",
    EXPIRED: "Order expired",
    TEST_PAYMENT: "Test payment · no tickets",
    REFUNDED: "Refunded",
    IN_REVIEW: "Being reviewed by the church",
  }[state];
}
