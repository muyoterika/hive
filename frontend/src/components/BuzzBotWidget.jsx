import { useEffect, useRef, useState } from "react";
import { ChevronLeft, Send, Trash2, X } from "lucide-react";
import hiveMascot from "../assets/hive-mascot.PNG";
import { canUserAccess, findNavItem } from "../config/navItems";
import { useSession } from "../context/session";
import { clearBuzzBotChat, sendBuzzBotMessage } from "../services/mockApi";
import { playButtonSound } from "../utils/buttonSound";

// ----- Icon crop -----
const ICON_ZOOM = 2.2;
const ICON_FOCUS_X = 50;
const ICON_FOCUS_Y = 10;

const MAX_LENGTH = 1000;
const CLEARED_TEXT = "Chat cleared! How can I help you with HIVE? 🐝";

const WELCOME_MESSAGE = { id: "welcome", role: "bot", kind: "welcome" };

const ROLE_QUICK_PROMPTS = {
  seeker: [
    "Rooms under ₱4,000",
    "How does Find a Beestie work?",
    "How do I verify my PUP COR?",
  ],
  sharer: [
    "Tips for finding a roommate",
    "How to manage my Sharer listing",
    "Rooms under ₱4,000",
  ],
  keeper: [
    "Tips for pricing my room listing",
    "How to update listing availability",
    "How does Keeper ID verification work?",
  ],
};

function getBuzzBotPersona(user) {
  if (!user) return "seeker";
  if (user.role === "keeper") {
    return canUserAccess(user, findNavItem("beesties")) ? "sharer" : "keeper";
  }
  return "seeker";
}

function BuzzBotIcon({ className = "" }) {
  return (
    <span
      aria-hidden="true"
      className={`block shrink-0 overflow-hidden rounded-full ${className}`}
    >
      <img
        src={hiveMascot}
        alt=""
        className="h-full w-full object-cover"
        style={{
          objectPosition: `${ICON_FOCUS_X}% ${ICON_FOCUS_Y}%`,
          transform: `scale(${ICON_ZOOM})`,
          transformOrigin: `${ICON_FOCUS_X}% ${ICON_FOCUS_Y}%`,
        }}
      />
    </span>
  );
}

function WelcomeContent({ persona, onQuickPrompt }) {
  const prompts = ROLE_QUICK_PROMPTS[persona] ?? ROLE_QUICK_PROMPTS.seeker;

  return (
    <>
      <p>
        Hi there! I&apos;m <strong>BuzzBot</strong> 🐝 — your HIVE assistant!
      </p>
      <p className="mt-2">I can help you with:</p>
      <ul className="mt-1 list-disc space-y-0.5 pl-5">
        {persona === "keeper" ? (
          <>
            <li>Pricing, inclusions &amp; posting room listings</li>
            <li>Updating room occupancy &amp; managing photos</li>
            <li>Keeper ID verification &amp; messaging Seekers</li>
            <li>Verified tenant reviews &amp; platform guidelines</li>
          </>
        ) : persona === "sharer" ? (
          <>
            <li>Matching with compatible Beestie roommates</li>
            <li>Managing your Sharer listing &amp; availability</li>
            <li>Room recommendations by budget or area</li>
            <li>Verification, messaging &amp; reviews on HIVE</li>
          </>
        ) : (
          <>
            <li>Room recommendations by budget or area</li>
            <li>How to browse &amp; filter Hives Hub listings</li>
            <li>Finding roommates with Find a Beestie!</li>
            <li>PUP COR verification, messaging &amp; reviews</li>
          </>
        )}
      </ul>
      <div className="mt-2.5 flex flex-wrap gap-1.5">
        {prompts.map((prompt) => (
          <button
            key={prompt}
            type="button"
            onClick={() => onQuickPrompt(prompt)}
            className="rounded-full border border-[#D3AF85]/70 bg-[#FFF9E8] px-2.5 py-1 text-left font-manrope text-[11px] font-semibold text-[#70420F] transition-colors hover:border-[#E59312] hover:bg-[#FFF0A6]"
          >
            {prompt}
          </button>
        ))}
      </div>
    </>
  );
}

function Bubble({ message, persona, onQuickPrompt }) {
  const isUser = message.role === "user";

  return (
    <div className={`flex ${isUser ? "justify-end" : "justify-start"}`}>
      <div
        className={`max-w-[85%] wrap-break-word rounded-2xl px-3.5 py-2.5 font-manrope text-sm leading-6 ${
          isUser
            ? "rounded-br-md border border-[#E59312]/40 bg-[#F4B315]/30 text-[#1A141A]"
            : "rounded-bl-md border border-[#D3AF85]/40 bg-white text-[#1A141A]"
        } ${message.isError ? "italic text-red-700" : ""}`}
      >
        {message.kind === "welcome" ? (
          <WelcomeContent persona={persona} onQuickPrompt={onQuickPrompt} />
        ) : (
          <span className="whitespace-pre-wrap">{message.text}</span>
        )}
      </div>
    </div>
  );
}

