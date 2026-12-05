import { useLocation } from "react-router-dom";
import { useSession } from "../context/session";
import { MOCK_USER_OPTIONS } from "../data/mockUsers";

// TEMPORARY – for testing only. Lets you pretend to be a Seeker, a Lessor
// Keeper, or a Sharer Keeper. Delete this file and its one line in
// layouts/AppLayout.jsx when real login is connected.
export default function DevRoleSwitcher() {
  const { mockUserKey, setMockUserKey } = useSession();
  const location = useLocation();
  const hasSidebar =
    location.pathname === "/hives" || location.pathname === "/beesties";

  return (
    <div
      className={`fixed bottom-4 left-4 z-50 max-w-[calc(100vw-2rem)] rounded-xl border-2 border-dashed border-red-400 bg-white/95 p-2 shadow-lg ${
        hasSidebar ? "lg:left-76 xl:left-80" : ""
      }`}
    >
      <label
        htmlFor="dev-role-switcher"
        className="block font-manrope text-[11px] font-bold text-red-600"
      >
        Temporary dev tool: test as
      </label>

      <select
        id="dev-role-switcher"
        value={mockUserKey}
        onChange={(event) => setMockUserKey(event.target.value)}
        className="mt-1 w-full rounded-lg border border-[#D3AF85]/60 bg-[#FFFCF5] px-2 py-1 font-manrope text-xs text-[#1A141A]"
      >
        {MOCK_USER_OPTIONS.map((option) => (
          <option key={option.key} value={option.key}>
            {option.label}
          </option>
        ))}
      </select>
    </div>
  );
}
