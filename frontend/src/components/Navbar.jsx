import { useState, useEffect } from "react";
import { NavLink, Link } from "react-router-dom";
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
import { useSession } from "../context/session";
import { getNavItemsForUser, isItemLocked } from "../config/navItems";
import { getUnverifiedLabel } from "../utils/permissions";

// Gold gradient + soft glow for the page you're on.
const activeClass =
  "border-[#F7D27A]/70 bg-linear-to-b from-[#F6C95F] via-[#E5A92B] to-[#C98B1F] text-[#2A1A0E] shadow-[0_0_14px_rgba(244,179,21,0.45)]";

// Text colours for links you're NOT on (light text on the dark bar).
const idleClass = (locked) =>
  `${locked ? "text-[#B79F7A]" : "text-[#D8C09A]"} hover:bg-white/10 hover:text-[#FFE7A3]`;

const desktopLinkClass =
  (locked) =>
  ({ isActive }) =>
    `rounded-full border border-transparent px-3.5 py-2 font-manrope text-[15px] font-semibold transition-colors xl:px-5 xl:py-2.5 xl:text-base ${
      isActive ? activeClass : idleClass(locked)
    }`;

const mobileLinkClass =
  (locked) =>
  ({ isActive }) =>
    `block rounded-xl border border-transparent px-4 py-3 font-manrope text-base font-semibold transition-colors ${
      isActive ? activeClass : idleClass(locked)
    }`;

// The round Settings (gear) button on the right side of the navbar.
const settingsLinkClass = ({ isActive }) =>
  `flex h-10 w-10 shrink-0 items-center justify-center rounded-full border transition-colors ${
    isActive
      ? activeClass
      : "border-[#5C4630] text-[#D8C09A] hover:bg-white/10 hover:text-[#FFE7A3]"
  }`;

// Menu text, plus a padlock when the item is locked.
function NavItemLabel({ item, locked }) {
  return (
    <>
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
    </>
  );
}

// Green "Verified Keeper/Seeker" or a red warning badge when Unverified
function RoleBadge({ user }) {
  const unverifiedLabel = getUnverifiedLabel(user);

  if (unverifiedLabel) {
    return (
      <span className="inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-1 font-manrope text-xs font-bold text-red-800">
        <TriangleAlert size={12} aria-hidden="true" />
        {unverifiedLabel}
      </span>
    );
  }

  return (
    <span className="inline-flex items-center gap-1 rounded-full bg-[#8ED49A] px-2.5 py-1 font-manrope text-xs font-bold text-[#14451C]">
      <BadgeCheck size={12} aria-hidden="true" />
      Verified {user.role === "keeper" ? "Keeper" : "Seeker"}
    </span>
  );
}

export default function Navbar() {
  const { user } = useSession();
  const [menuOpen, setMenuOpen] = useState(false);

  const items = getNavItemsForUser(user);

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
    <header className="sticky top-0 z-40 shrink-0 border-b border-black/30 bg-[#2A1A0E] shadow-[0_2px_10px_rgba(0,0,0,0.25)]">
      <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:h-20 lg:px-8">
        {/* Logo: mascot on the left, HIVE name on its right */}
        <Link
          to="/hives"
          aria-label="HIVE – go to Hives Hub"
          className="flex shrink-0 items-center gap-1.5 rounded-lg sm:gap-2"
        >
          <img
            src={hiveLogo}
            alt=""
            aria-hidden="true"
            className="h-10 w-auto object-contain sm:h-11 lg:h-14"
          />
          <img
            src={hiveLogoName}
            alt=""
            aria-hidden="true"
            className="h-8 w-auto object-contain sm:h-9 lg:h-11"
          />
        </Link>

        {/* Desktop navigation */}
        <nav
          aria-label="Main navigation"
          className="hidden items-center gap-1 lg:flex"
        >
          {items.map((item) => {
            const locked = isItemLocked(user, item);
            return (
              <NavLink
                key={item.key}
                to={item.to}
                className={desktopLinkClass(locked)}
              >
                <NavItemLabel item={item} locked={locked} />
              </NavLink>
            );
          })}
        </nav>

        {/* Right side: user info (desktop), Settings icon, mobile menu button */}
        <div className="flex shrink-0 items-center gap-2 sm:gap-3">
          <div className="hidden items-center gap-2 lg:flex">
            <span className="hidden font-manrope text-base font-semibold text-[#F5EBD7] xl:inline">
              {user.username}
            </span>
            <RoleBadge user={user} />
          </div>

          <NavLink
            to="/settings"
            aria-label="Settings"
            title="Settings"
            onClick={() => setMenuOpen(false)}
            className={settingsLinkClass}
          >
            <SettingsIcon size={20} aria-hidden="true" />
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
          <p className="mb-2 flex flex-wrap items-center gap-2 px-4 font-manrope text-sm text-[#F5EBD7]">
            <span className="font-semibold">{user.username}</span>
            <RoleBadge user={user} />
          </p>

          <nav aria-label="Mobile navigation" className="flex flex-col gap-1">
            {items.map((item) => {
              const locked = isItemLocked(user, item);
              return (
                <NavLink
                  key={item.key}
                  to={item.to}
                  className={mobileLinkClass(locked)}
                  onClick={() => setMenuOpen(false)}
                >
                  <NavItemLabel item={item} locked={locked} />
                </NavLink>
              );
            })}
          </nav>
        </div>
      )}
    </header>
  );
}
