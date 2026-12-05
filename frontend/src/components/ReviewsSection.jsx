import { useState } from "react";
import { Star } from "lucide-react";
import ReviewForm from "./ReviewForm";
import Tag from "./Tag";
import VerificationLock from "./VerificationLock";
import { useSession } from "../context/session";
import { getReviewsForListing, getRatingSummary } from "../data/mockReviews";
import { can } from "../utils/permissions";

// standardizes date formatting from "2026-11-20" to "Nov 20, 2026"
function formatReviewDate(value) {
  const [year, month, day] = value.split("-").map(Number);
  return new Intl.DateTimeFormat("en-PH", {
    year: "numeric",
    month: "short",
    day: "numeric",
  }).format(new Date(year, month - 1, day));
}

// Five stars, filled up to the rating.
function Stars({ rating }) {
  return (
    <span
      role="img"
      aria-label={`${rating} out of 5 stars`}
      className="inline-flex gap-0.5"
    >
      {[1, 2, 3, 4, 5].map((n) => (
        <Star
          key={n}
          size={15}
          aria-hidden="true"
          className={
            n <= rating ? "fill-[#F4B315] text-[#F4B315]" : "text-[#D3AF85]"
          }
        />
      ))}
    </span>
  );
}

function ReviewItem({ review }) {
  // Only "Verified" reviews are called verified. "Pending" and "Unverified"
  // both show the "Unverified" label.
  const isVerified = review.verificationStatus === "Verified";

  return (
    <li className="rounded-xl border border-[#D3AF85]/40 bg-white p-3.5">
      <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
        <span className="font-barlow text-base font-bold text-[#1A141A]">
          {review.reviewerName}
        </span>
        <Tag tone={isVerified ? "green" : "gray"}>
          {isVerified ? "Verified" : "Unverified"}
        </Tag>
        {review.tenantStatus !== "None" && (
          <span className="font-manrope text-xs text-[#5A5248]">
            {review.tenantStatus} tenant
          </span>
        )}
      </div>

      <div className="mt-1 flex flex-wrap items-center gap-2">
        <Stars rating={review.rating} />
        <time
          dateTime={review.createdAt}
          className="font-manrope text-xs text-[#8A7C76]"
        >
          {formatReviewDate(review.createdAt)}
        </time>
      </div>

      <p className="mt-2 wrap-break-word font-manrope text-sm leading-6 text-[#423738]">
        {review.comment}
      </p>
    </li>
  );
}

// The whole "Tenant Reviews" card.  listing = one item from mockListings.js
export default function ReviewsSection({ listing }) {
  const { user } = useSession();

  // Reviews the person adds on this page (lost on refresh).
  // BACKEND PLACEHOLDER: replace with the API response after submitting.
  const [localReviews, setLocalReviews] = useState([]);

  const isOwner = user.id === listing.keeper.id;

  const reviews = [...localReviews, ...getReviewsForListing(listing.id)].sort(
    (a, b) => b.createdAt.localeCompare(a.createdAt),
  );

  // Rating only counts verified reviews (same rule as Hives Hub).
  const rating = getRatingSummary(listing.id);

  function handleSubmitted(data) {
    const lastInitial = user.lastName.charAt(0).toUpperCase();

    setLocalReviews((previous) => [
      {
        id: `local-${Date.now()}`,
        listingId: listing.id,
        reviewerName: `${user.firstName} ${lastInitial}.`,
        verificationStatus: "Pending",
        createdAt: new Date().toLocaleDateString("en-CA"), // YYYY-MM-DD
        ...data,
      },
      ...previous,
    ]);
  }

  return (
    <section
      aria-labelledby="reviews-title"
      className="rounded-2xl border border-[#D3AF85]/40 bg-[#FFFCF5] p-4 shadow-[0_8px_24px_rgba(66,55,56,0.08)] sm:p-5"
    >
      <div className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
        <h2
          id="reviews-title"
          className="font-barlow text-xl font-bold text-[#1A141A]"
        >
          Tenant Reviews
        </h2>

        <p className="font-manrope text-sm text-[#5A5248]">
          {reviews.length === 0 ? (
            "(No reviews yet)"
          ) : rating.count > 0 ? (
            <>
              <Star
                size={14}
                aria-hidden="true"
                className="mr-1 inline-block fill-[#F4B315] align-[-2px] text-[#F4B315]"
              />
              <span className="font-bold text-[#1A141A]">
                {rating.average.toFixed(1)}
              </span>{" "}
              from {rating.count} verified{" "}
              {rating.count === 1 ? "review" : "reviews"}
            </>
          ) : (
            "(No verified reviews yet)"
          )}
        </p>
      </div>

      {/* Leave a review: form, lock, or a note for the owner */}
      <div className="mt-4 rounded-xl border border-[#D3AF85]/40 bg-[#FFF9E8] p-3.5 sm:p-4">
        <h3 className="mb-3 font-barlow text-base font-bold text-[#8E5915]">
          Leave a Review
        </h3>

        {isOwner ? (
          <p className="font-manrope text-sm leading-6 text-[#423738]">
            You can&apos;t review your own listing.
          </p>
        ) : can(user, "review") ? (
          <ReviewForm
            listingId={listing.id}
            listingTitle={listing.title}
            onSubmitted={handleSubmitted}
          />
        ) : (
          <VerificationLock feature="Leaving a tenant review" compact />
        )}
      </div>

      {/* Review list */}
      {reviews.length > 0 ? (
        <ul aria-label="Tenant reviews" className="mt-4 flex flex-col gap-3">
          {reviews.map((review) => (
            <ReviewItem key={review.id} review={review} />
          ))}
        </ul>
      ) : (
        <p className="mt-4 font-manrope text-sm text-[#5A5248]">
          Be the first to review this listing!
        </p>
      )}
    </section>
  );
}
