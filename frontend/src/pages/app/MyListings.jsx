import { useState } from "react";
import { Link } from "react-router-dom";
import { Building2 } from "lucide-react";
import EmptyState from "../../components/EmptyState";
import ErrorState from "../../components/ErrorState";
import HiveButton from "../../components/HiveButton";
import MyListingCard from "../../components/MyListingCard";
import MyListingCardSkeleton from "../../components/MyListingCardSkeleton";
import PageHeader from "../../components/PageHeader";
import { useSession } from "../../context/session";
import useAsyncData from "../../hooks/useAsyncData";
import { fetchMyListings, updateListingStatus } from "../../services/mockApi";
import { playButtonSound } from "../../utils/buttonSound";

export default function MyListings() {
  const { user } = useSession();

  // BACKEND PLACEHOLDER: fetchMyListings (services/mockApi.js) will become a
  // real request for the logged-in Keeper's listings.
  const {
    data: myListings,
    error,
    isLoading,
    retry,
  } = useAsyncData(fetchMyListings, user.id);

  // Status changes made on this screen. Only lives until the page reloads,
  // because nothing is saved (see services/mockApi.js).
  const [statusById, setStatusById] = useState({});

  async function handleUpdateStatus(listingId, status) {
    await updateListingStatus({ listingId, status });
    setStatusById((previous) => ({ ...previous, [listingId]: status }));
  }

  return (
    <div className="flex flex-col lg:h-full lg:min-h-0 lg:flex-1 lg:flex-row lg:overflow-hidden">
      <div className="flex min-w-0 flex-1 flex-col lg:h-full lg:min-h-0 lg:overflow-hidden">
        {/* Full-width white hexagonal header band */}
        <PageHeader
          variant="band"
          title={
            myListings
              ? `My Property Listings (${myListings.length})`
              : "My Property Listings"
          }
          subtitle="Review and manage the rooms you posted."
          actions={
            <HiveButton
              as={Link}
              to="/post-room"
              onClick={playButtonSound}
              fullWidth={false}
              marginTop={false}
              className="rounded-full! px-6 shadow-[0_2px_10px_rgba(229,147,18,0.28)]"
            >
              + Post a New Room
            </HiveButton>
          }
        />

        {/* Scrollable listings body */}
        <div className="min-h-0 flex-1 px-4 py-5 pb-24 sm:px-6 lg:overflow-y-auto lg:overscroll-contain lg:px-6 lg:py-6 lg:pb-24 [scrollbar-gutter:stable]">
          {isLoading ? (
            <div role="status" aria-busy="true">
              <span className="sr-only">Loading your listings...</span>
              <ul aria-hidden="true" className="flex flex-col gap-4">
                {[1, 2, 3].map((item) => (
                  <li key={item}>
                    <MyListingCardSkeleton />
                  </li>
                ))}
              </ul>
            </div>
          ) : error ? (
            <ErrorState
              title="We couldn't load your listings"
              message="Please check your internet connection and try again."
              onRetry={retry}
            />
          ) : myListings.length === 0 ? (
            <EmptyState
              icon={Building2}
              title="No listings yet"
              action={
                <HiveButton
                  as={Link}
                  to="/post-room"
                  onClick={playButtonSound}
                  fullWidth={false}
                  marginTop={false}
                  className="rounded-full! px-6"
                >
                  Create Your First Listing
                </HiveButton>
              }
            >
              You haven&apos;t posted any rooms or bedspaces yet.
            </EmptyState>
          ) : (
            <section aria-label="Your listings">
              <ul className="flex flex-col gap-4">
                {myListings.map((listing) => (
                  <li key={listing.id}>
                    <MyListingCard
                      listing={listing}
                      status={statusById[listing.id] ?? listing.status}
                      onUpdateStatus={handleUpdateStatus}
                    />
                  </li>
                ))}
              </ul>
            </section>
          )}
        </div>
      </div>
    </div>
  );
}
