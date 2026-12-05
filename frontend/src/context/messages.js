import { createContext, useContext } from "react";

export const MessagesContext = createContext(null);

export function useMessages() {
  const value = useContext(MessagesContext);

  if (!value) {
    throw new Error("useMessages must be used inside <MessagesProvider>.");
  }

  return value;
}
