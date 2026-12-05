import { useState } from "react";
import { Link } from "react-router-dom";
import { Lock, MessageCircle, Phone, TriangleAlert } from "lucide-react";
import HiveButton from "./HiveButton";
import ButtonSpinner from "./ButtonSpinner";
import { startConversation } from "../services/mockApi";
import Tag from "./Tag";
import { useSession } from "../context/session";
import { can } from "../utils/permissions";
import { formatPesoWhole } from "../utils/formatters";
import { playButtonSound } from "../utils/buttonSound";

// Price, Keeper info, and the main action button for one listing.
//   listing - one item from mockListings.js
export default function KeeperActionCard({ listing }) {
  const { user } = useSession();
  const [showMessagingNotice, setShowMessagingNotice] = useState(false);
  const [isOpening, setIsOpening] = useState(false);
  const [inquireError, setInquireError] = useState("");

  const { keeper } = listing;

  // Is the person looking at this page the Keeper who posted the listing?
  const isOwner = user.id === keeper.id;

  async function handleInquire() {
    if (isOpening) return;
    playButtonSound();
    setIsOpening(true);
    setInquireError("");
    setShowMessagingNotice(false);

    try {
      // BACKEND PLACEHOLDER (Phase 5): startConversation (services/mockApi.js)
      // should open or create a conversation with this Keeper. After it
      // works, go to /messages instead of showing the notice below.
      await startConversation({
        listingId: listing.id,
        otherUserId: keeper.id,
      });
      setShowMessagingNotice(true);
    } catch {
      setInquireError("We couldn't open the chat. Please try again.");
    } finally {
      setIsOpening(false);
    }
  }

  return (
    <section
      aria-labelledby="keeper-card-title"
      className="rounded-2xl border border-[#D3AF85]/40 bg-[#FFFCF5] p-3.5 shadow-[0_8px_24px_rgba(66,55,56,0.08)]"
    >
      {/* Price */}
      <p className="font-barlow text-2xl font-extrabold text-[#C46F00] xl:text-3xl">
        {formatPesoWhole(listing.monthlyRent)}{" "}
        <span className="font-manrope text-sm font-medium text-[#5A5248]">
          / month
        </span>
      </p>

      {listing.assocDues > 0 && (
        <p className="mt-0.5 font-manrope text-xs text-[#5A5248]">
          + {formatPesoWhole(listing.assocDues)} association dues
        </p>
      )}

      {/* Keeper info */}
      <div className="mt-2.5 border-t border-[#D3AF85]/40 pt-2.5">
        <h2
          id="keeper-card-title"
          className="font-manrope text-[11px] font-bold uppercase tracking-wide text-[#8A7C76]"
        >
          Posted by Keeper
        </h2>

        <p className="mt-0.5 wrap-break-word font-barlow text-base font-bold text-[#1A141A]">
          {keeper.name}
        </p>

        <div className="mt-1">
          {keeper.isVerified ? (
            <Tag tone="green">ID Verified Keeper</Tag>
          ) : (
            <Tag tone="red">
              <TriangleAlert size={12} aria-hidden="true" className="mr-1" />
              Unverified Keeper
            </Tag>
          )}
        </div>

        <p className="mt-1.5 flex items-center gap-1.5 font-manrope text-xs text-[#423738] sm:text-sm">
          <Phone size={14} aria-hidden="true" className="shrink-0" />
          <span>
            Contact: <span className="font-semibold">{keeper.contactNo}</span>
          </span>
        </p>
      </div>

      {/* Main action */}
      <div className="mt-3">
        {isOwner ? (
          <HiveButton
            as={Link}
            to="/my-listings"
            onClick={playButtonSound}
            marginTop={false}
            className="h-10! text-sm"
          >
            Manage My Listing
          </HiveButton>
        ) : can(user, "message") ? (
          <>
            <HiveButton
              type="button"
              onClick={handleInquire}
              marginTop={false}
              disabled={isOpening}
              className="h-10! text-sm"
            >
              {isOpening ? (
                <>
                  <ButtonSpinner />
                  Opening chat...
                </>
              ) : (
                <>
                  <MessageCircle size={18} aria-hidden="true" />
                  Inquire / Message Keeper
                </>
              )}
            </HiveButton>

            {inquireError && (
              <p
                role="alert"
                className="mt-3 font-manrope text-xs text-red-600"
              >
                {inquireError}
              </p>
            )}

            {showMessagingNotice && (
              <p
                role="status"
                className="mt-2 rounded-xl border border-[#D3AF85]/50 bg-[#FFF9E8] px-3 py-2 font-manrope text-xs leading-4 text-[#8E5915]"
              >
                <span className="font-bold">Placeholder:</span> Messaging is
                coming in Phase 5. This button will open a chat with{" "}
                {keeper.name}.
              </p>
            )}
          </>
        ) : (
          <div className="rounded-xl border border-dashed border-[#D3AF85] bg-[#FFF9E8] p-3">
            <p className="flex items-start gap-2 font-manrope text-sm leading-5 text-[#423738]">
              <Lock
                size={16}
                aria-hidden="true"
                className="mt-0.5 shrink-0 text-[#8E5915]"
              />
              <span>
                Messaging the Keeper is available once your account is verified.
              </span>
            </p>

            <Link
              to="/settings"
              onClick={playButtonSound}
              className="mt-2 inline-block font-manrope text-sm font-bold text-[#8E5915] underline hover:text-[#E59312]"
            >
              Go to Settings
            </Link>
          </div>
        )}
      </div>
    </section>
  );
}
