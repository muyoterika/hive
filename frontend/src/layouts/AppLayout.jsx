import { Suspense } from "react";
import { Outlet, useLocation } from "react-router-dom";
import Navbar from "../components/Navbar";
import BuzzBotWidget from "../components/BuzzBotWidget";
import DevRoleSwitcher from "../components/DevRoleSwitcher";
import PageLoader from "../components/PageLoader";
import RouteErrorBoundary from "../components/RouteErrorBoundary";
import honeycombBg from "../assets/honeycomb-bg.jpg";

// The shared frame for every page after login (Seeker AND Keeper).
export default function AppLayout() {
  const location = useLocation();
  const isFixedHubLayout = location.pathname === "/hives";
  const isRoomDetailsLayout = location.pathname.startsWith("/hives/");
  const isBeestiesLayout = location.pathname === "/beesties";
  const isPostRoomLayout = location.pathname === "/post-room";
  const isMyListingsLayout = location.pathname === "/my-listings";
  const isSettingsLayout = location.pathname === "/settings";
  const isMessagesLayout = location.pathname === "/messages";
  const usesDockedShell =
    isFixedHubLayout ||
    isRoomDetailsLayout ||
    isBeestiesLayout ||
    isPostRoomLayout ||
    isMyListingsLayout ||
    isSettingsLayout ||
    isMessagesLayout;

  return (
    <div className="relative flex min-h-svh flex-col overflow-x-clip bg-[#FFF6DE] font-manrope text-[#1A141A] lg:h-dvh lg:overflow-hidden">
      {/* skip link for keyboard users */}
      <a
        href="#main-content"
        className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-[#FFFCF5] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-[#8E5915]"
      >
        Skip to main content
      </a>

      {/* honeycomb texture (same image as the login pages) */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute inset-0 z-0"
        style={{
          backgroundImage: `url("${honeycombBg}")`,
          backgroundRepeat: "repeat-y",
          backgroundSize: "100% auto",
          backgroundPosition: "top center",
          opacity: 0.08,
        }}
      />

      <Navbar />

      <div className="relative z-10 flex min-h-0 w-full flex-1 flex-col lg:flex-row lg:overflow-hidden">
        <main
          id="main-content"
          className={`min-h-0 w-full flex-1 ${
            usesDockedShell
              ? "mx-0 max-w-none px-0 py-0 lg:flex lg:flex-col lg:overflow-hidden"
              : "lg:overflow-y-auto lg:overscroll-contain"
          }`}
        >
          <div
            className={
              usesDockedShell
                ? "contents"
                : "mx-auto max-w-7xl px-4 py-6 pb-24 sm:px-6 lg:px-8"
            }
          >
            {/* The Navbar stays visible while a page downloads or if it fails.
                key={pathname} clears an old error when you go to another page. */}
            <RouteErrorBoundary key={location.pathname}>
              <Suspense fallback={<PageLoader label="Loading page..." />}>
                <Outlet />
              </Suspense>
            </RouteErrorBoundary>
          </div>
        </main>

        {/* Single unified page-fit BuzzBot drawer across all authenticated pages */}
        <BuzzBotWidget />
      </div>

      {/* TEMPORARY dev tool – delete this line when real login exists */}
      <DevRoleSwitcher />
    </div>
  );
}
