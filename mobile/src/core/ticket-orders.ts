import { vault } from "./vault";
import {
  parseOrders,
  ticketsKey,
  withOrder,
  type MemberOrder,
  type StoredOrder,
} from "./tickets";

export async function loadOrders(accountId: string): Promise<StoredOrder[]> {
  return parseOrders(await vault.read(ticketsKey(accountId)));
}
export async function rememberOrder(
  accountId: string,
  order: StoredOrder,
): Promise<void> {
  const list = await loadOrders(accountId);
  await vault.write(
    ticketsKey(accountId),
    JSON.stringify(withOrder(list, order)),
  );
}
export async function findOrder(
  accountId: string,
  id: string,
): Promise<StoredOrder | null> {
  return (await loadOrders(accountId)).find((o) => o.id === id) ?? null;
}

/** The member's orders from the church (every device), falling back to this phone's own record when offline. */
export async function memberOrders(
  accountId: string,
  fetchOrders: () => Promise<{ orders: MemberOrder[] }>,
): Promise<{ orders: MemberOrder[]; offline: boolean }> {
  try {
    return { orders: (await fetchOrders()).orders, offline: false };
  } catch {
    const local = await loadOrders(accountId);
    return {
      offline: true,
      orders: local.map((o) => ({
        id: o.id,
        accessToken: o.token,
        state: "AWAITING_PAYMENT" as const,
        title: o.title,
        startsAt: o.startsAt,
        timeZone: o.timeZone,
        totalMinor: 0,
        seats: 0,
        createdAt: o.createdAt,
      })),
    };
  }
}
