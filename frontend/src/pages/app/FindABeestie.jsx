import { useState } from "react";
import { CheckCircle2, Pencil, SlidersHorizontal, Users } from "lucide-react";
import BeestieCard from "../../components/BeestieCard";
import BeestieFilters from "../../components/BeestieFilters";
import BeestiePageSkeleton from "../../components/BeestiePageSkeleton";
import BeestieProfileForm from "../../components/BeestieProfileForm";
import EmptyState from "../../components/EmptyState";
import ErrorState from "../../components/ErrorState";
import MyBeestieCard from "../../components/MyBeestieCard";
import PageHeader from "../../components/PageHeader";
import { useBeestieProfile } from "../../context/beestieProfile";
import { useSession } from "../../context/session";
import useAsyncData from "../../hooks/useAsyncData";
import { fetchBeesties, saveBeestieProfile } from "../../services/mockApi";
import {
  DEFAULT_BEESTIE_FILTERS,
  countActiveBeestieFilters,
  filterBeesties,
} from "../../utils/beestieFilters";
import { validateBudget } from "../../utils/listingFilters";
import { playButtonSound } from "../../utils/buttonSound";

// "Laptop or bigger" screen (same breakpoint as Tailwind's "lg").
const LAPTOP_QUERY = "(min-width: 1024px)";

function isLaptopOrBigger() {
  return window.matchMedia(LAPTOP_QUERY).matches;
}

