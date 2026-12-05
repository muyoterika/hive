// The pictures come from data/avatars.js (the same list as the avatar
// picker). An avatar without a picture falls back to an emoji.
import { AVATARS } from "../data/avatars";

const AVATAR_EMOJI = {
  "honey-bee": "🐝",
  "pup-iskolar": "🎓",
  "night-owl": "🦉",
  "early-bird": "🐥",
  "coffee-fueled": "☕",
  "study-buddy": "📚",
  "chill-roomie": "🐱",
  "good-vibes": "🌻",
};

function getInitials(name = "") {
  return name
    .split(" ")
    .filter(Boolean)
    .slice(0, 2)
    .map((word) => word[0].toUpperCase())
    .join("");
}

export default function PersonAvatar({ src, avatarKey, name, size = 44 }) {
  const image =
    src ||
    (avatarKey
      ? AVATARS.find((avatar) => avatar.id === avatarKey)?.src
      : null);
  const emoji = avatarKey ? AVATAR_EMOJI[avatarKey] : null;

  return (
    <span
      aria-hidden="true"
      style={{ width: size, height: size, fontSize: size * 0.45 }}
      className="flex shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-[#E59312]/60 bg-[#FFF3D0] font-manrope font-bold text-[#8E5915]"
    >
      {image ? (
        <img src={image} alt="" className="h-full w-full object-cover" />
      ) : (
        emoji || getInitials(name)
      )}
    </span>
  );
}
