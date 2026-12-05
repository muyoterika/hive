import { useState } from "react";
import { SessionContext } from "./session";
import {
  MOCK_USERS,
  MOCK_USER_OPTIONS,
  DEFAULT_MOCK_USER_KEY,
} from "../data/mockUsers";
import { logoutRequest } from "../services/mockApi";

// TEMPORARY: remembers which mock user the dev switcher picked, so a page
// refresh does not reset it. Removed when real login exists.
const STORAGE_KEY = "hive-dev-mock-user";

function isEnabledMockKey(key) {
  return (
    Object.hasOwn(MOCK_USERS, key) &&
    MOCK_USER_OPTIONS.some((option) => option.key === key)
  );
}

function readStoredKey() {
  try {
    const stored = sessionStorage.getItem(STORAGE_KEY);
    return stored && isEnabledMockKey(stored) ? stored : DEFAULT_MOCK_USER_KEY;
  } catch {
    return DEFAULT_MOCK_USER_KEY;
  }
}

export default function SessionProvider({ children }) {
  const [mockUserKey, setKey] = useState(readStoredKey);

  function setMockUserKey(key) {
    if (!isEnabledMockKey(key)) return;

    setKey(key);

    try {
      sessionStorage.setItem(STORAGE_KEY, key);
    } catch {
      // Storage unavailable: the switch still works until refresh.
    }
  }

  async function logout() {
    // BACKEND PLACEHOLDER: replace logoutRequest (services/mockApi.js) with
    // the real logout request. If it throws, the Log Out buttons show an error.
    await logoutRequest();
  }

  const value = {
    user: MOCK_USERS[mockUserKey], // BACKEND PLACEHOLDER: real user goes here
    mockUserKey,
    setMockUserKey,
    logout,
  };

  return (
    <SessionContext.Provider value={value}>{children}</SessionContext.Provider>
  );
}