// The Active Roommate Hub: your profile, the filters, and the Beestie cards.
function BeestieHub({ beesties, profile, notice, onEdit }) {
  const { user } = useSession();

  // "draft" = what is being typed; "applied" = what is actually used.
  const [draft, setDraft] = useState(DEFAULT_BEESTIE_FILTERS);
  const [applied, setApplied] = useState(DEFAULT_BEESTIE_FILTERS);
  const [filterError, setFilterError] = useState("");
  const [filtersOpen, setFiltersOpen] = useState(isLaptopOrBigger);

  // Never show yourself in the list.
  const others = beesties.filter((beestie) => beestie.userId !== user.id);
  const results = filterBeesties(others, applied, profile, user.sex);
  const activeCount = countActiveBeestieFilters(applied);

  function updateDraft(field, value) {
    setDraft((previous) => ({ ...previous, [field]: value }));
    if (field === "budgetMin" || field === "budgetMax") setFilterError("");
  }

  function handleApply() {
    const message = validateBudget(draft);
    setFilterError(message);
    if (message) return;

    setApplied(draft);
    if (!isLaptopOrBigger()) setFiltersOpen(false);
  }

  function handleReset() {
    setDraft(DEFAULT_BEESTIE_FILTERS);
    setApplied(DEFAULT_BEESTIE_FILTERS);
    setFilterError("");
  }

  return (
    <div className="flex flex-col lg:h-full lg:min-h-0 lg:flex-1 lg:flex-row lg:overflow-hidden">
      {/* Mobile / tablet header & filter toggle */}
      <div className="shrink-0 lg:hidden">
        <PageHeader
          variant="band"
          title="Find a Beestie!"
          subtitle="Discover roommates who match your preferences."
          actions={
            <button
              type="button"
              onClick={() => {
                playButtonSound();
                onEdit();
              }}
              className="inline-flex items-center gap-2 rounded-full border border-[#D3AF85]/85 bg-[#FFFCF5] px-5 py-2.5 font-manrope text-sm font-bold text-[#423738] shadow-xs transition-colors hover:border-[#E59312] hover:bg-[#FFF3D0] hover:text-[#8E5915]"
            >
              <Pencil size={15} aria-hidden="true" />
              Edit My Beestie Profile
            </button>
          }
        />

        <div className="px-4 pt-4 sm:px-6">
          <div className="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2">
            <button
              type="button"
              onClick={() => setFiltersOpen((open) => !open)}
              aria-expanded={filtersOpen}
              aria-controls="beestie-filters-mobile"
              className={`inline-flex items-center gap-2 rounded-xl border px-4 py-2.5 font-manrope text-sm font-bold transition-colors hover:bg-[#FFF3D0] ${
                filtersOpen
                  ? "border-[#E59312] bg-[#FFF3D0] text-[#8E5915]"
                  : "border-[#D3AF85]/60 bg-[#FFFCF5] text-[#423738]"
              }`}
            >
              <SlidersHorizontal size={18} aria-hidden="true" />
              Filters{activeCount > 0 ? ` (${activeCount})` : ""}
            </button>

            <p
              role="status"
              className="font-manrope text-sm font-semibold text-[#423738]"
            >
              Showing {results.length} active{" "}
              {results.length === 1 ? "roommate" : "roommates"}
            </p>
          </div>

          {filtersOpen && (
            <div id="beestie-filters-mobile" className="mb-5">
              <BeestieFilters
                values={draft}
                onChange={updateDraft}
                onApply={handleApply}
                onReset={handleReset}
                error={filterError}
              />
            </div>
          )}
        </div>
      </div>

      {/* Section 1 — Left Docked Filter Sidebar (Desktop, flush edge-to-edge matching Hives Hub) */}
      <aside
        id="beestie-filters"
        aria-label="Beestie filters"
        className="hidden lg:flex lg:h-full lg:w-72 lg:min-h-0 lg:shrink-0 lg:flex-col lg:overflow-hidden lg:border-r lg:border-[#D3AF85]/70 lg:bg-[#FFFCF5] xl:w-76"
      >
        <div className="sticky top-0 z-10 shrink-0 border-b border-[#D3AF85]">
          <div className="bg-[#382314] px-5 py-4">
            <h1 className="font-barlow text-2xl font-extrabold leading-tight text-[#FFF9E8]">
              Find a Beestie!
            </h1>
            <p className="mt-0.5 font-manrope text-xs text-[#EAD7B7]">
              Discover roommates who match your preferences.
            </p>
          </div>

          <div className="flex items-center justify-center gap-2 border-t border-[#B8750D] bg-[#FFF3D0] px-5 py-2.5 text-center">
            <h2 className="font-barlow text-lg font-bold text-[#70420F]">
              Filter Beesties
            </h2>
            {activeCount > 0 && (
              <span className="rounded-full bg-[#E59312] px-2.5 py-0.5 font-manrope text-[11px] font-bold text-[#1A141A]">
                {activeCount} active
              </span>
            )}
          </div>
        </div>

        <div className="flex min-h-0 flex-1 flex-col overflow-hidden">
          <BeestieFilters
            values={draft}
            onChange={updateDraft}
            onApply={handleApply}
            onReset={handleReset}
            error={filterError}
            embedded
          />
        </div>
      </aside>

      {/* Section 2 — Center/Right Full-Area Roommate Grid */}
      <section
        aria-label="Active roommates"
        className="flex min-w-0 flex-1 flex-col lg:h-full lg:min-h-0 lg:overflow-hidden"
      >
        {/* Pinned Full-Width #FFF0CF Header Band with Centered Hex Profile Plate */}
        <div className="shrink-0 px-4 pt-3 sm:px-6 lg:px-0 lg:pt-0">
          <div className="mb-3 rounded-2xl border border-[#3A2510]/12 bg-[#FFF0CF] px-4 py-3.5 lg:mb-0 lg:rounded-none lg:border-x-0 lg:border-t-0 lg:border-b lg:px-7 lg:py-4 lg:pr-10">
            <div className="flex flex-col items-start gap-4 lg:grid lg:grid-cols-[1fr_auto_1fr] lg:items-center lg:gap-4">
              <div aria-hidden="true" className="hidden lg:block" />

              <div className="flex w-full justify-start lg:justify-center">
                <MyBeestieCard profile={profile} user={user} />
              </div>

              <button
                type="button"
                onClick={() => {
                  playButtonSound();
                  onEdit();
                }}
                className="hidden shrink-0 items-center gap-2 rounded-full border border-[#D3AF85]/85 bg-[#FFFCF5] px-5 py-2.5 font-manrope text-sm font-bold text-[#423738] shadow-xs transition-colors hover:border-[#E59312] hover:bg-[#FFF3D0] hover:text-[#8E5915] lg:inline-flex lg:justify-self-end"
              >
                <Pencil size={15} aria-hidden="true" />
                Edit My Beestie Profile
              </button>
            </div>
          </div>

          {(notice || results) && (
            <div className="lg:px-6 lg:pt-3 lg:pr-10 lg:pb-1">
              {notice && (
                <p
                  role="status"
                  className="mb-2.5 flex items-start gap-2 rounded-xl border border-[#4BB543]/40 bg-[#4BB543]/10 p-3 font-manrope text-xs leading-5 text-[#1F6B1A]"
                >
                  <CheckCircle2
                    size={16}
                    aria-hidden="true"
                    className="mt-0.5 shrink-0"
                  />
                  <span>
                    {notice} <span className="font-bold">Placeholder:</span>{" "}
                    your profile is stored in this browser only until the
                    backend is connected.
                  </span>
                </p>
              )}

              <p
                role="status"
                className="hidden font-manrope text-sm font-semibold text-[#423738] lg:block"
              >
                Showing {results.length} active{" "}
                {results.length === 1 ? "roommate" : "roommates"}
              </p>
            </div>
          )}
        </div>

        {/* Independently Scrollable Roommate Cards Grid */}
        <div className="min-h-0 flex-1 px-4 pt-3 pb-20 sm:px-6 lg:overflow-y-auto lg:overscroll-contain lg:px-6 lg:pt-3.5 lg:pr-10 lg:pb-20 [scrollbar-gutter:stable]">
          {results.length > 0 ? (
            <ul className="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
              {results.map((beestie) => (
                <li key={beestie.id} className="flex min-w-0">
                  <BeestieCard beestie={beestie} />
                </li>
              ))}
            </ul>
          ) : (
            <EmptyState
              icon={Users}
              title="No Beesties match your filters"
              action={
                <button
                  type="button"
                  onClick={() => {
                    playButtonSound();
                    handleReset();
                  }}
                  className="rounded-xl border border-[#D3AF85] px-5 py-2.5 font-manrope text-sm font-bold text-[#423738] transition-colors hover:bg-[#FFF3D0] hover:text-[#8E5915]"
                >
                  Reset filters
                </button>
              }
            >
              Try a wider budget, a different keyword, or turn off a filter.
            </EmptyState>
          )}
        </div>
      </section>
    </div>
  );
}

