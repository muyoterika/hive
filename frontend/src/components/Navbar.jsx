import { useState, useEffect } from "react";
import { NavLink, Link, useLocation } from "react-router-dom";
import {
  Menu,
  X,
  Lock,
  TriangleAlert,
  BadgeCheck,
  Settings as SettingsIcon,
} from "lucide-react";
import hiveLogo from "../assets/hive-logo.PNG";
import hiveLogoName from "../assets/hive-logo-name.png";
import PersonAvatar from "./PersonAvatar";
import { useSession } from "../context/session";
import { useBeestieProfile } from "../context/beestieProfile";
import { useMessages } from "../context/messages";
import { getNavItemsForUser, isItemLocked } from "../config/navItems";
import { getUnverifiedLabel } from "../utils/permissions";

// Glowing golden-yellow oblong pill for the currently active page inside the #FFF6DE track.
const activeClass =
  "border-[#B8750D]/55 bg-linear-to-b from-[#FFF0A6] via-[#F4B315] to-[#E59312] font-bold text-[#2B1B0E] shadow-[0_2px_12px_rgba(244,179,21,0.45)]";

// Transparent brown-text inactive buttons sitting directly on the #FFF6DE pill track.
const idleClass = (locked) =>
  locked
    ? "border-transparent bg-transparent font-semibold text-[#7B5D3E] hover:bg-[#E59312]/12 hover:text-[#3A2510]"
    : "border-transparent bg-transparent font-semibold text-[#3A2510] hover:bg-[#E59312]/18 hover:text-[#2B1B0E]";

const desktopLinkClass =
  (locked) =>
  ({ isActive }) =>
    `inline-flex min-h-11 items-center justify-center rounded-full border px-5 py-2.5 font-manrope text-base whitespace-nowrap transition-all duration-200 xl:px-6 ${
      isActive ? activeClass : idleClass(locked)
    }`;

const mobileLinkClass =
  (locked) =>
  ({ isActive }) =>
    `block rounded-xl border px-4 py-3 font-manrope text-base transition-all duration-200 ${
      isActive
        ? activeClass
        : locked
          ? "border-[#FFF6DE]/15 bg-white/5 font-semibold text-[#D8C09A] hover:bg-white/10 hover:text-[#FFE7A3]"
          : "border-[#FFF6DE]/20 bg-white/8 font-semibold text-[#FFF6DE] hover:bg-white/16 hover:text-[#FFE7A3]"
    }`;

// The round Settings (gear) button on the right side of the navbar,
// styled to match the warm golden-amber HiveButton ("View Room Details").
const settingsLinkClass = ({ isActive }) =>
  `flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-[#B8750D] bg-linear-to-b from-[#FFF0A6] via-[#F4B315] to-[#E59312] text-[#1A141A] shadow-[0_2px_8px_rgba(0,0,0,0.25)] transition-all duration-200 hover:brightness-105 active:brightness-95 ${
    isActive
      ? "ring-2 ring-[#FFE7A3] ring-offset-2 ring-offset-[#2A1A0E]"
      : ""
  }`;

// Menu text, plus a padlock when locked and a live red dot for unread messages.
function NavItemLabel({ item, locked, showUnreadDot = false }) {
  return (
    <span className="relative inline-flex items-center">
      {item.label}
      {locked && (
        <>
          <Lock
            size={13}
            aria-hidden="true"
            className="ml-1.5 inline-block align-[-1px]"
          />
          <span className="sr-only">
            {" "}
            (locked until your account is verified)
          </span>
        </>
      )}
      {showUnreadDot && (
        <>
          <span
            aria-hidden="true"
            className="absolute -right-2.5 -top-1 h-2.5 w-2.5 animate-pulse rounded-full bg-red-500 ring-2 ring-white"
          />
          <span className="sr-only"> (unread messages)</span>
        </>
      )}
    </span>
  );
}

// Icon-only verified seal or unverified warning indicator with hover tooltip.
function VerifiedStatusIcon({ user }) {
  const unverifiedLabel = getUnverifiedLabel(user);

  if (unverifiedLabel) {
    return (
      <span
        title={unverifiedLabel}
        aria-label={unverifiedLabel}
        className="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-700"
      >
        <TriangleAlert size={12} strokeWidth={2.4} aria-hidden="true" />
      </span>
    );
  }

  const verifiedTitle = `Verified ${user.role === "keeper" ? "Keeper" : "Seeker"}`;

  return (
    <span
      title={verifiedTitle}
      aria-label={verifiedTitle}
      className="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#8ED49A] text-[#14451C]"
    >
      <BadgeCheck size={14} strokeWidth={2.5} aria-hidden="true" />
    </span>
  );
}