export default function BuzzBotWidget() {
  const { user } = useSession();
  const persona = getBuzzBotPersona(user);

  const [isOpen, setIsOpen] = useState(false);
  const [messages, setMessages] = useState([WELCOME_MESSAGE]);
  const [text, setText] = useState("");
  const [isSending, setIsSending] = useState(false);

  const launcherRef = useRef(null);
  const inputRef = useRef(null);
  const logRef = useRef(null);
  const nextId = useRef(0);
  const chatVersion = useRef(0);

  function makeMessage(role, messageText, extra = {}) {
    nextId.current += 1;
    return {
      id: `buzz-${nextId.current}`,
      role,
      text: messageText,
      ...extra,
    };
  }

  useEffect(() => {
    if (isOpen) inputRef.current?.focus();
  }, [isOpen]);

  useEffect(() => {
    if (!isOpen) return;

    function handleKeyDown(event) {
      if (event.key === "Escape") {
        setIsOpen(false);
        launcherRef.current?.focus();
      }
    }

    document.addEventListener("keydown", handleKeyDown);
    return () => document.removeEventListener("keydown", handleKeyDown);
  }, [isOpen]);

  useEffect(() => {
    if (isOpen && logRef.current) {
      logRef.current.scrollTop = logRef.current.scrollHeight;
    }
  }, [messages, isSending, isOpen]);

  function handleToggle() {
    playButtonSound();
    setIsOpen((open) => !open);
  }

  function handleClear() {
    chatVersion.current += 1;
    setIsSending(false);
    setMessages([makeMessage("bot", CLEARED_TEXT)]);
    clearBuzzBotChat();
    inputRef.current?.focus();
  }

  async function sendPrompt(rawText) {
    const trimmed = rawText.trim();
    if (!trimmed || isSending) return;

    const version = chatVersion.current;

    setMessages((previous) => [...previous, makeMessage("user", trimmed)]);
    setText("");
    setIsSending(true);

    try {
      const { reply } = await sendBuzzBotMessage({ message: trimmed });

      if (version !== chatVersion.current) return;

      setMessages((previous) => [...previous, makeMessage("bot", reply)]);
    } catch {
      if (version !== chatVersion.current) return;

      setMessages((previous) => [
        ...previous,
        makeMessage("bot", "Failed to reach BuzzBot. Please try again.", {
          isError: true,
        }),
      ]);
    } finally {
      if (version === chatVersion.current) {
        setIsSending(false);
        inputRef.current?.focus();
      }
    }
  }

  async function handleSubmit(event) {
    event.preventDefault();
    await sendPrompt(text);
  }

  return (
    <div className="pointer-events-none fixed bottom-0 right-0 top-16 z-40 flex lg:pointer-events-auto lg:relative lg:bottom-auto lg:right-auto lg:top-auto lg:z-20 lg:h-full lg:shrink-0 [&>*]:pointer-events-auto">
      {/* Unified Bottom-Right "Ask BuzzBot" Oblong Pill Launcher */}
      <button
        ref={launcherRef}
        type="button"
        onClick={handleToggle}
        aria-expanded={isOpen}
        aria-controls="buzzbot-window"
        aria-hidden={isOpen}
        tabIndex={isOpen ? -1 : undefined}
        className={`fixed bottom-5 right-5 z-50 inline-flex items-center gap-2 whitespace-nowrap rounded-full border border-[#B8750D] bg-linear-to-b from-[#FFF0A6] via-[#F4B315] to-[#E59312] px-4 py-2.5 font-manrope text-sm font-bold text-[#1A141A] shadow-[0_4px_16px_rgba(66,55,56,0.22)] transition-all duration-200 hover:brightness-105 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8E5915] focus-visible:ring-offset-2 motion-reduce:transition-none ${
          isOpen ? "pointer-events-none translate-y-2 opacity-0" : ""
        }`}
      >
        <ChevronLeft size={16} strokeWidth={2.5} aria-hidden="true" />
        <BuzzBotIcon className="h-5 w-5 border border-[#FFFCF5]/80" />
        <span>Ask BuzzBot</span>
      </button>

      {/* Unified Page-Fit Slide-Out Side Section */}
      <div
        id="buzzbot-window"
        aria-hidden={!isOpen}
        inert={!isOpen ? "" : undefined}
        className={`h-full overflow-hidden transition-[width] duration-300 ease-in-out motion-reduce:transition-none ${
          isOpen ? "w-[min(22.5rem,calc(100vw-2.5rem))] sm:w-90" : "w-0"
        }`}
      >
        <section
          aria-label="BuzzBot chat"
          className="flex h-full w-[min(22.5rem,calc(100vw-2.5rem))] flex-col border-l border-[#D3AF85]/70 bg-[#FFFCF5] shadow-[-8px_0_24px_rgba(66,55,56,0.12)] sm:w-90 lg:shadow-none"
        >
          {/* Sticky Header */}
          <header className="flex shrink-0 items-center justify-between gap-2 bg-[#E59312] px-4 py-3 text-[#1A141A]">
            <div className="flex min-w-0 items-center gap-2.5">
              <BuzzBotIcon className="h-9 w-9 border border-[#FFFCF5]/70" />
              <p className="min-w-0 truncate font-barlow text-lg font-extrabold leading-none">
                BuzzBot{" "}
                <span className="font-manrope text-xs font-semibold">
                  HIVE AI Assistant
                </span>
              </p>
            </div>

            <div className="flex shrink-0 items-center gap-1">
              <button
                type="button"
                onClick={handleClear}
                aria-label="Clear chat"
                title="Clear chat"
                className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-colors hover:bg-[#1A141A]/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1A141A]"
              >
                <Trash2 size={18} aria-hidden="true" />
              </button>

              <button
                type="button"
                onClick={handleToggle}
                aria-label="Collapse BuzzBot"
                title="Close BuzzBot"
                className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full transition-colors hover:bg-[#1A141A]/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1A141A]"
              >
                <X size={18} aria-hidden="true" />
              </button>
            </div>
          </header>

          {/* Scrollable Messages */}
          <div
            ref={logRef}
            role="log"
            aria-live="polite"
            aria-label="BuzzBot conversation"
            tabIndex={0}
            className="min-h-0 flex-1 space-y-3 overflow-y-auto overscroll-contain bg-[#FFF9E8]/60 p-3 outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#8E5915] [scrollbar-gutter:stable]"
          >
            {messages.map((message) => (
              <Bubble
                key={message.id}
                message={message}
                persona={persona}
                onQuickPrompt={(prompt) => sendPrompt(prompt)}
              />
            ))}

            {isSending && (
              <div role="status" className="flex justify-start">
                <span className="sr-only">BuzzBot is typing</span>
                <div
                  aria-hidden="true"
                  className="flex gap-1 rounded-2xl rounded-bl-md border border-[#D3AF85]/40 bg-white px-4 py-3"
                >
                  {[0, 150, 300].map((delay) => (
                    <span
                      key={delay}
                      style={{ animationDelay: `${delay}ms` }}
                      className="h-2 w-2 rounded-full bg-[#D3AF85] motion-safe:animate-bounce"
                    />
                  ))}
                </div>
              </div>
            )}
          </div>

          {/* Preview notice */}
          <p className="shrink-0 border-t border-[#D3AF85]/40 bg-[#FFF9E8] px-3 py-1.5 text-center font-manrope text-[11px] leading-4 text-[#8E5915]">
            Preview mode: replies are placeholders until BuzzBot is connected.
          </p>

          {/* Pinned Input Bar */}
          <form
            onSubmit={handleSubmit}
            className="flex shrink-0 items-center gap-2 border-t border-[#D3AF85]/40 bg-[#FFFCF5] p-3"
          >
            <label htmlFor="buzzbot-input" className="sr-only">
              Ask BuzzBot about HIVE
            </label>

            <input
              id="buzzbot-input"
              ref={inputRef}
              type="text"
              value={text}
              onChange={(event) => setText(event.target.value)}
              maxLength={MAX_LENGTH}
              autoComplete="off"
              placeholder="Ask me about HIVE..."
              className="h-11 min-w-0 flex-1 rounded-xl border border-[#D3AF85]/50 bg-white px-3.5 font-manrope text-sm text-[#1A141A] outline-none transition-colors placeholder:text-[#B5A69A] focus:border-[#F4B315]"
            />

            <button
              type="submit"
              disabled={!text.trim() || isSending}
              aria-label="Send message"
              className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#E59312] text-[#1A141A] transition-colors hover:bg-[#F4B315] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8E5915] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
            >
              <Send size={18} aria-hidden="true" />
            </button>
          </form>
        </section>
      </div>
    </div>
  );
}
