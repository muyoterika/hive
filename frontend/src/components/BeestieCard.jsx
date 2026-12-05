import { useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import { MessageCircle, TriangleAlert } from "lucide-react";
import HiveButton from "./HiveButton";
import ButtonSpinner from "./ButtonSpinner";
import { startConversation } from "../services/mockApi";
import Tag from "./Tag";
import { getAvatarById } from "../data/avatars";
import { formatPesoWhole } from "../utils/formatters";
import { playButtonSound } from "../utils/buttonSound";

const secondaryButtonClass =
  "flex h-9 w-full items-center justify-center rounded-xl border border-[#D3AF85] px-3 text-center font-manrope text-xs font-bold text-[#423738] transition-colors hover:bg-[#FFF3D0] hover:text-[#8E5915]";

// One person in the Beestie Hub.  beestie = one item from mockBeesties.js
export default function BeestieCard({ beestie }) {
  const navigate = useNavigate();
  const [isOpening, setIsOpening] = useState(false);
  const [messageError, setMessageError] = useState("");

  const avatar = getAvatarById(beestie.avatarId);
  const nameId = `beestie-name-${beestie.id}`;
  const isSharer = beestie.status === "Sharer";

  async function handleMessage() {
    if (isOpening) return;
    playButtonSound();
    setIsOpening(true);
    setMessageError("");

    try {
      // BACKEND PLACEHOLDER: startConversation (services/mockApi.js) should
      // find or create the conversation with this Beestie.
      await startConversation({ otherUserId: beestie.userId });

      navigate("/messages", {
        state: {
          beestie: {
            userId: beestie.userId,
            displayName: beestie.displayName,
            role: beestie.status === "Sharer" ? "keeper" : "seeker",
            isVerified: beestie.isVerified,
            avatarKey: beestie.avatarId,
          },
        },
      });
    } catch {
      setMessageError("We couldn't open the chat. Please try again.");
      setIsOpening(false);
    }
  }

  return (
    <article
      aria-labelledby={nameId}
      className="flex w-full flex-col gap-2 rounded-2xl border border-[#D3AF85]/70 bg-[#FFFCF5] p-3 shadow-[0_6px_18px_rgba(66,55,56,0.07)] transition-[border-color,box-shadow] duration-200 hover:border-[#E59312] hover:shadow-[0_10px_24px_rgba(142,89,21,0.12)]"
    >
      {/* Avatar, name, tags */}
      <div className="flex items-center gap-2.5">
        <img
          src={avatar.src}
          alt=""
          className="h-11 w-11 shrink-0 rounded-full border border-[#D3AF85]/50 bg-white object-cover"
        />

        <div className="min-w-0">
          <h2
            id={nameId}
            className="truncate font-barlow text-base font-bold leading-snug text-[#1A141A]"
          >
            {beestie.displayName}
          </h2>
          <p className="truncate font-manrope text-[11px] text-[#5A5248]">
            @{beestie.username}
          </p>
        </div>
      </div>

      <div className="flex flex-wrap gap-1">
        {isSharer && <Tag tone="honey">Has Sharer Room</Tag>}
        <Tag tone="beige">{beestie.sex}</Tag>
        {beestie.isVerified ? (
          <Tag tone="green">Verified</Tag>
        ) : (
          <Tag tone="red">
            <TriangleAlert size={11} aria-hidden="true" className="mr-1" />
            Unverified
          </Tag>
        )}
      </div>

      {/* Rent share and preference */}
      <div>
        <p className="font-barlow text-base font-extrabold text-[#C46F00]">
          {formatPesoWhole(beestie.rentMin)} –{" "}
          {formatPesoWhole(beestie.rentMax)}{" "}
          <span className="font-manrope text-[11px] font-medium text-[#5A5248]">
            / mo share
          </span>
        </p>
        <p className="font-manrope text-[11px] text-[#5A5248]">
          Prefers: {beestie.preferredSex} roommate
        </p>
      </div>

      {/* Bio. React shows it as plain text, so script-like text stays harmless. */}
      <div className="rounded-xl border border-[#D3AF85]/30 bg-[#FFF9E8] px-2.5 py-2">
        {beestie.bio ? (
          <p className="line-clamp-3 whitespace-pre-line wrap-break-word font-manrope text-xs leading-4.5 text-[#423738]">
            {beestie.bio}
          </p>
        ) : (
          <p className="font-manrope text-xs italic text-[#8A7C76]">
            No bio yet.
          </p>
        )}
      </div>

      {/* Actions */}
      <div className="mt-auto flex flex-col gap-1.5 pt-0.5">
        <HiveButton
          type="button"
          onClick={handleMessage}
          marginTop={false}
          disabled={isOpening}
          className="h-9.5! px-3! text-xs sm:text-[13px]"
        >
          {isOpening ? (
            <>
              <ButtonSpinner />
              Opening chat...
            </>
          ) : (
            <>
              <MessageCircle size={15} aria-hidden="true" />
              Message Beestie
              <span className="sr-only"> {beestie.displayName}</span>
            </>
          )}
        </HiveButton>

        {messageError && (
          <p role="alert" className="font-manrope text-xs text-red-600">
            {messageError}
          </p>
        )}

        {isSharer && beestie.sharerListingId ? (
          <Link
            to={`/hives/${beestie.sharerListingId}`}
            onClick={playButtonSound}
            className={secondaryButtonClass}
          >
            View Their Sharer Room
          </Link>
        ) : (
          !isSharer && (
            <Link
              to="/hives"
              onClick={playButtonSound}
              className={secondaryButtonClass}
            >
              Browse Sharer Rooms in Budget
            </Link>
          )
        )}
      </div>
    </article>
  );
}
