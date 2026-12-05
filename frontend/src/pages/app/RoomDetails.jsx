import { Link, useParams } from "react-router-dom";
import { ArrowLeft, MapPin, Search, TriangleAlert } from "lucide-react";
import EmptyState from "../../components/EmptyState";
import ErrorState from "../../components/ErrorState";
import HiveButton from "../../components/HiveButton";
import KeeperActionCard from "../../components/KeeperActionCard";
import ListingDetailsCard from "../../components/ListingDetailsCard";
import ListingGallery from "../../components/ListingGallery";
import ReportListingForm from "../../components/ReportListingForm";
import ReviewsSection from "../../components/ReviewsSection";
import RoomDetailsSkeleton from "../../components/RoomDetailsSkeleton";
import Tag from "../../components/Tag";
import useAsyncData from "../../hooks/useAsyncData";
import { fetchListingById } from "../../services/mockApi";
import { playButtonSound } from "../../utils/buttonSound";

// Color of the status tag (Available / Occupied / Removed / Taken Down).
const STATUS_TONES = {
  Available: "green",
  Occupied: "gray",
  Removed: "red",
  "Taken Down": "red",
};

const backButtonClass =
  "inline-flex shrink-0 items-center gap-2 rounded-full border border-[#B8750D]/55 bg-[#FFFDF7] px-4 py-2 font-manrope text-sm font-bold text-[#2B1B0E] shadow-[0_2px_6px_rgba(58,37,16,0.08)] transition-all duration-200 hover:-translate-y-0.5 hover:border-[#B8750D] hover:bg-[#FFF0A6] hover:shadow-[0_4px_12px_rgba(229,147,18,0.22)] active:translate-y-0";

export default function RoomDetails() {
  // "listingId" comes from the route path "hives/:listingId" in App.jsx.
  const { listingId } = useParams();

  // BACKEND PLACEHOLDER: fetchListingById (services/mockApi.js) will become a
  // real request. It returns null when the listing does not exist.
  const {
    data: listing,
    error,
    isLoading,
    retry,
  } = useAsyncData(fetchListingById, listingId);

  let content;

  // 1. Waiting for the data
  if (isLoading) {
    content = <RoomDetailsSkeleton />;
  } else if (error) {
    // 2. The request failed (slow or no internet, server error)
    content = (
      <div className="px-5 py-6 sm:px-7">
        <ErrorState
          title="We couldn't load this hive"
          message="Please check your internet connection and try again."
          onRetry={retry}
          extra={
            <HiveButton
              as={Link}
              to="/hives"
              onClick={playButtonSound}
              fullWidth={false}
              marginTop={false}
            >
              Back to Hives Hub
            </HiveButton>
          }
        />
      </div>
    );
  } else if (!listing) {
    // 3. Wrong or old address, e.g. /hives/9999
    content = (
      <div className="px-5 py-6 sm:px-7">
        <EmptyState
          icon={Search}
          title="We couldn't find that hive"
          action={
            <HiveButton
              as={Link}
              to="/hives"
              onClick={playButtonSound}
              fullWidth={false}
              marginTop={false}
            >
              Back to Hives Hub
            </HiveButton>
          }
        >
          This listing may have been removed or the link may be incorrect.
        </EmptyState>
      </div>
    );
  } else {
    const { property, keeper } = listing;

    content = (
      <>
        {/* Full-width "Dorm Details" sub-header pinned right below the top navbar */}
        <div className="hive-hex-header-band sticky top-16 z-30 w-full shrink-0 border-b border-[#3A2510]/12 px-4 py-3.5 sm:px-6 lg:static">
          <div className="flex w-full flex-wrap items-center gap-3.5">
            <Link to="/hives" className={backButtonClass} onClick={playButtonSound}>
              <ArrowLeft size={16} strokeWidth={2.4} aria-hidden="true" />
              Back to Hives Hub
            </Link>

            <span aria-hidden="true" className="h-5 w-px bg-[#3A2510]/20" />

            <h1 className="font-barlow text-2xl font-extrabold leading-tight text-[#1A141A] sm:text-3xl">
              Dorm Details
            </h1>
          </div>
        </div>

        {/* Full-width 3-column layout on desktop (Left & Right stay unscrollable; only Center scrolls) */}
        <div className="px-5 pt-3.5 pb-20 sm:px-7 lg:min-h-0 lg:flex-1 lg:overflow-hidden lg:pr-12 lg:pb-4">
          <div className="grid w-full grid-cols-1 items-start gap-5 lg:h-full lg:min-h-0 lg:grid-cols-[0.85fr_1.4fr_0.9fr]">
            {/* Section 1 — Far Left Column (Unscrollable compact Main Listing Card) */}
            <aside className="w-full min-w-0">
              <section
                aria-labelledby="listing-title"
                className="w-full rounded-2xl border border-[#D3AF85]/50 bg-[#FFFCF5] p-3.5 shadow-[0_8px_24px_rgba(66,55,56,0.08)]"
              >
                <ListingGallery
                  key={listing.id}
                  photos={listing.photos}
                  title={listing.title}
                />

                <div className="mt-3.5 flex flex-col gap-2">
                  <div className="flex flex-wrap gap-1.5">
                    <Tag tone={listing.purpose === "Sharer" ? "honey" : "brown"}>
                      {listing.purpose}
                    </Tag>
                    <Tag tone="beige">{property.housingType}</Tag>
                    <Tag tone={STATUS_TONES[listing.status] ?? "gray"}>
                      {listing.status}
                    </Tag>
                    {keeper.isVerified ? (
                      <Tag tone="green">Verified Keeper</Tag>
                    ) : (
                      <Tag tone="red">
                        <TriangleAlert
                          size={12}
                          aria-hidden="true"
                          className="mr-1"
                        />
                        Unverified Keeper
                      </Tag>
                    )}
                  </div>

                  <h1
                    id="listing-title"
                    className="font-barlow text-xl font-extrabold leading-snug text-[#1A141A] xl:text-2xl"
                  >
                    {listing.title}
                  </h1>

                  <p className="flex items-start gap-1.5 font-manrope text-xs leading-5 text-[#5A5248] xl:text-sm">
                    <MapPin
                      size={15}
                      className="mt-0.5 shrink-0"
                      aria-hidden="true"
                    />
                    <span>
                      <span className="font-bold text-[#423738]">
                        {property.name}
                      </span>{" "}
                      — {property.address}
                    </span>
                  </p>
                </div>
              </section>
            </aside>

            {/* Section 2 — Center Column (Scrollable About this Hive & Tenant Reviews) */}
            <div className="flex w-full min-w-0 flex-col gap-5 lg:h-full lg:min-h-0 lg:overflow-y-auto lg:overscroll-contain lg:pr-1.5 lg:pb-4 [scrollbar-gutter:stable]">
              <ListingDetailsCard listing={listing} />
              <ReviewsSection key={listing.id} listing={listing} />
            </div>

            {/* Section 3 — Far Right Column (Unscrollable Price/Inquire & Report) */}
            <aside className="flex w-full min-w-0 flex-col gap-3">
              <KeeperActionCard listing={listing} />
              <ReportListingForm key={listing.id} listing={listing} />
            </aside>
          </div>
        </div>
      </>
    );
  }

  return (
    <div className="flex min-w-0 flex-1 flex-col lg:h-full lg:min-h-0 lg:overflow-hidden">
      {content}
    </div>
  );
}
