import { useEffect, useMemo, useRef, useState } from "react";
import { useLocation, useNavigate } from "react-router-dom";
import { MessageSquare } from "lucide-react";
import ChatPanel from "../../components/ChatPanel";
import ConversationList from "../../components/ConversationList";
import { findNavItem, canUserAccess } from "../../config/navItems";
import { useSession } from "../../context/session";
import { useMessages } from "../../context/messages";
import { startConversation } from "../../services/mockApi";
import { countUnread, sortThreads } from "../../utils/conversationHelpers";

// "Laptop or bigger" screen (same breakpoint as Tailwind's "lg").
function isLaptopOrBigger() {
  return window.matchMedia("(min-width: 1024px)").matches;
}

// Messaging needs a verified account.
const MESSAGING_NEEDS_VERIFICATION = true;

export default function Messages() {
  const { user } = useSession();
  const {
    threads: rawThreads,
    isLoading,
    markAsRead,
    sendThreadMessage,
    addLocalThread,
  } = useMessages();
  const location = useLocation();
  const navigate = useNavigate();

  const processedBeestieRef = useRef(null);
  const [selection, setSelection] = useState({
    userId: null,
    threadId: undefined,
  });

  const headerRef = useRef(null);
  const moveFocusRef = useRef(false);

  const threads = useMemo(() => sortThreads(rawThreads), [rawThreads]);

  const activeId =
    selection.userId === user.id && selection.threadId !== undefined
      ? selection.threadId
      : !isLoading && threads.length > 0 && isLaptopOrBigger()
        ? threads[0].id
        : null;

  const activeThread = threads.find((thread) => thread.id === activeId) ?? null;
  const activeUnreadCount = activeThread
    ? countUnread(activeThread, user.id)
    : 0;

  // Immediately mark incoming messages as read whenever a thread is open/viewed.
  useEffect(() => {
    if (activeThread && activeUnreadCount > 0) {
      markAsRead(activeThread.id);
    }
  }, [activeThread, activeUnreadCount, markAsRead]);

  // Open the selected Beestie conversation when navigated from Beestie Hub.
  useEffect(() => {
    const beestie = location.state?.beestie;
    if (!beestie || isLoading) return;
    if (processedBeestieRef.current === beestie.userId) return;

    processedBeestieRef.current = beestie.userId;

    const existingThread = threads.find(
      (thread) =>
        !thread.listingId && thread.participantIds.includes(beestie.userId),
    );

    if (existingThread) {
      markAsRead(existingThread.id);
      Promise.resolve().then(() => {
        setSelection({ userId: user.id, threadId: existingThread.id });
      });
    } else {
      const newThread = {
        id: `local-beestie-${beestie.userId}`,
        listingId: null,
        participantIds: [user.id, beestie.userId],
        participants: [
          {
            id: user.id,
            name: user.name ?? user.username ?? "You",
            role: user.role,
            isVerified: user.isVerified,
            avatarKey: user.avatarKey ?? null,
          },
          {
            id: beestie.userId,
            name: beestie.displayName,
            role: beestie.role,
            isVerified: beestie.isVerified,
            avatarKey: beestie.avatarKey,
          },
        ],
        createdAt: new Date().toISOString(),
        messages: [],
      };

      addLocalThread(newThread);
      startConversation({ otherUserId: beestie.userId });
      Promise.resolve().then(() => {
        setSelection({ userId: user.id, threadId: newThread.id });
      });
    }

    navigate(location.pathname, {
      replace: true,
      state: null,
    });
  }, [
    location.state,
    location.pathname,
    navigate,
    isLoading,
    threads,
    user.id,
    user.name,
    user.username,
    user.role,
    user.isVerified,
    user.avatarKey,
    markAsRead,
    addLocalThread,
  ]);

  // Move keyboard focus when a conversation is selected.
  useEffect(() => {
    if (moveFocusRef.current && activeId !== null) {
      headerRef.current?.focus();
    }

    moveFocusRef.current = false;
  }, [activeId]);

  const canMessage = !MESSAGING_NEEDS_VERIFICATION || user.isVerified !== false;
  const canOpenBeestieFinder = canUserAccess(user, findNavItem("beesties"));

  function handleSelect(threadId) {
    moveFocusRef.current = true;
    markAsRead(threadId);
    setSelection({ userId: user.id, threadId });
  }

  function handleSend(text) {
    if (!activeId) return;
    sendThreadMessage(activeId, text);
  }

  return (
    <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col px-4 py-4 pb-20 sm:px-6 lg:h-full lg:min-h-0 lg:overflow-hidden lg:px-8 lg:pt-4 lg:pb-20">
      <h1 className="sr-only">Messages</h1>

      <div className="grid h-[calc(100svh-8rem)] min-h-128 grid-rows-[minmax(0,1fr)] overflow-hidden rounded-2xl border border-[#D3AF85]/40 bg-[#FFFCF5] shadow-[0_8px_24px_rgba(66,55,56,0.08)] lg:h-full lg:min-h-0 lg:flex-1 lg:grid-cols-[20rem_minmax(0,1fr)]">
        <section
          aria-label="Conversation list"
          className={`min-h-0 flex-col border-[#D3AF85]/40 lg:flex lg:border-r ${
            activeThread ? "hidden" : "flex"
          }`}
        >
          <ConversationList
            threads={threads}
            isLoading={isLoading}
            activeId={activeId}
            viewerId={user.id}
            canOpenBeestieFinder={canOpenBeestieFinder}
            onSelect={handleSelect}
          />
        </section>

        <section
          aria-label="Chat"
          className={`min-h-0 min-w-0 flex-col bg-[#FFF9E8]/60 lg:flex ${
            activeThread ? "flex" : "hidden"
          }`}
        >
          {activeThread ? (
            <ChatPanel
              key={activeThread.id}
              thread={activeThread}
              viewer={user}
              canMessage={canMessage}
              onSend={handleSend}
              onBack={() => {
                moveFocusRef.current = false;
                setSelection({ userId: user.id, threadId: null });
              }}
              headerRef={headerRef}
            />
          ) : (
            <div className="flex flex-1 flex-col items-center justify-center gap-3 p-6 text-center">
              <span className="flex h-12 w-12 items-center justify-center rounded-full bg-[#F4B315]/20 text-[#8E5915]">
                <MessageSquare size={24} aria-hidden="true" />
              </span>

              <p className="font-manrope text-sm text-[#5A5248]">
                {isLoading
                  ? "Loading your conversations..."
                  : "Select a conversation to start chatting."}
              </p>
            </div>
          )}
        </section>
      </div>
    </div>
  );
}
