import { useCallback, useEffect, useState } from "react";
import { useLocation } from "react-router-dom";
import { MessagesContext } from "./messages";
import { useSession } from "./session";
import {
  fetchConversations,
  markConversationRead,
  sendMessage as sendMessageApi,
} from "../services/mockApi";
import {
  countTotalUnread,
  markThreadRead,
} from "../utils/conversationHelpers";

// TEMPORARY: keeps read/sent thread deltas in sessionStorage so unread indicators
// stay consistent across route changes and page refreshes until real backend /
// Supabase Realtime subscriptions are wired up.
const STORAGE_KEY = "hive-dev-messages-state";

function readStoredState() {
  try {
    const raw = sessionStorage.getItem(STORAGE_KEY);
    const parsed = raw ? JSON.parse(raw) : {};
    return parsed && typeof parsed === "object" ? parsed : {};
  } catch {
    return {};
  }
}

function getUserState(allState, userId) {
  const entry = allState[userId];
  return {
    readMessageIds: Array.isArray(entry?.readMessageIds)
      ? entry.readMessageIds
      : [],
    createdThreads: Array.isArray(entry?.createdThreads)
      ? entry.createdThreads
      : [],
    sentMessages:
      entry?.sentMessages && typeof entry.sentMessages === "object"
        ? entry.sentMessages
        : {},
  };
}

function writeUserState(userId, updater) {
  try {
    const allState = readStoredState();
    const current = getUserState(allState, userId);
    const next = { ...allState, [userId]: updater(current) };
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(next));
  } catch {
    // Storage unavailable: in-memory state still works for this session.
  }
}

function mergeThreadsWithStoredState(fetchedThreads, userId) {
  const stored = getUserState(readStoredState(), userId);
  const readSet = new Set(stored.readMessageIds.map(String));

  const combined = [...stored.createdThreads];
  for (const thread of fetchedThreads) {
    if (!combined.some((item) => item.id === thread.id)) {
      combined.push(thread);
    }
  }

  return combined.map((thread) => {
    const extraMessages = stored.sentMessages[String(thread.id)] ?? [];
    const seenIds = new Set(thread.messages.map((m) => String(m.id)));
    const mergedMessages = [
      ...thread.messages,
      ...extraMessages.filter((m) => !seenIds.has(String(m.id))),
    ].map((message) => {
      if (message.senderId !== userId && readSet.has(String(message.id))) {
        return {
          ...message,
          isRead: true,
          ...("is_read" in message ? { is_read: true } : {}),
        };
      }
      return message;
    });

    return { ...thread, messages: mergedMessages };
  });
}

export default function MessagesProvider({ children }) {
  const { user } = useSession();
  const location = useLocation();
  const [loaded, setLoaded] = useState({ userId: null, threads: [] });

  // Fetch conversations on user change, route change, window focus, and
  // cross-tab storage updates.
  // BACKEND PLACEHOLDER: replace with Supabase Realtime subscription on
  // `chat_message` (`INSERT` / `UPDATE`) filtered by participant threads.
  useEffect(() => {
    let cancelled = false;

    function refresh() {
      fetchConversations(user.id).then((threads) => {
        if (cancelled) return;
        setLoaded({
          userId: user.id,
          threads: mergeThreadsWithStoredState(threads, user.id),
        });
      });
    }

    refresh();

    window.addEventListener("focus", refresh);
    window.addEventListener("storage", refresh);

    return () => {
      cancelled = true;
      window.removeEventListener("focus", refresh);
      window.removeEventListener("storage", refresh);
    };
  }, [user.id, location.pathname]);

  const isLoading = loaded.userId !== user.id;
  const threads = isLoading ? [] : loaded.threads;
  const unreadCount = isLoading ? 0 : countTotalUnread(threads, user.id);
  const hasUnreadMessages = unreadCount > 0;

  const markAsRead = useCallback(
    (threadId) => {
      setLoaded((previous) => {
        if (previous.userId !== user.id) return previous;

        const target = previous.threads.find((t) => t.id === threadId);
        if (!target) return previous;

        const incomingIds = target.messages
          .filter((m) => m.senderId !== user.id)
          .map((m) => String(m.id));

        if (incomingIds.length > 0) {
          writeUserState(user.id, (current) => ({
            ...current,
            readMessageIds: Array.from(
              new Set([...current.readMessageIds.map(String), ...incomingIds]),
            ),
          }));
        }

        const hasAnyUnread = target.messages.some(
          (m) => m.senderId !== user.id && !m.isRead,
        );
        if (!hasAnyUnread) return previous;

        return {
          ...previous,
          threads: markThreadRead(previous.threads, threadId, user.id),
        };
      });

      // BACKEND PLACEHOLDER: persist read receipt in the database.
      markConversationRead(threadId);
    },
    [user.id],
  );

  const sendThreadMessage = useCallback(
    (threadId, text) => {
      const message = {
        id: `local-${Date.now()}`,
        senderId: user.id,
        text,
        sentAt: new Date().toISOString(),
        isRead: true,
      };

      setLoaded((previous) => {
        if (previous.userId !== user.id) return previous;
        return {
          ...previous,
          threads: previous.threads.map((thread) =>
            thread.id === threadId
              ? { ...thread, messages: [...thread.messages, message] }
              : thread,
          ),
        };
      });

      writeUserState(user.id, (current) => {
        const key = String(threadId);
        const existing = current.sentMessages[key] ?? [];
        return {
          ...current,
          sentMessages: {
            ...current.sentMessages,
            [key]: [...existing, message],
          },
        };
      });

      // BACKEND PLACEHOLDER: connect this to the real messaging API.
      sendMessageApi({ threadId, text });
    },
    [user.id],
  );

  const addLocalThread = useCallback(
    (newThread) => {
      setLoaded((previous) => {
        if (previous.userId !== user.id) return previous;
        if (previous.threads.some((t) => t.id === newThread.id)) {
          return previous;
        }
        return {
          ...previous,
          threads: [newThread, ...previous.threads],
        };
      });

      writeUserState(user.id, (current) => {
        if (current.createdThreads.some((t) => t.id === newThread.id)) {
          return current;
        }
        return {
          ...current,
          createdThreads: [newThread, ...current.createdThreads],
        };
      });
    },
    [user.id],
  );

  const value = {
    threads,
    isLoading,
    unreadCount,
    hasUnreadMessages,
    markAsRead,
    sendThreadMessage,
    addLocalThread,
  };

  return (
    <MessagesContext.Provider value={value}>
      {children}
    </MessagesContext.Provider>
  );
}
