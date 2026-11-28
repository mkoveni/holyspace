import { Pressable, Text, View } from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { router } from "expo-router";
import { money } from "@/core/money";
import { whenText, type PublicEventSummary } from "@/core/tickets";
import { Badge } from "./components";
import { CoverThumb } from "./cover-image";
import { DateTile } from "./event-card";
import { colors, ui } from "./theme";

export function TicketEventCard({ event }: { event: PublicEventSummary }) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={`Tickets for ${event.title}`}
      onPress={() =>
        router.push({
          pathname: "/ticket-event/[id]",
          params: { id: event.occurrenceId },
        })
      }
      style={({ pressed }) => [
        ui.card,
        {
          flexDirection: "row",
          alignItems: "center",
          gap: 14,
          padding: 14,
          transform: [{ scale: pressed ? 0.99 : 1 }],
        },
      ]}
    >
      <CoverThumb
        url={event.coverImageUrl}
        size={56}
        fallback={
          <DateTile startsAt={event.startsAt} timeZone={event.timeZone} />
        }
      />
      <View style={{ flex: 1, gap: 4 }}>
        <Text style={ui.h3} numberOfLines={2}>
          {event.title}
        </Text>
        <Text style={ui.caption} numberOfLines={1}>
          {whenText(event.startsAt, event.timeZone)} · {event.venueName}
        </Text>
        <View style={{ marginTop: 4 }}>
          {event.available ? (
            <Badge
              tone="gold"
              text={
                event.fromPriceMinor === null
                  ? "Tickets available"
                  : event.fromPriceMinor === 0
                    ? "Free"
                    : `From ${money(event.fromPriceMinor)}`
              }
            />
          ) : (
            <Badge tone="warning" text="Sold out" />
          )}
        </View>
      </View>
      <Ionicons name="chevron-forward" size={18} color={colors.faint} />
    </Pressable>
  );
}