export default function FindABeestie() {
  const { user } = useSession();
  const { profile, saveProfile } = useBeestieProfile();
  const [editing, setEditing] = useState(false);
  const [notice, setNotice] = useState("");

  // BACKEND PLACEHOLDER: fetchBeesties (services/mockApi.js) will become a
  // real request. NOTE FOR THE BACKEND TEAM: the person's own profile still
  // comes from context/BeestieProfileProvider.jsx (browser storage for now).
  const {
    data: beesties,
    error,
    isLoading,
    retry,
  } = useAsyncData(fetchBeesties);

  // If this throws, the form shows its own error message and stays open.
  async function handleSave(data) {
    const isFirstSetup = !profile;

    // BACKEND PLACEHOLDER: saveBeestieProfile does not save anything yet.
    await saveBeestieProfile(data);

    saveProfile(data);
    setEditing(false);
    setNotice(
      isFirstSetup
        ? "Your Beestie profile is set up. Welcome to the Beestie Hub!"
        : "Your changes were saved.",
    );
  }

  let content;
  const isSetupView = !isLoading && !error && (!profile || editing);
  const isHubView = !isLoading && !error && !isSetupView;

  // 1. Waiting for the data
  if (isLoading) {
    content = <BeestiePageSkeleton />;
  } else if (error) {
    // 2. The request failed (slow or no internet, server error)
    content = (
      <>
        <PageHeader
          variant="band"
          title="Find a Beestie!"
          subtitle="Discover roommates who match your preferences."
        />
        <div className="px-4 py-5 sm:px-6">
          <ErrorState
            title="We couldn't load the Beesties Finder"
            message="Please check your internet connection and try again."
            onRetry={retry}
          />
        </div>
      </>
    );
  } else if (isSetupView) {
    // 3. No profile yet (or editing): show the wide no-scroll 2-column setup form.
    content = (
      <>
        <PageHeader
          variant="band"
          title="Find a Beestie!"
          subtitle="Discover roommates who match your preferences."
        />
        <div className="bg-honeycomb flex min-h-0 flex-1 items-start px-4 py-4 pb-20 sm:px-6 lg:items-center lg:py-5">
          <BeestieProfileForm
            key={`${user.id}-${editing ? "edit" : "new"}`}
            initialProfile={profile}
            onSave={handleSave}
            onCancel={profile ? () => setEditing(false) : undefined}
          />
        </div>
      </>
    );
  } else {
    content = (
      <BeestieHub
        key={user.id}
        beesties={beesties}
        profile={profile}
        notice={notice}
        onEdit={() => {
          setNotice("");
          setEditing(true);
        }}
      />
    );
  }

  return (
    <div
      className={
        isSetupView
          ? "flex min-w-0 flex-1 flex-col lg:h-full lg:min-h-0 lg:overflow-hidden"
          : isHubView
            ? "flex min-w-0 flex-1 flex-col lg:h-full lg:min-h-0 lg:overflow-hidden"
            : "min-w-0 flex-1 lg:h-full lg:min-h-0 lg:overflow-y-auto"
      }
    >
      {content}
    </div>
  );
}
