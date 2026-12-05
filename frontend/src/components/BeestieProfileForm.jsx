import { useState } from "react";
import { Users } from "lucide-react";
import AvatarPicker from "./AvatarPicker";
import ConfirmDialog from "./ConfirmDialog";
import { DEFAULT_AVATAR_ID, getAvatarById } from "../data/avatars";
import { ROOMMATE_SEX_OPTIONS } from "../data/lookups";
import { parseBudget } from "../utils/listingFilters";
import { formatPesoWhole } from "../utils/formatters";
import { useSession } from "../context/session";
import { playButtonSound } from "../utils/buttonSound";

const MAX_BIO_LENGTH = 300;

const labelClass = "font-manrope text-sm font-semibold text-[#423738]";

const fieldClass = (hasError) =>
  `h-10 w-full rounded-xl border bg-white px-3 font-manrope text-sm text-[#1A141A] outline-none transition-colors placeholder:text-[#B5A69A] ${
    hasError
      ? "border-red-500 ring-2 ring-red-500/20"
      : "border-[#D3AF85]/50 focus:border-[#F4B315]"
  }`;

function ErrorText({ id, children }) {
  if (!children) return null;
  return (
    <p id={id} role="alert" className="font-manrope text-xs text-red-600">
      {children}
    </p>
  );
}

