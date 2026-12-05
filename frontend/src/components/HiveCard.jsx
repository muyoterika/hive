import { Link } from "react-router-dom";
import { MapPin, Star, TriangleAlert } from "lucide-react";
import HiveButton from "./HiveButton";
import ListingImage from "./ListingImage";
import Tag from "./Tag";
import { formatPesoWhole } from "../utils/formatters";
import { playButtonSound } from "../utils/buttonSound";

// One listing card in the Hives Hub.
// listing must include a "rating" ({ average, count }).
//
// To change how tall the picture is, edit "aspect-[2/1]" below
// (a smaller second number = a taller picture, e.g. aspect-[16/9]).
export default function HiveCard({ listing }) {
  const { property, rating, keeper } = listing;
  const titleId = `hive-card-title-${listing.id}`;

  return (
    <article
      aria-labelledby={titleId}
      className="flex w-full flex-col overflow-clip rounded-2xl border border-[#D3AF85] bg-[#FFFCF5] shadow-[0_6px_18px_rgba(66,55,56,0.07)] transition-all duration-200 hover:border-[#E59312] hover:shadow-[0_10px_24px_rgba(142,89,21,0.12)]"
    >
      <ListingImage
        src={listing.photos[0]}
        alt={`Photo of ${listing.title}`}
        className="aspect-2/1"
      />

      <div className="flex flex-1 flex-col gap-2 p-3.5">
        <div className="flex flex-wrap gap-1.5">
          <Tag tone={listing.purpose === "Sharer" ? "honey" : "brown"}>
            {listing.purpose}
          </Tag>
          <Tag tone="beige">{property.housingType}</Tag>
          {keeper.isVerified ? (
            <Tag tone="green">Verified Keeper</Tag>
          ) : (
            <Tag tone="red">
              <TriangleAlert size={12} aria-hidden="true" className="mr-1" />
              Unverified Keeper
            </Tag>
          )}
        </div>

        <h2
          id={titleId}
          className="line-clamp-2 font-barlow text-lg font-bold leading-snug text-[#1A141A]"
        >
          {listing.title}
        </h2>

        <p className="flex items-start gap-1.5 font-manrope text-xs leading-5 text-[#5A5248]">
          <MapPin size={14} className="mt-0.5 shrink-0" aria-hidden="true" />
          <span className="line-clamp-2">
            {property.name} — {property.address}
          </span>
        </p>

        <div className="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
          <p className="font-barlow text-xl font-extrabold text-[#C46F00]">
            {formatPesoWhole(listing.monthlyRent)}{" "}
            <span className="font-manrope text-xs font-medium text-[#5A5248]">
              / mo
            </span>
          </p>

          <p className="flex items-center gap-1 font-manrope text-xs text-[#5A5248]">
            {rating.count > 0 ? (
              <>
                <Star
                  size={14}
                  aria-hidden="true"
                  className="fill-[#F4B315] text-[#F4B315]"
                />
                <span>
                  <span className="font-bold text-[#1A141A]">
                    {rating.average.toFixed(1)}
                  </span>{" "}
                  ({rating.count} {rating.count === 1 ? "review" : "reviews"})
                </span>
              </>
            ) : (
              "No reviews yet"
            )}
          </p>
        </div>

        <div className="mt-auto pt-1">
          <HiveButton
            as={Link}
            to={`/hives/${listing.id}`}
            onClick={playButtonSound}
            marginTop={false}
          >
            View Room Details
            <span className="sr-only"> for {listing.title}</span>
          </HiveButton>
        </div>
      </div>
    </article>
  );
}
