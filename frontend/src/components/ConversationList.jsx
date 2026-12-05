import { Link } from "react-router-dom";
import { ArrowLeft, MessageSquare } from "lucide-react";
import bee from "../assets/bee.svg";
import EmptyState from "./EmptyState";
import PersonAvatar from "./PersonAvatar";
import { MOCK_LISTINGS } from "../data/mockListings";
import { formatShortDate } from "../utils/dateFormatters";
import {
  countUnread,
  getLastActivityTime,
  getListLabel,
  getOtherPerson,
  getPreview,
  isBeestieThread,
} from "../utils/conversationHelpers";
import { playButtonSound } from "../utils/buttonSound";

function ListSkeleton() {
  return (
    <ul aria-hidden="true" className="flex flex-col">
      {[1, 2, 3, 4].map((item) => (
        <li
          key={item}
          className="flex animate-pulse items-center gap-3 border-b border-[#D3AF85]/30 px-4 py-4"
        >
          <span className="h-11 w-11 shrink-0 rounded-full bg-[#D3AF85]/40" />
          <span className="flex-1 space-y-2">
            <span className="block h-3 w-2/3 rounded bg-[#D3AF85]/40" />
            <span className="block h-3 w-1/2 rounded bg-[#D3AF85]/30" />
          </span>
        </li>
      ))}
    </ul>
  );
}

// Left side of the Messages page.
export default function ConversationList({
  threads,
  isLoading,
  activeId,
  viewerId,
  canOpenBeestieFinder = false,
  onSelect,
}) {
  return (
    <>
      {canOpenBeestieFinder && (
        <div className="border-b border-[#D3AF85]/40 px-4 py-3">
          <Link
            to="/beesties"
            onClick={playButtonSound}
            className="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#E59312] px-5 font-manrope text-sm font-bold text-[#1A141A] transition-colors hover:bg-[#F4B315] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8E5915] focus-visible:ring-offset-2"
          >
            <ArrowLeft size={16} aria-hidden="true" />
            <span>Beestie Finder</span>
          </Link>
        </div>
      )}

      <h2 className="border-b border-[#D3AF85]/40 px-4 py-4 font-barlow text-lg font-bold text-[#1A141A]">
        Conversations{isLoading ? "" : ` (${threads.length})`}
      </h2>

      <div className="min-h-0 flex-1 overflow-y-auto">
        {isLoading ? (
          <ListSkeleton />
        ) : threads.length === 0 ? (
          <div className="p-4">
            <EmptyState
              icon={MessageSquare}
              title="No conversations yet"
              action={
                <Link
                  to="/hives"
                  className="font-manrope text-sm font-bold text-[#8E5915] underline hover:text-[#E59312]"
                >
                  Browse the Hives Hub
                </Link>
              }
            >
              Message a Keeper from a listing, or a Beestie from Find a Beestie!
              to start chatting.
            </EmptyState>
          </div>
        ) : (
          <ul>
            {threads.map((thread) => {
              const other = getOtherPerson(thread, viewerId);
              const isActive = thread.id === activeId;
              const unread = countUnread(thread, viewerId);
              const preview = getPreview(thread, viewerId);
              const listing = MOCK_LISTINGS.find(
                (item) => item.id === thread.listingId,
              );

              return (
                <li key={thread.id}>
                  <button
                    type="button"
                    onClick={() => onSelect(thread.id)}
                    aria-current={isActive ? "true" : undefined}
                    className={`flex w-full items-start gap-3 border-b border-l-4 border-b-[#D3AF85]/30 px-4 py-3 text-left transition-colors hover:bg-[#FFF3D0] ${
                      isActive
                        ? "border-l-[#E59312] bg-[#FFF3D0]"
                        : "border-l-transparent"
                    }`}
                  >
                    <span className="relative shrink-0">
                      <PersonAvatar
                        avatarKey={other.avatarKey}
                        name={other.name}
                      />
                      {unread > 0 && (
                        <span
                          aria-hidden="true"
                          className="absolute -right-0.5 -top-0.5 h-2.5 w-2.5 animate-pulse rounded-full bg-red-500 ring-2 ring-[#FFFCF5]"
                        />
                      )}
                    </span>

                    <span className="min-w-0 flex-1">
                      <span className="flex items-baseline justify-between gap-2">
                        <span className="truncate font-manrope text-sm font-bold text-[#1A141A]">
                          {other.name}{" "}
                          <span className="font-medium text-[#5A5248]">
                            ({getListLabel(thread, other)})
                          </span>
                        </span>
                        <span className="shrink-0 font-manrope text-xs text-[#5A5248]">
                          {formatShortDate(
                            new Date(getLastActivityTime(thread)).toISOString(),
                          )}
                        </span>
                      </span>

                      <span className="mt-0.5 flex items-center gap-1 truncate font-manrope text-xs font-bold text-[#8E5915]">
                        {isBeestieThread(thread) ? (
                          <>
                            <img
                              src={bee}
                              alt=""
                              aria-hidden="true"
                              className="h-3.5 w-3.5 shrink-0"
                            />
                            Beestie Roommate Match
                          </>
                        ) : (
                          (listing?.title ?? "Listing")
                        )}
                      </span>

                      <span className="mt-0.5 flex items-center justify-between gap-2">
                        <span
                          className={`truncate font-manrope text-xs ${
                            preview ? "text-[#423738]" : "italic text-[#5A5248]"
                          }`}
                        >
                          {preview ?? "No messages yet - say hi!"}
                        </span>

                        {unread > 0 && (
                          <span className="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#E59312] px-1.5 font-manrope text-[11px] font-bold text-[#1A141A]">
                            <span aria-hidden="true">{unread}</span>
                            <span className="sr-only">
                              {unread} unread{" "}
                              {unread === 1 ? "message" : "messages"}
                            </span>
                          </span>
                        )}
                      </span>
                    </span>
                  </button>
                </li>
              );
            })}
          </ul>
        )}
      </div>
    </>
  );
}
