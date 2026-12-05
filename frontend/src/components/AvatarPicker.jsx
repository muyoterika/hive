import { AVATARS } from "../data/avatars";

// selectable 4x2 avatar grid
export default function AvatarPicker({ value, onChange, error = "" }) {
  return (
    <fieldset className="flex min-w-0 flex-col">
      <legend className="font-barlow text-2xl font-bold leading-tight tracking-tight text-stone-900 sm:text-3xl">
        Choose Your Beestie Avatar <span aria-hidden="true">*</span>
      </legend>
      <p className="mt-1.5 mb-4 font-manrope text-base leading-snug text-stone-600">
        Pick one of 8 Hive personas to represent your roommate card.
      </p>

      <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3">
        {AVATARS.map((avatar) => {
          const selected = avatar.id === value;

          return (
            <label
              key={avatar.id}
              className={`flex cursor-pointer flex-col items-center gap-1.5 rounded-xl border-2 p-2 text-center transition-colors focus-within:ring-2 focus-within:ring-[#F4B315]/60 sm:p-2.5 ${
                selected
                  ? "border-[#E59312] bg-[#FFF3D0] shadow-[0_2px_8px_rgba(229,147,18,0.18)]"
                  : "border-[#D3AF85]/40 bg-white hover:border-[#D3AF85]"
              }`}
            >
              <input
                type="radio"
                name="beestie-avatar"
                value={avatar.id}
                checked={selected}
                onChange={() => onChange(avatar.id)}
                className="sr-only"
              />
              <img
                src={avatar.src}
                alt=""
                className="h-12 w-12 rounded-full border border-[#D3AF85]/50 bg-[#FFFCF5] object-cover sm:h-13 sm:w-13"
              />
              <span className="font-manrope text-[11px] font-bold leading-tight text-[#423738] sm:text-xs">
                {avatar.label}
              </span>
            </label>
          );
        })}
      </div>

      {error && (
        <p role="alert" className="mt-2 font-manrope text-xs text-red-600">
          {error}
        </p>
      )}
    </fieldset>
  );
}
