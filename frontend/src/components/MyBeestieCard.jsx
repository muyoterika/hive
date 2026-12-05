import Tag from "./Tag";
import { getAvatarById } from "../data/avatars";
import { formatPesoWhole } from "../utils/formatters";

// Chamfered hex-rectangle nameplate summary for the logged-in user.
export default function MyBeestieCard({ profile, user }) {
  const avatar = getAvatarById(profile.avatarId);
  const displayName = `${user.firstName} ${user.lastName.charAt(0)}.`;
  const isSharer = user.role === "keeper";

  return (
    <section
      aria-label="Your Beestie profile"
      className="w-full max-w-xl drop-shadow-[0_6px_18px_rgba(142,89,21,0.14)]"
    >
      <div className="hive-hex-card-frame bg-linear-to-br from-[#F4B315] via-[#E59312] to-[#B8750D] p-[1.5px]">
        <div className="hive-hex-card-inner hive-hex-header-band flex items-center gap-5 px-6 py-3.5 sm:gap-6 sm:px-8 sm:py-4">
          <img
            src={avatar.src}
            alt=""
            className="h-[100px] w-[100px] shrink-0 rounded-full border-2 border-[#E5A93C] bg-[#FFFCF5] object-cover shadow-xs"
          />

          <div className="min-w-0 flex flex-col justify-center">
            <p className="flex flex-wrap items-center gap-2.5 wrap-break-word font-barlow text-[22px] font-extrabold leading-tight text-[#1A141A] sm:text-[24px]">
              <span>{displayName}</span>
              <span className="rounded-full border border-[#D3AF85]/55 bg-[#FFF3D0] px-2.5 py-0.5 font-manrope text-xs font-bold text-[#8E5915]">
                You
              </span>
            </p>

            <p className="mt-1 font-manrope text-[16px] font-extrabold text-[#C46F00] sm:text-[17px]">
              {formatPesoWhole(profile.rentMin)} –{" "}
              {formatPesoWhole(profile.rentMax)}{" "}
              <span className="text-sm font-medium text-[#5A5248]">
                / mo share
              </span>
            </p>

            <p className="mt-0.5 font-manrope text-[15px] font-medium text-[#5A5248]">
              Prefers: {profile.preferredSex} roommate
            </p>

            <div className="mt-1.5 flex flex-wrap items-center gap-1.5">
              {isSharer && <Tag tone="honey">Has Sharer Room</Tag>}
              <Tag tone={profile.isPublic ? "green" : "gray"}>
                {profile.isPublic ? "Public" : "Private"}
              </Tag>
            </div>

            {!profile.isPublic && (
              <p className="mt-1 font-manrope text-xs text-[#5A5248]">
                Hidden from the hub. Edit your profile to make it public.
              </p>
            )}
          </div>
        </div>
      </div>
    </section>
  );
}
