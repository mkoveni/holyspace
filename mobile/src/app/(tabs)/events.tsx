import { useState } from "react";
import { useSession } from "@/core/session";
import type { MemberEvents } from "@/core/models";
import { useLoad } from "@/hooks/use-load";
import {
  Appear,
  Button,
  EmptyState,
  Message,
  NoticeCard,
  PageHeader,
  Pager,
  Screen,
  Segmented,
} from "@/ui/components";
import { EventCard } from "@/ui/event-card";
import { TicketEventCard } from "@/ui/ticket-event-card";
import { router } from "expo-router";
import type { PublicEventSummary } from "@/core/tickets";
import { SkeletonList } from "@/ui/skeleton";
export default function EventsScreen() {
  const { api } = useSession();
  const [mode, setMode] = useState<"all" | "mine" | "tickets">("all"),
    [offset, setOffset] = useState(0);
  const mine = mode === "mine";
  const { data, loading, error, reload } = useLoad(
    () =>
      mode === "tickets"
        ? Promise.resolve(null)
        : api<MemberEvents>(
            `/api/member/events?mine=${mine}&limit=25&offset=${offset}`,
          ),
    [mode, offset],
  );
  const tickets = useLoad(
    () =>
      mode === "tickets"
        ? api<{ events: PublicEventSummary[] }>("/api/public/events")
        : Promise.resolve(null),
    [mode],
  );
  function choose(value: boolean) {
    setOffset(0);
    setMode(value ? "mine" : "all");
  }
  return (
    <Screen
      refreshing={loading || tickets.loading}
      onRefresh={() => {
        void reload();
        void tickets.reload();
      }}
    >
      <PageHeader
        eyebrow="Gather. Belong. Grow."
        title="Make room for community."
        intro="Find your next gathering and keep your plans close. Upcoming six months."
      />
      <Segmented
        value={mode}
        options={[
          { value: "all", label: "Discover" },
          { value: "mine", label: "My bookings" },
          { value: "tickets", label: "Tickets" },
        ]}
        onChange={(v) => {
          setOffset(0);
          setMode(v as "all" | "mine" | "tickets");
        }}
      />
      <Message text={mode === "tickets" ? tickets.error : error} error />
      {mode === "tickets" ? (
        <>
          <Button
            title="My tickets"
            variant="secondary"
            icon="ticket-outline"
            onPress={() => router.push("/my-tickets")}
          />
          {!tickets.data && !tickets.error && <SkeletonList />}
          {tickets.data && !tickets.data.events.length && (
            <EmptyState
              icon="ticket-outline"
              title="No tickets on sale."
              text="There are no ticketed events on sale right now. Check back soon."
            />
          )}
          {tickets.data?.events.map((event, i) => (
            <Appear key={event.occurrenceId} index={i}>
              <TicketEventCard event={event} />
            </Appear>
          ))}
        </>
      ) : (
        <>
          {!data && !error && <SkeletonList />}
          {data && !data.verified ? (
            <NoticeCard
              title="Let’s connect your events."
              text="Ask the church office to verify your member identity before browsing or booking events."
            />
          ) : (
            data && (
              <>
                {!data.items.length && (
                  <EmptyState
                    icon="calendar-outline"
                    title={
                      mine
                        ? "Your next chapter awaits."
                        : "More moments are on their way."
                    }
                    text={
                      mine
                        ? "You have no upcoming bookings. Explore the church calendar to find your next gathering."
                        : "There are no published gatherings in the next six months. Check back soon."
                    }
                    action={
                      mine
                        ? {
                            title: "Discover events",
                            onPress: () => choose(false),
                          }
                        : undefined
                    }
                  />
                )}
                {data.items.map((event, i) => (
                  <Appear key={event.id} index={i}>
                    <EventCard event={event} />
                  </Appear>
                ))}
                <Pager
                  hasPrevious={offset > 0}
                  hasNext={data.hasMore}
                  disabled={loading}
                  previous={{
                    title: "Previous events",
                    onPress: () => setOffset(Math.max(0, offset - 25)),
                  }}
                  next={{
                    title: "More events",
                    onPress: () => setOffset(offset + 25),
                  }}
                />
              </>
            )
          )}
        </>
      )}
    </Screen>
  );
}
