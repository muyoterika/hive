// Small pure helpers for conversations (no React), easy to test.

export function getOtherPerson(thread, viewerId) {
  return (
    thread.participants.find((person) => person.id !== viewerId) ??
    thread.participants[0]
  );
}

export function isBeestieThread(thread) {
  return !thread.listingId;
}

export function getLastActivityTime(thread) {
  const last = thread.messages[thread.messages.length - 1];
  return new Date(last ? last.sentAt : thread.createdAt).getTime();
}

// Newest activity first.
export function sortThreads(threads) {
  return [...threads].sort(
    (a, b) => getLastActivityTime(b) - getLastActivityTime(a),
  );
}

export function isMessageUnread(message, viewerId) {
  if (message.senderId === viewerId) return false;
  if (typeof message.isRead === "boolean") return !message.isRead;
  if (typeof message.is_read === "boolean") return !message.is_read;
  if ("readAt" in message) return message.readAt == null;
  if ("read_at" in message) return message.read_at == null;
  return false;
}

export function countUnread(thread, viewerId) {
  return thread.messages.filter((message) => isMessageUnread(message, viewerId))
    .length;
}

export function countTotalUnread(threads, viewerId) {
  return threads.reduce(
    (total, thread) => total + countUnread(thread, viewerId),
    0,
  );
}

// Returns a new list where messages from the other person in this thread are
// marked as read.
export function markThreadRead(threads, threadId, viewerId) {
  return threads.map((thread) =>
    thread.id === threadId
      ? {
          ...thread,
          messages: thread.messages.map((message) =>
            message.senderId !== viewerId
              ? {
                  ...message,
                  isRead: true,
                  ...("is_read" in message ? { is_read: true } : {}),
                  ...("readAt" in message && message.readAt == null
                    ? { readAt: new Date().toISOString() }
                    : {}),
                  ...("read_at" in message && message.read_at == null
                    ? { read_at: new Date().toISOString() }
                    : {}),
                }
              : message,
          ),
        }
      : thread,
  );
}

// "(Beestie)", "(Keeper)" or "(Seeker)" shown next to a name in the list.
export function getListLabel(thread, other) {
  if (isBeestieThread(thread)) return "Beestie";
  return other.role === "keeper" ? "Keeper" : "Seeker";
}

// "PUP Seeker" or "Keeper" shown in the chat header.
export function getRoleText(person) {
  return person.role === "keeper" ? "Keeper" : "PUP Seeker";
}

// Last-message preview, or null when nothing was sent yet.
export function getPreview(thread, viewerId) {
  const last = thread.messages[thread.messages.length - 1];
  if (!last) return null;
  return `${last.senderId === viewerId ? "You: " : ""}${last.text}`;
}
