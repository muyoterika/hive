import { useState } from "react";
import { Search, SlidersHorizontal } from "lucide-react";
import PageHeader from "../../components/PageHeader";
import HiveFilters from "../../components/HiveFilters";
import HiveCard from "../../components/HiveCard";
import HiveCardSkeleton from "../../components/HiveCardSkeleton";
import EmptyState from "../../components/EmptyState";
import ErrorState from "../../components/ErrorState";
import useAsyncData from "../../hooks/useAsyncData";
import { fetchListings } from "../../services/mockApi";
import {
  DEFAULT_FILTERS,
  filterListings,
  validateBudget,
  countActiveFilters,
} from "../../utils/listingFilters";
import { playButtonSound } from "../../utils/buttonSound";

// "Laptop or bigger" screen (same breakpoint as Tailwind's "lg").
const LAPTOP_QUERY = "(min-width: 1024px)";

function isLaptopOrBigger() {
  return window.matchMedia(LAPTOP_QUERY).matches;
}

export default function HivesHub() {
  // BACKEND PLACEHOLDER: fetchListings (services/mockApi.js) will become a
  // real request. Loading and error screens below work with it automatically.
  const {
    data: listings,
    error,
    isLoading,
    retry,
  } = useAsyncData(fetchListings);

  // "draft" = what the person is typing; "applied" = what is actually used
  // after pressing Apply.
  const [draft, setDraft] = useState(DEFAULT_FILTERS);
  const [applied, setApplied] = useState(DEFAULT_FILTERS);
  const [filterError, setFilterError] = useState("");

  // The filter panel starts OPEN on laptops/desktops and CLOSED on phones and
  // tablets. To start closed everywhere, change this to: useState(false)
  const [filtersOpen, setFiltersOpen] = useState(isLaptopOrBigger);

  const results = listings ? filterListings(listings, applied) : [];
  const activeCount = countActiveFilters(applied);
  const hasData = !isLoading && !error;

  function updateDraft(field, value) {
    setDraft((previous) => ({ ...previous, [field]: value }));
    if (field === "budgetMin" || field === "budgetMax") setFilterError("");
  }

  function toggleDraft(field, value) {
    setDraft((previous) => ({
      ...previous,
      [field]: previous[field].includes(value)
        ? previous[field].filter((item) => item !== value)
        : [...previous[field], value],
    }));
  }

  function handleApply() {
    const message = validateBudget(draft);
    setFilterError(message);
    if (message) return;

    setApplied(draft);

    // On phones/tablets the panel sits above the results, so fold it away.
    if (!isLaptopOrBigger()) setFiltersOpen(false);
  }

  function handleReset() {
    setDraft(DEFAULT_FILTERS);
    setApplied(DEFAULT_FILTERS);
    setFilterError("");
  }

  return (
    <div className="flex flex-col lg:min-h-0 lg:flex-1 lg:flex-row lg:overflow-hidden">
      {/* Mobile / tablet header & filter toggle */}
      <div className="shrink-0 lg:hidden">
        <PageHeader
          variant="band"
          title="Hives Hub"
          subtitle="Find dormitories near PUP Main."
        />

        <div className="px-4 pt-4 sm:px-6">
          <div className="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2">
            <button
              type="button"
              onClick={() => setFiltersOpen((open) => !open)}
              aria-expanded={filtersOpen}
              aria-controls="hive-filters-mobile"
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
              {isLoading && "Loading available listings..."}
              {hasData &&
                `Showing ${results.length} available ${
                  results.length === 1 ? "listing" : "listings"
                }`}
            </p>
          </div>

          {filtersOpen && (
            <div id="hive-filters-mobile" className="mb-5">
              <HiveFilters
                values={draft}
                onChange={updateDraft}
                onToggle={toggleDraft}
                onApply={handleApply}
                onReset={handleReset}
                error={filterError}
              />
            </div>
          )}
        </div>
      </div>

      {/* Left Docked Filter Sidebar (Desktop) */}
      <aside
        id="hive-filters"
        aria-label="Listing filters"
        className="hidden lg:flex lg:h-full lg:w-72 lg:min-h-0 lg:shrink-0 lg:flex-col lg:overflow-hidden lg:border-r lg:border-[#D3AF85]/70 lg:bg-[#FFFCF5] xl:w-76"
      >
        <div className="sticky top-0 z-10 shrink-0 border-b border-[#D3AF85]">
          <div className="bg-[#382314] px-5 py-4">
            <h1 className="font-barlow text-2xl font-extrabold leading-tight text-[#FFF9E8]">
              Hives Hub
            </h1>
            <p className="mt-0.5 font-manrope text-xs text-[#EAD7B7]">
              Find dormitories near PUP Main.
            </p>
          </div>

          <div className="flex items-center justify-center gap-2 border-t border-[#B8750D] bg-[#FFF3D0] px-5 py-2.5 text-center">
            <h2 className="font-barlow text-lg font-bold text-[#70420F]">
              Filter Hives
            </h2>
            {activeCount > 0 && (
              <span className="rounded-full bg-[#E59312] px-2.5 py-0.5 font-manrope text-[11px] font-bold text-[#1A141A]">
                {activeCount} active
              </span>
            )}
          </div>
        </div>

        <div className="flex min-h-0 flex-1 flex-col overflow-hidden">
          <HiveFilters
            values={draft}
            onChange={updateDraft}
            onToggle={toggleDraft}
            onApply={handleApply}
            onReset={handleReset}
            error={filterError}
            embedded
          />
        </div>
      </aside>

      {/* Center/Right Full-Area Dorm Grid */}
      <section
        aria-label="Available listings"
        aria-busy={isLoading}
        className="min-w-0 flex-1 px-4 pb-20 sm:px-6 lg:h-full lg:min-h-0 lg:overflow-y-auto lg:overscroll-contain lg:px-6 lg:py-5 lg:pb-24 [scrollbar-gutter:stable]"
      >
        <p
          role="status"
          className="mb-4 hidden font-manrope text-sm font-semibold text-[#423738] lg:block"
        >
          {isLoading && "Loading available listings..."}
          {hasData &&
            `Showing ${results.length} available ${
              results.length === 1 ? "listing" : "listings"
            }`}
        </p>

        {isLoading ? (
          <ul
            aria-hidden="true"
            className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
          >
            {[1, 2, 3, 4, 5, 6].map((item) => (
              <li key={item} className="flex min-w-0">
                <HiveCardSkeleton />
              </li>
            ))}
          </ul>
        ) : error ? (
          <ErrorState
            title="We couldn't load the property listings"
            message="Please check your internet connection and try again."
            onRetry={retry}
          />
        ) : results.length > 0 ? (
          <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {results.map((listing) => (
              <li key={listing.id} className="flex min-w-0">
                <HiveCard listing={listing} />
              </li>
            ))}
          </ul>
        ) : (
          <EmptyState
            icon={Search}
            title="No hives match your filters"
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
            Try a wider budget, a different location, or fewer inclusions.
          </EmptyState>
        )}
      </section>
    </div>
  );
}
