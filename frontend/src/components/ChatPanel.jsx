import { useEffect, useRef, useState } from "react";
import { Link } from "react-router-dom";
import { ArrowLeft, Lock, Send } from "lucide-react";
import bee from "../assets/bee.svg";
import PersonAvatar from "./PersonAvatar";
import Tag from "./Tag";
import TermsModal from "./TermsModal";
import { MOCK_LISTINGS } from "../data/mockListings";
import { dayKey, formatDayLabel, formatTime } from "../utils/dateFormatters";
import {
  getOtherPerson,
  getRoleText,
  isBeestieThread,
} from "../utils/conversationHelpers";
import { playButtonSound } from "../utils/buttonSound";

const headerActionClass =
  "inline-flex shrink-0 items-center justify-center rounded-full border border-[#B8750D] bg-linear-to-b from-[#FFF0A6] via-[#F4B315] to-[#E59312] px-4 py-2 font-manrope text-xs font-semibold whitespace-nowrap text-[#1C1917] shadow-[0_2px_10px_rgba(229,147,18,0.28)] transition-all duration-200 hover:-translate-y-0.5 hover:brightness-105 active:translate-y-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8E5915] focus-visible:ring-offset-2 sm:px-6 sm:py-2.5 sm:text-sm";

function MessageBubble({ message, isMine }) {
  return (
    <div className={`flex flex-col ${isMine ? "items-end" : "items-start"}`}>
      <p
        className={`max-w-[85%] whitespace-pre-wrap wrap-break-word rounded-2xl px-4 py-2.5 font-manrope text-sm leading-6 text-[#1A141A] sm:max-w-[75%] ${
          isMine
            ? "rounded-br-md border border-[#E59312]/40 bg-[#F4B315]/30"
            : "rounded-bl-md border border-[#D3AF85]/40 bg-white"
        }`}
      >
        {message.text}
      </p>
      <span className="mt-1 font-manrope text-[11px] text-[#5A5248]">
        {formatTime(message.sentAt)}
      </span>
    </div>
  );
}

