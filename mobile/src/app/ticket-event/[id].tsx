import { useState } from "react";
import { Pressable, Text, View } from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { router, useLocalSearchParams } from "expo-router";
import { randomUUID } from "expo-crypto";
import { openBrowserAsync } from "expo-web-browser";
import { useSession } from "@/core/session";
import { ApiError } from "@/core/http";
import { money } from "@/core/money";
import { rememberOrder } from "@/core/ticket-orders";
import {
  orderLines,
  providerCheckout,
  seatCount,
  subtotal,
  totalFor,
  validEmail,
  whenText,
  type PublicEventDetail,
  type StartedOrder,
} from "@/core/tickets";
import { useLoad } from "@/hooks/use-load";
import {
  Badge,
  Button,
  Field,
  InfoRow,
  Message,
  Screen,
  Sheet,
} from "@/ui/components";
import { CoverBanner } from "@/ui/cover-image";
import { success } from "@/ui/haptics";
import { SkeletonBlock } from "@/ui/skeleton";
import { colors, ui } from "@/ui/theme";

function Stepper({
  value,
  max,
  onChange,
  name,
}: {
  value: number;
  max: number;
  onChange: (n: number) => void;
  name: string;
}) {
  const button = (
    icon: "remove" | "add",
    next: number,
    disabled: boolean,
    label: string,
  ) => (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={label}
      disabled={disabled}
      onPress={() => onChange(next)}
      hitSlop={6}
      style={{
        width: 38,
        height: 38,
        borderRadius: 19,
        alignItems: "center",
        justifyContent: "center",
        backgroundColor: disabled ? colors.sunken : colors.goldSoft,
      }}
    >
      <Ionicons
        name={icon}
        size={20}
        color={disabled ? colors.faint : colors.ink}
      />
    </Pressable>
  );
  return (
    <View style={{ flexDirection: "row", alignItems: "center", gap: 12 }}>
      {button("remove", value - 1, value <= 0, `Fewer ${name} tickets`)}
      <Text
        accessibilityLabel={`${value} ${name} tickets`}
        style={[ui.h3, { minWidth: 20, textAlign: "center" }]}
      >
        {value}
      </Text>
      {button("add", value + 1, value >= max, `More ${name} tickets`)}
    </View>
  );
}