// The wide 2-column "Set Up Your Public Beestie Profile" form (also used to edit).
export default function BeestieProfileForm({
  initialProfile = null,
  onSave,
  onCancel,
}) {
  const { user } = useSession();
  const isEditing = Boolean(initialProfile);

  const [avatarId, setAvatarId] = useState(
    initialProfile?.avatarId ?? DEFAULT_AVATAR_ID,
  );
  const [rentMin, setRentMin] = useState(
    initialProfile ? String(initialProfile.rentMin) : "",
  );
  const [rentMax, setRentMax] = useState(
    initialProfile ? String(initialProfile.rentMax) : "",
  );
  const [preferredSex, setPreferredSex] = useState(
    initialProfile?.preferredSex ?? "Any",
  );
  const [bio, setBio] = useState(initialProfile?.bio ?? "");
  const [isPublic, setIsPublic] = useState(initialProfile?.isPublic ?? true);
  const [errors, setErrors] = useState({});
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState("");
  const [confirmOpen, setConfirmOpen] = useState(false);

  const introText =
    user.role === "keeper"
      ? "As a Sharer Keeper, set up your roommate profile so Seekers can match with you for your shared unit."
      : "Set up your roommate profile so Sharers and fellow Seekers can match with you.";

  function clearError(field) {
    setErrors((previous) => ({ ...previous, [field]: "" }));
  }

  function handleOpenConfirm(event) {
    event.preventDefault();
    if (isSubmitting) return;
    playButtonSound();
    setSubmitError("");

    const min = parseBudget(rentMin);
    const max = parseBudget(rentMax);
    const nextErrors = {};

    if (!avatarId) {
      nextErrors.avatar = "Please choose a Beestie avatar.";
    }

    if (min === null) {
      nextErrors.rentMin = "Please enter your minimum rent share.";
    } else if (min < 0) {
      nextErrors.rentMin = "Rent cannot be a negative number.";
    }

    if (max === null) {
      nextErrors.rentMax = "Please enter your maximum rent share.";
    } else if (max < 0) {
      nextErrors.rentMax = "Rent cannot be a negative number.";
    }

    if (!nextErrors.rentMin && !nextErrors.rentMax && min > max) {
      nextErrors.rentMax = "Maximum cannot be lower than the minimum.";
    }

    if (!preferredSex) {
      nextErrors.preferredSex = "Please choose your preferred roommate sex.";
    }

    setErrors(nextErrors);
    if (Object.keys(nextErrors).length > 0) return;

    setConfirmOpen(true);
  }

  function handleEditProfile() {
    if (isSubmitting) return;
    playButtonSound();
    setConfirmOpen(false);
  }

  async function handleConfirmSubmit() {
    if (isSubmitting) return;
    playButtonSound();
    setSubmitError("");

    const min = parseBudget(rentMin);
    const max = parseBudget(rentMax);

    // BACKEND PLACEHOLDER: send this profile to the API.
    setIsSubmitting(true);

    try {
      // onSave (see FindABeestie.jsx) sends the profile to the API. If it
      // throws, we show the error below and keep the form open.
      await onSave({
        avatarId,
        rentMin: min,
        rentMax: max,
        preferredSex,
        bio: bio.trim(),
        isPublic,
      });
      setConfirmOpen(false);
    } catch {
      setConfirmOpen(false);
      setSubmitError("We couldn't save your profile. Please try again.");
    } finally {
      setIsSubmitting(false);
    }
  }

  const selectedAvatar = getAvatarById(avatarId);
  const selectedSexLabel =
    ROOMMATE_SEX_OPTIONS.find((opt) => opt.value === preferredSex)?.label ??
    preferredSex;
  const parsedMin = parseBudget(rentMin);
  const parsedMax = parseBudget(rentMax);
  const rentRangeText =
    parsedMin !== null && parsedMax !== null
      ? `${formatPesoWhole(parsedMin)} – ${formatPesoWhole(parsedMax)} / mo`
      : "—";

  return (
    <section
      aria-labelledby="beestie-form-title"
      className="mx-auto w-full max-w-6xl rounded-2xl border border-[#E5A93C]/55 bg-[#FFFCF5] p-4 shadow-[0_8px_24px_rgba(66,55,56,0.08)] sm:p-6"
    >
      <div className="border-b border-[#D3AF85]/35 pb-3">
        <h2
          id="beestie-form-title"
          className="font-barlow text-xl font-extrabold text-[#1A141A] sm:text-2xl"
        >
          {isEditing
            ? "Edit Your Beestie Profile"
            : "Set Up Your Public Beestie Profile"}
        </h2>
        <p className="mt-0.5 font-manrope text-xs leading-5 text-[#5A5248] sm:text-sm">
          {introText}
        </p>
      </div>

      <form
        onSubmit={handleOpenConfirm}
        noValidate
        className="mt-4 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_1.1fr] lg:items-stretch lg:gap-7"
      >
        {/* Left Column: Choose Your Beestie Avatar (4x2 Grid) */}
        <div className="flex flex-col justify-start rounded-xl border border-[#D3AF85]/35 bg-[#FFF9E8]/55 p-3.5 sm:p-4">
          <AvatarPicker
            value={avatarId}
            onChange={(id) => {
              setAvatarId(id);
              clearError("avatar");
            }}
            error={errors.avatar}
          />
        </div>

        {/* Right Column: Preferences, Bio & Right-Aligned Action Area */}
        <div className="flex flex-col justify-between gap-3">
          <div className="flex flex-col gap-3">
            <div className="grid gap-3 sm:grid-cols-2">
              <div className="flex flex-col gap-1">
                <label htmlFor="beestie-rent-min" className={labelClass}>
                  Target Rent Share Min (₱ / mo){" "}
                  <span aria-hidden="true">*</span>
                </label>
                <input
                  id="beestie-rent-min"
                  type="number"
                  inputMode="numeric"
                  min="0"
                  value={rentMin}
                  onChange={(event) => {
                    setRentMin(event.target.value);
                    clearError("rentMin");
                    clearError("rentMax");
                  }}
                  placeholder="e.g., 2500"
                  aria-invalid={Boolean(errors.rentMin)}
                  aria-describedby={
                    errors.rentMin ? "beestie-rent-min-error" : undefined
                  }
                  className={fieldClass(errors.rentMin)}
                />
                <ErrorText id="beestie-rent-min-error">
                  {errors.rentMin}
                </ErrorText>
              </div>

              <div className="flex flex-col gap-1">
                <label htmlFor="beestie-rent-max" className={labelClass}>
                  Target Rent Share Max (₱ / mo){" "}
                  <span aria-hidden="true">*</span>
                </label>
                <input
                  id="beestie-rent-max"
                  type="number"
                  inputMode="numeric"
                  min="0"
                  value={rentMax}
                  onChange={(event) => {
                    setRentMax(event.target.value);
                    clearError("rentMax");
                  }}
                  placeholder="e.g., 4500"
                  aria-invalid={Boolean(errors.rentMax)}
                  aria-describedby={
                    errors.rentMax ? "beestie-rent-max-error" : undefined
                  }
                  className={fieldClass(errors.rentMax)}
                />
                <ErrorText id="beestie-rent-max-error">
                  {errors.rentMax}
                </ErrorText>
              </div>
            </div>

            <div className="flex flex-col gap-1">
              <label htmlFor="beestie-preferred-sex" className={labelClass}>
                Preferred Roommate Sex <span aria-hidden="true">*</span>
              </label>
              <select
                id="beestie-preferred-sex"
                value={preferredSex}
                onChange={(event) => {
                  setPreferredSex(event.target.value);
                  clearError("preferredSex");
                }}
                aria-invalid={Boolean(errors.preferredSex)}
                aria-describedby={
                  errors.preferredSex ? "beestie-preferred-sex-error" : undefined
                }
                className={fieldClass(errors.preferredSex)}
              >
                {ROOMMATE_SEX_OPTIONS.map((option) => (
                  <option key={option.value} value={option.value}>
                    {option.label}
                  </option>
                ))}
              </select>
              <ErrorText id="beestie-preferred-sex-error">
                {errors.preferredSex}
              </ErrorText>
            </div>

            <div className="flex flex-col gap-1">
              <label htmlFor="beestie-bio" className={labelClass}>
                About Me (Description){" "}
                <span className="font-normal text-[#8A7C76]">(Optional)</span>
              </label>
              <textarea
                id="beestie-bio"
                rows={3}
                maxLength={MAX_BIO_LENGTH}
                value={bio}
                onChange={(event) => setBio(event.target.value)}
                placeholder="Introduce yourself! Mention your college/year, condo or street location, study habits, sleep schedule, and house rules..."
                className={`${fieldClass(false)} h-auto resize-none py-2`}
              />
              <p className="ml-auto font-manrope text-[11px] text-[#8A7C76]">
                {bio.length}/{MAX_BIO_LENGTH}
              </p>
            </div>

            <label className="flex cursor-pointer items-center gap-2.5 font-manrope text-sm text-[#423738]">
              <input
                type="checkbox"
                checked={isPublic}
                onChange={(event) => setIsPublic(event.target.checked)}
                className="h-4 w-4 shrink-0 cursor-pointer accent-[#E59312]"
              />
              List my profile publicly in the Active Beesties Hub
            </label>

            {submitError && (
              <p role="alert" className="font-manrope text-sm text-red-600">
                {submitError}
              </p>
            )}
          </div>

          <div className="flex flex-wrap items-center justify-end gap-3 border-t border-[#D3AF85]/30 pt-3">
            {onCancel && (
              <button
                type="button"
                disabled={isSubmitting}
                onClick={() => {
                  playButtonSound();
                  onCancel();
                }}
                className="rounded-full border border-[#D3AF85] bg-[#FFFDF7] px-5 py-2.5 font-manrope text-sm font-bold text-[#423738] transition-colors hover:bg-[#FFF3D0] hover:text-[#8E5915] disabled:cursor-not-allowed disabled:opacity-60"
              >
                Cancel
              </button>
            )}

            <button
              type="submit"
              disabled={isSubmitting}
              className="inline-flex items-center justify-center gap-2 rounded-full border border-[#B8750D] bg-linear-to-b from-[#FFF0A6] via-[#F4B315] to-[#E59312] px-6 py-2.5 font-manrope text-sm font-bold text-[#1A141A] shadow-[0_2px_10px_rgba(229,147,18,0.28)] transition-all hover:brightness-105 active:brightness-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8E5915] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
            >
              <span>
                {isEditing
                  ? "Save Changes"
                  : "Complete Setup & Enter Beestie Hub"}
              </span>
              {!isEditing && (
                <span aria-hidden="true" className="text-base leading-none">
                  →
                </span>
              )}
            </button>
          </div>
        </div>
      </form>

      <ConfirmDialog
        open={confirmOpen}
        title="Confirm Your Public Beestie Profile"
        subtitle="Please review your roommate profile details before entering the Active Beesties Hub."
        icon={<Users size={18} aria-hidden="true" />}
        iconTone="primary"
        confirmVariant="primary"
        confirmLabel={isEditing ? "Confirm & Save" : "Confirm & Enter Hub"}
        submittingLabel="Saving..."
        isSubmitting={isSubmitting}
        onEdit={handleEditProfile}
        onConfirm={handleConfirmSubmit}
        items={[
          {
            label: "Avatar",
            value: (
              <span className="inline-flex items-center gap-2">
                <img
                  src={selectedAvatar.src}
                  alt=""
                  className="h-7 w-7 rounded-full border border-[#D3AF85]/60 bg-[#FFFCF5] object-cover"
                />
                <span className="font-bold text-[#2B1B0E]">
                  {selectedAvatar.label}
                </span>
              </span>
            ),
          },
          { label: "Target Rent Share Range", value: rentRangeText },
          { label: "Preferred Roommate Sex", value: selectedSexLabel },
          { label: "About Me", value: bio.trim() || "None provided" },
          {
            label: "Public Listing Status",
            value: isPublic
              ? "Public (Visible in Active Beesties Hub)"
              : "Hidden (Not listed publicly)",
          },
        ]}
      />
    </section>
  );
}