// The right side of the Messages page: header, messages, and the text box.
//   thread     - the open conversation
//   viewer     - the logged-in user
//   canMessage - false when the account is not verified yet
//   headerRef  - lets the page move keyboard focus here
export default function ChatPanel({
  thread,
  viewer,
  canMessage,
  onSend,
  onBack,
  headerRef,
}) {
  const [text, setText] = useState("");
  const [showTerms, setShowTerms] = useState(false);
  const logRef = useRef(null);

  const other = getOtherPerson(thread, viewer.id);
  const beestie = isBeestieThread(thread);
  const listing = MOCK_LISTINGS.find((item) => item.id === thread.listingId);

  // Keep the newest message in view.
  useEffect(() => {
    const log = logRef.current;
    if (log) log.scrollTop = log.scrollHeight;
  }, [thread.id, thread.messages.length]);

  function handleSubmit(event) {
    event.preventDefault();
    const trimmed = text.trim();
    if (!trimmed || !canMessage) return;

    playButtonSound();
    onSend(trimmed);
    setText("");
  }

  let previousDay = "";

  return (
    <>
      {/* Header */}
      <div className="flex items-center justify-between gap-3 border-b border-[#D3AF85]/40 px-4 py-3 sm:px-5">
        <div className="flex min-w-0 flex-1 items-center gap-3">
          <button
            type="button"
            onClick={onBack}
            aria-label="Back to conversations"
            className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-[#423738] transition-colors hover:bg-[#FFF3D0] lg:hidden"
          >
            <ArrowLeft size={20} aria-hidden="true" />
          </button>

          <PersonAvatar avatarKey={other.avatarKey} name={other.name} />

          <div className="min-w-0 flex-1">
            <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
              <h2
                ref={headerRef}
                tabIndex={-1}
                className="font-manrope text-sm font-bold text-[#1A141A]"
              >
                {other.name}
              </h2>
              <span className="font-manrope text-xs text-[#5A5248]">
                {beestie ? "Beestie • " : ""}
                {getRoleText(other)}
              </span>
              {other.isVerified && <Tag tone="green">Verified</Tag>}
            </div>

            <p className="mt-0.5 flex items-center gap-1 truncate font-manrope text-xs font-bold text-[#8E5915]">
              {beestie ? (
                <>
                  <img
                    src={bee}
                    alt=""
                    aria-hidden="true"
                    className="h-3.5 w-3.5"
                  />
                  Beestie Roommate Match
                </>
              ) : (
                (listing?.title ?? "Listing")
              )}
            </p>
          </div>
        </div>

        {!beestie && listing && (
          <div className="flex shrink-0 items-center justify-end">
            <Link
              to={`/hives/${listing.id}`}
              onClick={playButtonSound}
              className={headerActionClass}
            >
              View Listing →
            </Link>
          </div>
        )}
      </div>

      {/* Messages */}
      <div
        ref={logRef}
        role="log"
        aria-label={`Messages with ${other.name}`}
        tabIndex={0}
        className="min-h-0 flex-1 space-y-3 overflow-y-auto px-4 py-4"
      >
        <div className="mx-auto max-w-xl rounded-xl border border-[#F4B315]/50 bg-[#FFF3D0] px-4 py-3 text-center font-manrope text-xs leading-5 text-[#70420F]">
          <span className="font-bold">Hive Community Reminder:</span> Please
          keep conversations respectful and courteous. Profanity, harassment,
          hate speech, and scam solicitations are strictly prohibited under
          Hive&apos;s{" "}
          <button
            type="button"
            onClick={() => setShowTerms(true)}
            className="font-bold underline hover:text-[#8E5915]"
          >
            Terms &amp; Conditions
          </button>{" "}
          and may result in account suspension. Avoid sharing sensitive personal
          IDs or sending advance payments without viewing the unit first.
        </div>

        {thread.messages.length === 0 && (
          <div className="mx-auto mt-6 max-w-md rounded-xl border border-[#D3AF85]/40 bg-white px-5 py-4 text-center">
            <p className="font-manrope text-sm font-bold text-[#1A141A]">
              This is the start of your conversation with {other.name}
            </p>
            <p className="mt-1 font-manrope text-sm leading-6 text-[#423738]">
              {beestie
                ? "Say hello and introduce yourself! Discuss your preferred listings, monthly budget share, study habits, and room-hunting plans."
                : "Say hello and introduce yourself! Ask about the unit, the payment terms, or when you can visit."}
            </p>
          </div>
        )}

        {thread.messages.map((message) => {
          const day = dayKey(message.sentAt);
          const showDay = day !== previousDay;
          previousDay = day;

          return (
            <div key={message.id} className="space-y-3">
              {showDay && (
                <p className="text-center font-manrope text-xs font-semibold text-[#5A5248]">
                  {formatDayLabel(message.sentAt)}
                </p>
              )}
              <MessageBubble
                message={message}
                isMine={message.senderId === viewer.id}
              />
            </div>
          );
        })}
      </div>

      {/* Text box */}
      <div className="border-t border-[#D3AF85]/40 p-3">
        {canMessage ? (
          <form onSubmit={handleSubmit} className="flex items-center gap-2">
            <label htmlFor="chat-message" className="sr-only">
              Message to {other.name}
            </label>
            <input
              id="chat-message"
              type="text"
              value={text}
              onChange={(event) => setText(event.target.value)}
              maxLength={1000}
              autoComplete="off"
              placeholder="Type a respectful message..."
              className="h-11 min-w-0 flex-1 rounded-xl border border-[#D3AF85]/50 bg-white px-3.5 font-manrope text-sm text-[#1A141A] outline-none transition-colors placeholder:text-[#B5A69A] focus:border-[#F4B315]"
            />
            <button
              type="submit"
              disabled={!text.trim()}
              className="flex h-11 shrink-0 items-center gap-2 rounded-xl bg-[#E59312] px-5 font-manrope text-sm font-bold text-[#1A141A] transition-colors hover:bg-[#F4B315] disabled:cursor-not-allowed disabled:opacity-60"
            >
              <Send size={16} aria-hidden="true" />
              Send
            </button>
          </form>
        ) : (
          <div className="flex items-start gap-2 rounded-xl border border-dashed border-[#D3AF85] bg-[#FFF9E8] p-3 font-manrope text-xs leading-5 text-[#423738]">
            <Lock size={16} className="mt-0.5 shrink-0" aria-hidden="true" />
            <p>
              Messaging unlocks once your account is verified.{" "}
              <Link
                to="/settings"
                className="font-bold text-[#8E5915] underline hover:text-[#E59312]"
              >
                Check your verification status
              </Link>
            </p>
          </div>
        )}
      </div>

      {showTerms && <TermsModal onClose={() => setShowTerms(false)} />}
    </>
  );
}
