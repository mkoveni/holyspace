import { Pressable, Text, View } from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { router } from "expo-router";
import { useSession } from "@/core/session";
import { memberOrders } from "@/core/ticket-orders";
import { stateText, whenText, type MemberOrder } from "@/core/tickets";
import { useLoad } from "@/hooks/use-load";
import { Badge, EmptyState, Message, Screen } from "@/ui/components";
import { colors, ui } from "@/ui/theme";

export default function MyTickets() {
  const { account, api } = useSession();
  const { data, loading, reload } = useLoad(
    () =>
      account
        ? memberOrders(account.id, () =>
            api<{ orders: MemberOrder[] }>("/api/member/ticket-orders"),
          )
        : Promise.resolve({ orders: [], offline: false }),
    [account?.id],
  );
  return (
    <Screen
      refreshing={loading}
      onRefresh={() => void reload()}
      back={{
        label: "Back",
        onPress: () =>
          router.canGoBack() ? router.back() : router.replace("/events"),
      }}
    >
      <Text accessibilityRole="header" style={ui.title}>
        My tickets
      </Text>
      {data?.offline && (
        <Message text="Showing tickets saved on this phone. Connect to see all your tickets." />
      )}
      {data && !data.orders.length && (
        <EmptyState
          icon="ticket-outline"
          title="No tickets yet."
          text="Tickets you buy while signed in appear here on every device you sign in on."
          action={{
            title: "Browse events",
            onPress: () => router.replace("/events"),
          }}
        />
      )}
      {data?.orders.map((o) => (
        <Pressable
          key={o.id}
          accessibilityRole="button"
          accessibilityLabel={`Tickets for ${o.title}`}
          onPress={() =>
            router.push({
              pathname: "/ticket-order/[id]",
              params: { id: o.id },
            })
          }
          style={[
            ui.card,
            { flexDirection: "row", alignItems: "center", gap: 12 },
          ]}
        >
          <View style={{ flex: 1, gap: 4 }}>
            <Text style={ui.h3}>{o.title}</Text>
            <Text style={ui.caption}>{whenText(o.startsAt, o.timeZone)}</Text>
            {!data.offline && (
              <View style={{ alignSelf: "flex-start" }}>
                <Badge
                  text={stateText(o.state)}
                  tone={
                    o.state === "PAID"
                      ? "success"
                      : o.state === "AWAITING_PAYMENT"
                        ? "gold"
                        : "danger"
                  }
                />
              </View>
            )}
          </View>
          <Ionicons name="chevron-forward" size={18} color={colors.faint} />
        </Pressable>
      ))}
    </Screen>
  );
}
