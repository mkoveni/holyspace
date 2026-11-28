import { useEffect, useState } from "react";
import { Text, View } from "react-native";
import { Image } from "expo-image";
import { router, useLocalSearchParams } from "expo-router";
import { openBrowserAsync } from "expo-web-browser";
import { useSession } from "@/core/session";
import { money } from "@/core/money";
import { findOrder, memberOrders } from "@/core/ticket-orders";
import {
  stateText,
  ticketQr,
  whenText,
  type MemberOrder,
  type OrderStatus,
  type StoredOrder,
  type Wallet,
} from "@/core/tickets";
import { useLoad } from "@/hooks/use-load";
import { Badge, Button, InfoRow, Message, Screen } from "@/ui/components";
import { SkeletonBlock } from "@/ui/skeleton";
import { colors, ui } from "@/ui/theme";

interface Loaded {
  order: StoredOrder;
  status: OrderStatus;
  wallet: Wallet | null;
}

export default function TicketOrder() {
  const { id } = useLocalSearchParams<{ id: string }>(),
    { api, account } = useSession();
  const { data, loading, error, reload } = useLoad<Loaded | null>(async () => {
    if (!account) return null;
    // The church knows every order this account placed, on any device; this phone only remembers the payment link.
    const local = await findOrder(account.id, id);
    const listed = (
      await memberOrders(account.id, () =>
        api<{ orders: MemberOrder[] }>("/api/member/ticket-orders"),
      )
    ).orders.find((o) => o.id === id);
    if (!listed) return null;
    const order: StoredOrder = {
      id: listed.id,
      token: listed.accessToken,
      title: listed.title,
      startsAt: listed.startsAt,
      timeZone: listed.timeZone,
      checkoutUrl: local?.checkoutUrl ?? null,
      createdAt: listed.createdAt,
    };
    const status = await api<OrderStatus>(
      "/api/public/ticket-orders/status",
      "POST",
      { token: order.token },
    );
    const wallet = status.walletToken
      ? await api<Wallet>("/api/public/ticket-orders/wallet", "POST", {
          token: status.walletToken,
        })
      : null;
    return { order, status, wallet };
  }, [id, account?.id]);
  const [busy, setBusy] = useState(false),
    [actionError, setActionError] = useState("");
  const waiting = data?.status.state === "AWAITING_PAYMENT";
  // While payment is pending, keep asking the church whether it has been confirmed.
  useEffect(() => {
    if (!waiting) return;
    const timer = setInterval(() => void reload(), 5000);
    return () => clearInterval(timer);
  }, [waiting, reload]);

  async function resume() {
    if (!data?.order.checkoutUrl || busy) return;
    setBusy(true);
    setActionError("");
    try {
      await openBrowserAsync(data.order.checkoutUrl, {
        toolbarColor: colors.green,
        showTitle: false,
      });
      await reload();
    } catch (e) {
      setActionError(
        e instanceof Error ? e.message : "Unable to open checkout.",
      );
    } finally {
      setBusy(false);
    }
  }
  const state = data?.status.state;
  return (
    <Screen
      refreshing={loading}
      onRefresh={() => void reload()}
      back={{
        label: "My tickets",
        onPress: () =>
          router.canGoBack() ? router.back() : router.replace("/my-tickets"),
      }}
    >
      <Message text={error} error />
      <Message text={actionError} error />
      {!data && !error && !loading && (
        <Message text="We could not find this order on your account. Check your email for your tickets." />
      )}
      {!data && !error && loading && <SkeletonBlock />}
      {data && state && (
        <>
          <View style={{ gap: 6 }}>
            <Text style={ui.eyebrow}>
              {whenText(data.order.startsAt, data.order.timeZone)}
            </Text>
            <Text accessibilityRole="header" style={ui.title}>
              {data.order.title}
            </Text>
            <View style={{ alignSelf: "flex-start" }}>
              <Badge
                text={stateText(state)}
                tone={
                  state === "PAID"
                    ? "success"
                    : state === "AWAITING_PAYMENT" || state === "IN_REVIEW"
                      ? "gold"
                      : "danger"
                }
              />
            </View>
          </View>
          {state === "AWAITING_PAYMENT" && (
            <View style={ui.card}>
              <Text style={ui.body}>
                Your seats are held while you pay. Complete payment on Yoco’s
                secure page; this screen updates when the church confirms it.
              </Text>
              {data.order.checkoutUrl && (
                <Button
                  title="Continue to payment"
                  variant="gold"
                  icon="lock-closed"
                  busy={busy}
                  onPress={() => void resume()}
                />
              )}
            </View>
          )}
          {state === "EXPIRED" && (
            <Message text="Payment was not completed in time and the seats were released. If you were charged, contact the church office; do not pay again." />
          )}
          {state === "IN_REVIEW" && (
            <Message text="Your payment needs a check by the church office. You will be emailed once it is sorted out." />
          )}
          {state === "TEST_PAYMENT" && (
            <Message text="This was a test payment. No tickets were issued." />
          )}
          {state === "REFUNDED" && <Message text="This order was refunded." />}
          {data.wallet && state === "PAID" && (
            <>
              <View style={ui.group}>
                <InfoRow
                  icon="location-outline"
                  title={data.wallet.event.venueName}
                  subtitle={data.wallet.event.venueAddress}
                />
                <InfoRow
                  last
                  icon="receipt-outline"
                  title={`Total paid ${money(data.wallet.totalMinor)}`}
                  subtitle={
                    data.wallet.feeMinor
                      ? `Includes ${money(data.wallet.feeMinor)} card fee`
                      : "No card fee"
                  }
                />
              </View>
              {data.wallet.tickets.map((t, i) => (
                <View key={t.id} style={[ui.card, { alignItems: "center" }]}>
                  <Text style={ui.eyebrow}>
                    TICKET {i + 1} OF {data.wallet!.tickets.length}
                  </Text>
                  <Text style={ui.h2}>{t.type}</Text>
                  <Text style={ui.body}>{t.holder}</Text>
                  {t.status === "VOID" || !t.code ? (
                    <Badge tone="danger" text="Cancelled" />
                  ) : (
                    <>
                      <View
                        style={{
                          backgroundColor: "#FFFFFF",
                          borderRadius: 18,
                          padding: 12,
                        }}
                      >
                        <Image
                          accessibilityLabel={`QR code for ${t.type} ticket ${i + 1}`}
                          source={{ uri: ticketQr(t.code) }}
                          cachePolicy="none"
                          style={{ width: 220, height: 220 }}
                          contentFit="contain"
                        />
                      </View>
                      {t.status === "CHECKED_IN" ? (
                        <Badge tone="success" text="Checked in" />
                      ) : (
                        <Text style={ui.caption}>Show this at the door.</Text>
                      )}
                    </>
                  )}
                </View>
              ))}
            </>
          )}
        </>
      )}
    </Screen>
  );
}
