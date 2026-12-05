import { useState } from "react";
import { ChevronLeft, ChevronRight } from "lucide-react";
import ListingImage from "./ListingImage";

// Slideable photo carousel for a listing (fits cleanly in the sticky right column).
//   photos - list of image URLs (cover photo first). Can be empty.
//   title  - the listing title, used for the picture descriptions.
export default function ListingGallery({ photos = [], title }) {
  const [activeIndex, setActiveIndex] = useState(0);

  const count = photos.length;
  const safeIndex = count > 0 ? Math.min(activeIndex, count - 1) : 0;

  function showPrev() {
    setActiveIndex((prev) => (prev - 1 + count) % count);
  }

  function showNext() {
    setActiveIndex((prev) => (prev + 1) % count);
  }

  function handleKeyDown(event) {
    if (count <= 1) return;
    if (event.key === "ArrowLeft") {
      event.preventDefault();
      showPrev();
    } else if (event.key === "ArrowRight") {
      event.preventDefault();
      showNext();
    }
  }

  return (
    <div
      className="relative overflow-hidden rounded-xl border border-[#D3AF85]/50 bg-[#FFF3D0]"
      onKeyDown={handleKeyDown}
      tabIndex={count > 1 ? 0 : undefined}
      role={count > 1 ? "region" : undefined}
      aria-roledescription={count > 1 ? "carousel" : undefined}
      aria-label={count > 1 ? `${title} photos` : undefined}
    >
      <div className="h-48 w-full overflow-hidden sm:h-50">
        {count > 0 ? (
          <div
            className="flex h-full transition-transform duration-300 ease-out motion-reduce:transition-none"
            style={{ transform: `translateX(-${safeIndex * 100}%)` }}
          >
            {photos.map((photo, index) => (
              <div key={photo} className="h-full w-full shrink-0">
                <ListingImage
                  src={photo}
                  alt={`Photo ${index + 1} of ${count} for ${title}`}
                  className="h-full w-full"
                />
              </div>
            ))}
          </div>
        ) : (
          <ListingImage alt={`No photo uploaded for ${title}`} className="h-full w-full" />
        )}
      </div>

      {count > 1 && (
        <>
          <span
            aria-live="polite"
            className="pointer-events-none absolute right-2.5 top-2.5 z-10 rounded-full bg-[#2A1A0E]/75 px-2.5 py-0.5 font-manrope text-xs font-bold text-[#FFF9E8] backdrop-blur-xs"
          >
            {safeIndex + 1} / {count}
          </span>

          <button
            type="button"
            onClick={showPrev}
            aria-label="Previous photo"
            className="absolute left-2.5 top-1/2 z-10 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-[#2A1A0E]/70 text-[#FFF9E8] backdrop-blur-xs transition-colors hover:bg-[#E59312] hover:text-[#1A141A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#F4B315]"
          >
            <ChevronLeft size={20} strokeWidth={2.5} aria-hidden="true" />
          </button>

          <button
            type="button"
            onClick={showNext}
            aria-label="Next photo"
            className="absolute right-2.5 top-1/2 z-10 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-[#2A1A0E]/70 text-[#FFF9E8] backdrop-blur-xs transition-colors hover:bg-[#E59312] hover:text-[#1A141A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#F4B315]"
          >
            <ChevronRight size={20} strokeWidth={2.5} aria-hidden="true" />
          </button>

          <div
            role="tablist"
            aria-label="Choose listing photo"
            className="absolute bottom-2.5 left-1/2 z-10 flex -translate-x-1/2 items-center gap-1.5 rounded-full bg-[#2A1A0E]/55 px-2.5 py-1.5 backdrop-blur-xs"
          >
            {photos.map((photo, index) => (
              <button
                key={photo}
                type="button"
                role="tab"
                aria-selected={index === safeIndex}
                aria-label={`Photo ${index + 1} of ${count}`}
                onClick={() => setActiveIndex(index)}
                className={`h-2 rounded-full transition-all ${
                  index === safeIndex
                    ? "w-5 bg-[#F4B315]"
                    : "w-2 bg-[#FFF9E8]/70 hover:bg-[#FFF9E8]"
                }`}
              />
            ))}
          </div>
        </>
      )}
    </div>
  );
}