export default function TicketEvent() {
  const { id } = useLocalSearchParams<{ id: string }>(),
    { api, account, origin } = useSession();
  const { data, loading, error, reload } = useLoad(
    () =>
      api<PublicEventDetail>(`/api/public/events/${encodeURIComponent(id)}`),
    [id],
  );
  const [quantities, setQuantities] = useState<Record<string, number>>({}),
    [review, setReview] = useState(false),
    [name, setName] = useState(account?.displayName ?? ""),
    [email, setEmail] = useState(account?.email ?? ""),
    [invoice, setInvoice] = useState(false),
    [billName, setBillName] = useState(""),
    [billAddress, setBillAddress] = useState(""),
    [billVat, setBillVat] = useState(""),
    [busy, setBusy] = useState(false),
    [actionError, setActionError] = useState("");
  // One request id per order attempt, so a retry after a dropped connection never buys twice.
  const [requestId, setRequestId] = useState<string | null>(null);

  const seats = seatCount(quantities),
    sub = data ? subtotal(quantities, data.ticketTypes) : 0,
    total = data ? totalFor(sub, data.fees) : 0;

  function set(typeId: string, n: number) {
    setRequestId(null);
    setQuantities({ ...quantities, [typeId]: n });
  }
  function valid(): string {
    if (!name.trim()) return "Enter the name for these tickets.";
    if (!validEmail(email)) return "Enter a valid email address.";
    if (invoice && (!billName.trim() || !billAddress.trim()))
      return "Enter a name and address for the invoice, or turn it off.";
    return "";
  }
  async function buy() {
    if (!data || !account || busy) return;
    const problem = valid();
    if (problem) {
      setActionError(problem);
      return;
    }
    setBusy(true);
    setActionError("");
    const rid = requestId ?? randomUUID();
    setRequestId(rid);
    try {
      const started = await api<StartedOrder>(
        `/api/member/events/${encodeURIComponent(data.occurrenceId)}/ticket-orders`,
        "POST",
        {
          requestId: rid,
          quantities: orderLines(quantities),
          name: name.trim(),
          email: email.trim(),
          ...(invoice
            ? {
                billing: {
                  name: billName.trim(),
                  address: billAddress.trim(),
                  vatNumber: billVat.trim(),
                },
              }
            : {}),
        },
      );
      if (!started.accessToken)
        throw new Error("We could not start your order.");
      const checkoutUrl = started.checkout
        ? providerCheckout(started.checkout.url)
        : null;
      await rememberOrder(account.id, {
        id: started.id,
        token: started.accessToken,
        title: data.title,
        startsAt: data.startsAt,
        timeZone: data.timeZone,
        checkoutUrl,
        createdAt: new Date().toISOString(),
      });
      success();
      setReview(false);
      router.replace({
        pathname: "/ticket-order/[id]",
        params: { id: started.id },
      });
      if (checkoutUrl)
        await openBrowserAsync(checkoutUrl, {
          toolbarColor: colors.green,
          showTitle: false,
        });
    } catch (e) {
      if (e instanceof ApiError && e.status < 500) setRequestId(null);
      setActionError(
        e instanceof Error ? e.message : "We could not start your order.",
      );
    } finally {
      setBusy(false);
    }
  }
  void origin;
  const soldOut = data && !data.available;
  return (
    <Screen
      refreshing={loading}
      onRefresh={() => void reload()}
      back={{
        label: "Back to events",
        onPress: () =>
          router.canGoBack() ? router.back() : router.replace("/events"),
      }}
    >
      <Message text={error} error />
      {!data && !error && <SkeletonBlock />}
      {data && (
        <>
          <CoverBanner
            url={data.coverImageUrl ?? data.bannerImageUrl}
            label={`Cover image for ${data.title}`}
          />
          <View style={{ gap: 6 }}>
            <Text style={ui.eyebrow}>
              {whenText(data.startsAt, data.timeZone)}
            </Text>
            <Text
              accessibilityRole="header"
              style={[ui.title, { fontSize: 28, lineHeight: 34 }]}
            >
              {data.title}
            </Text>
            {soldOut && <Badge tone="warning" text="Sold out" />}
          </View>
          <View style={ui.group}>
            <InfoRow
              icon="time-outline"
              title={`Until ${new Date(data.endsAt).toLocaleTimeString(
                "en-ZA",
                {
                  timeZone: data.timeZone,
                  hour: "2-digit",
                  minute: "2-digit",
                },
              )}`}
              subtitle={data.timeZone}
            />
            <InfoRow
              last
              icon="location-outline"
              title={data.venueName}
              subtitle={data.venueAddress}
            />
          </View>
          {!!data.description && (
            <View style={ui.card}>
              <Text style={ui.body}>{data.description}</Text>
            </View>
          )}
          <View style={ui.card}>
            <Text style={ui.h2}>Choose your tickets</Text>
            {data.ticketTypes.map((t) => (
              <View
                key={t.id}
                style={{
                  flexDirection: "row",
                  alignItems: "center",
                  gap: 12,
                  paddingVertical: 6,
                }}
              >
                <View style={{ flex: 1, gap: 2 }}>
                  <Text style={ui.h3}>{t.name}</Text>
                  {!!t.description && (
                    <Text style={ui.caption}>{t.description}</Text>
                  )}
                  <Text style={ui.body}>
                    {t.priceMinor === 0 ? "Free" : money(t.priceMinor)}
                  </Text>
                </View>
                {t.available ? (
                  <Stepper
                    name={t.name}
                    value={quantities[t.id] ?? 0}
                    max={
                      (quantities[t.id] ?? 0) +
                      Math.max(0, data.maxPerOrder - seats)
                    }
                    onChange={(n) => set(t.id, n)}
                  />
                ) : (
                  <Badge tone="warning" text="Sold out" />
                )}
              </View>
            ))}
            <Text style={ui.caption}>
              Up to {data.maxPerOrder} tickets per order.
            </Text>
            {seats > 0 && (
              <View style={{ gap: 4 }}>
                <Text style={ui.body}>Tickets: {money(sub)}</Text>
                {total > sub && (
                  <Text style={ui.body}>
                    Card processing fee: {money(total - sub)}
                  </Text>
                )}
                <Text style={ui.h3}>Total: {money(total)}</Text>
              </View>
            )}
            <Button
              title={total === 0 && seats > 0 ? "Get free tickets" : "Continue"}
              variant="gold"
              icon="ticket-outline"
              disabled={seats === 0 || !!soldOut}
              onPress={() => {
                setActionError("");
                setReview(true);
              }}
            />
            <Button
              title="My tickets"
              variant="ghost"
              onPress={() => router.push("/my-tickets")}
            />
          </View>
        </>
      )}
      <Sheet
        title="Review your order"
        visible={review}
        onClose={() => {
          if (!busy) setReview(false);
        }}
      >
        <Message text={actionError} error />
        <Text style={ui.body}>
          {data?.title} · {seats} {seats === 1 ? "ticket" : "tickets"} ·{" "}
          {money(total)}. The total is confirmed by the church before you pay.
        </Text>
        <Field
          label="Name on the tickets"
          value={name}
          onChangeText={setName}
          autoComplete="name"
        />
        <Field
          label="Email for your tickets"
          value={email}
          onChangeText={setEmail}
          keyboardType="email-address"
          autoCapitalize="none"
          autoComplete="email"
        />
        <Button
          title={invoice ? "Remove invoice details" : "Add invoice details"}
          variant="ghost"
          onPress={() => setInvoice(!invoice)}
        />
        {invoice && (
          <>
            <Field
              label="Invoice name"
              value={billName}
              onChangeText={setBillName}
            />
            <Field
              label="Invoice address"
              value={billAddress}
              onChangeText={setBillAddress}
              multiline
            />
            <Field
              label="VAT number (optional)"
              value={billVat}
              onChangeText={setBillVat}
            />
          </>
        )}
        <Button
          title={
            total === 0 ? "Confirm free tickets" : "Pay securely with Yoco"
          }
          variant="gold"
          icon={total === 0 ? "checkmark" : "lock-closed"}
          busy={busy}
          onPress={() => void buy()}
        />
        <Text style={[ui.caption, { textAlign: "center" }]}>
          Card details are entered only on Yoco’s secure page, never in this
          app.
        </Text>
      </Sheet>
    </Screen>
  );
}