export default function Navbar() {
  const { user } = useSession();
  const { profile } = useBeestieProfile();
  const { hasUnreadMessages } = useMessages();
  const location = useLocation();
  const [menuOpen, setMenuOpen] = useState(false);
  const isFullBleedHub =
    location.pathname === "/hives" ||
    location.pathname.startsWith("/hives/") ||
    location.pathname === "/beesties" ||
    location.pathname === "/post-room" ||
    location.pathname.startsWith("/my-listings");

  const items = getNavItemsForUser(user);
  const avatarKey = profile?.avatarKey ?? user.avatarKey ?? null;
  const avatarSrc =
    user.profilePhotoUrl ?? user.avatarUrl ?? user.photoUrl ?? null;
  const displayName = user.username || user.firstName || "User";

  // Let the Escape key close the mobile menu.
  useEffect(() => {
    if (!menuOpen) return;

    function handleKeyDown(event) {
      if (event.key === "Escape") setMenuOpen(false);
    }

    document.addEventListener("keydown", handleKeyDown);
    return () => document.removeEventListener("keydown", handleKeyDown);
  }, [menuOpen]);

  return (
    <header className="sticky top-0 z-40 shrink-0 border-b border-[#1E120A] bg-[#2A1A0E] shadow-[0_2px_10px_rgba(0,0,0,0.25)]">
      <div
        className={`mx-auto flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:h-20 ${
          isFullBleedHub ? "max-w-none lg:px-6" : "max-w-7xl lg:px-8"
        }`}
      >
        {/* Logo: mascot on the left, HIVE name on its right */}
        <Link
          to="/hives"
          aria-label="HIVE – go to Hives Hub"
          className="flex shrink-0 items-center gap-2.5 rounded-lg"
        >
          <img
            src={hiveLogo}
            alt=""
            aria-hidden="true"
            className="h-11 w-auto shrink-0 object-contain sm:h-12"
          />
          <img
            src={hiveLogoName}
            alt="HIVE"
            className="-my-2 -ml-1.5 h-13 w-auto shrink-0 object-contain sm:h-15 lg:h-16"
          />
        </Link>

        {/* Desktop navigation: single #FFF6DE oblong pill track */}
        <nav
          aria-label="Main navigation"
          className="hidden items-center gap-2 rounded-full bg-[#FFF6DE] px-2 py-1.5 shadow-[0_2px_10px_rgba(0,0,0,0.2)] lg:flex"
        >
          {items.map((item) => {
            const locked = isItemLocked(user, item);
            const showUnreadDot =
              item.key === "messages" && !locked && hasUnreadMessages;
            return (
              <NavLink
                key={item.key}
                to={item.to}
                className={desktopLinkClass(locked)}
              >
                <NavItemLabel
                  item={item}
                  locked={locked}
                  showUnreadDot={showUnreadDot}
                />
              </NavLink>
            );
          })}
        </nav>

        {/* Right side: user profile (avatar + username + verified icon), Settings button, mobile menu button */}
        <div className="flex shrink-0 items-center gap-2.5 sm:gap-3">
          <div className="hidden items-center gap-2 lg:flex">
            <PersonAvatar
              src={avatarSrc}
              avatarKey={avatarKey}
              name={displayName}
              size={36}
            />
            <span className="font-manrope text-sm font-semibold text-[#F5EBD7] xl:text-base">
              {displayName}
            </span>
            <VerifiedStatusIcon user={user} />
          </div>

          <NavLink
            to="/settings"
            aria-label="Settings"
            title="Settings"
            onClick={() => setMenuOpen(false)}
            className={settingsLinkClass}
          >
            <SettingsIcon size={20} strokeWidth={2.2} aria-hidden="true" />
          </NavLink>

          <button
            type="button"
            onClick={() => setMenuOpen((open) => !open)}
            aria-expanded={menuOpen}
            aria-controls="mobile-menu"
            aria-label={menuOpen ? "Close menu" : "Open menu"}
            className="flex h-10 w-10 items-center justify-center rounded-full text-[#D8C09A] transition-colors hover:bg-white/10 hover:text-[#FFE7A3] lg:hidden"
          >
            {menuOpen ? <X size={22} /> : <Menu size={22} />}
          </button>
        </div>
      </div>

      {/* Mobile / tablet menu */}
      {menuOpen && (
        <div
          id="mobile-menu"
          className="max-h-[calc(100svh-4rem)] overflow-y-auto border-t border-white/10 bg-[#2A1A0E] px-4 pb-4 pt-3 sm:px-6 lg:hidden"
        >
          <div className="mb-2 flex flex-wrap items-center gap-2.5 px-4 font-manrope text-sm text-[#F5EBD7]">
            <PersonAvatar
              src={avatarSrc}
              avatarKey={avatarKey}
              name={displayName}
              size={36}
            />
            <span className="font-semibold">{displayName}</span>
            <VerifiedStatusIcon user={user} />
          </div>

          <nav aria-label="Mobile navigation" className="flex flex-col gap-1">
            {items.map((item) => {
              const locked = isItemLocked(user, item);
              const showUnreadDot =
                item.key === "messages" && !locked && hasUnreadMessages;
              return (
                <NavLink
                  key={item.key}
                  to={item.to}
                  className={mobileLinkClass(locked)}
                  onClick={() => setMenuOpen(false)}
                >
                  <NavItemLabel
                    item={item}
                    locked={locked}
                    showUnreadDot={showUnreadDot}
                  />
                </NavLink>
              );
            })}
          </nav>
        </div>
      )}
    </header>
  );
}
