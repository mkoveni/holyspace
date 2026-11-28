import assert from "node:assert/strict";
import { test } from "node:test";
import {
  orderLines,
  parseOrders,
  providerCheckout,
  seatCount,
  subtotal,
  ticketQr,
  totalFor,
  validEmail,
  withOrder,
  type StoredOrder,
} from "../src/core/tickets.ts";
import { coverImageSource } from "../src/core/http.ts";

const fees = { effectiveRatePpm: 33925, fixedMinor: 0 };
const types = [
  {
    id: "a",
    name: "General",
    description: "",
    priceMinor: 20000,
    available: true,
  },
  { id: "b", name: "VIP", description: "", priceMinor: 50000, available: true },
];
const order = (id: string): StoredOrder => ({
  id,
  token: "t",
  title: "Conference",
  startsAt: "2026-12-01T08:00:00Z",
  timeZone: "Africa/Johannesburg",
  checkoutUrl: null,
  createdAt: "2026-11-14T10:00:00Z",
});

test("totals add the processing fee on top and free orders cost nothing", () => {
  assert.equal(totalFor(0, fees), 0);
  assert.ok(totalFor(20000, fees) > 20000);
  assert.equal(totalFor(20000, { effectiveRatePpm: 0, fixedMinor: 0 }), 20000);
});
test("quantities price from the catalogue and zero lines are dropped", () => {
  const q = { a: 2, b: 0 };
  assert.equal(subtotal(q, types), 40000);
  assert.equal(seatCount(q), 2);
  assert.deepEqual(orderLines(q), { a: 2 });
});
test("only Yoco's hosted page may be opened for payment", () => {
  assert.equal(
    providerCheckout("https://c.yoco.com/checkout/one"),
    "https://c.yoco.com/checkout/one",
  );
  for (const bad of [
    "http://c.yoco.com/x",
    "https://evil.example/x",
    "https://c.yoco.com.evil.io/x",
    "https://u:p@c.yoco.com/x",
    "https://c.yoco.com:8443/x",
  ])
    assert.throws(() => providerCheckout(bad), bad);
});
test("emails are checked before an order starts", () => {
  assert.ok(validEmail("a@b.co"));
  for (const bad of ["", "a@b", "a b@c.d"]) assert.ok(!validEmail(bad), bad);
});
test("stored orders survive corruption, stay newest-first and unique", () => {
  assert.deepEqual(parseOrders(null), []);
  assert.deepEqual(parseOrders("{nope"), []);
  assert.deepEqual(parseOrders(JSON.stringify([{ id: 1 }, order("x")])), [
    order("x"),
  ]);
  const list = withOrder(withOrder([], order("1")), order("2"));
  assert.deepEqual(
    withOrder(list, order("1")).map((o) => o.id),
    ["1", "2"],
  );
});
test("ticket codes become QR images", () => {
  assert.match(ticketQr("some-ticket-code"), /^data:image\//);
  assert.throws(() => ticketQr(""));
});
test("public event pictures load only from the API's own media route", () => {
  const origin = "https://api.example.org";
  const id = "123e4567-e89b-12d3-a456-426614174000";
  assert.ok(coverImageSource(`/api/public/media/${id}`, origin));
  assert.equal(
    coverImageSource(`https://evil.example/api/public/media/${id}`, origin),
    null,
  );
});
