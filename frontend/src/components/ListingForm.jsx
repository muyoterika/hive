import { useState } from "react";
import { LoaderCircle } from "lucide-react";
import PhotoUploader from "./PhotoUploader";
import {
  ALLOWED_LOCATIONS,
  LOCATION_GROUPS,
  PURPOSES,
  PURPOSE_FORM_LABELS,
  FURNISHING_OPTIONS,
  INCLUSION_OPTIONS,
  HOUSE_RULE_OPTIONS,
} from "../data/lookups";
import { parseBudget } from "../utils/listingFilters";
import { playButtonSound } from "../utils/buttonSound";

// Frontend limits only. Change them if the team decides differently.
const MAX_TITLE_LENGTH = 100;
const MAX_DESCRIPTION_LENGTH = 1000;

const labelClass = "font-manrope text-xs font-semibold text-[#423738] sm:text-sm";

const fieldClass = (hasError) =>
  `h-9.5 w-full rounded-xl border bg-white px-3 font-manrope text-sm text-[#1A141A] outline-none transition-colors placeholder:text-[#B5A69A] ${
    hasError
      ? "border-red-500 ring-2 ring-red-500/20"
      : "border-[#D3AF85]/50 focus:border-[#F4B315]"
  }`;

const readOnlyClass =
  "h-9.5 w-full cursor-not-allowed rounded-xl border border-[#D3AF85]/40 bg-[#423738]/5 px-3 font-manrope text-sm text-[#5A5248] outline-none placeholder:text-[#8A7C76]";

const sectionTitleClass =
  "border-b border-[#D3AF85]/40 pb-1.5 font-barlow text-base font-bold text-[#8E5915] sm:text-lg";

const cardPanelClass =
  "flex min-w-0 flex-col rounded-2xl border border-[#D3AF85]/55 bg-[#FFFDF7] p-3.5 shadow-[0_6px_20px_rgba(66,55,56,0.07)] sm:p-4";

const DEFAULT_VALUES = {
  propertyName: "",
  title: "",
  purpose: "Lessor",
  furnish: "Semi-furnished",
  noTenant: "1",
  monthlyRent: "",
  assocDues: "0",
  advanceMonths: "1",
  depositMonths: "1",
  waterIncluded: false,
  electricityIncluded: false,
  wifiIncluded: false,
  isLongTerm: true,
  description: "",
  inclusions: [],
  houseRules: [],
};

// Which field to focus first when the form has errors (top to bottom).
const FIELD_ORDER = [
  ["propertyName", "post-location"],
  ["title", "post-title"],
  ["noTenant", "post-max-tenants"],
  ["monthlyRent", "post-rent"],
  ["assocDues", "post-dues"],
  ["advanceMonths", "post-advance"],
  ["depositMonths", "post-deposit"],
  ["photos", "post-photos"],
];

function isWholeNumber(text, min) {
  if (text.trim() === "") return false;
  const number = Number(text);
  return Number.isInteger(number) && number >= min;
}

function validate(values, photos) {
  const errors = {};

  if (!values.propertyName) {
    errors.propertyName = "Please select a building or street.";
  }

  if (!values.title.trim()) errors.title = "Please enter a listing title.";

  if (!isWholeNumber(values.noTenant, 1)) {
    errors.noTenant = "Enter a whole number of at least 1.";
  }

  const rent = parseBudget(values.monthlyRent);
  if (rent === null) {
    errors.monthlyRent = "Please enter the monthly rent.";
  } else if (rent <= 0) {
    errors.monthlyRent = "Monthly rent must be more than ₱0.";
  }

  if (values.assocDues.trim() !== "") {
    const dues = parseBudget(values.assocDues);
    if (dues === null || dues < 0) {
      errors.assocDues = "Enter 0 or more.";
    }
  }

  if (!isWholeNumber(values.advanceMonths, 0)) {
    errors.advanceMonths = "Enter a whole number of months (0 or more).";
  }

  if (!isWholeNumber(values.depositMonths, 0)) {
    errors.depositMonths = "Enter a whole number of months (0 or more).";
  }

  if (photos.length === 0) {
    errors.photos = "Please upload at least one room photo.";
  }

  return errors;
}

// Props that every text/number/select box shares.
function controlProps(id, error, required = false) {
  return {
    id,
    required,
    "aria-invalid": Boolean(error),
    "aria-describedby": error ? `${id}-error` : undefined,
    className: fieldClass(Boolean(error)),
  };
}

// Label + control + hint + error message.
function Field({ id, label, required, optional, hint, error, children }) {
  return (
    <div className="flex min-w-0 flex-col gap-1">
      <label htmlFor={id} className={labelClass}>
        {label}
        {required && <span aria-hidden="true"> *</span>}
        {optional && (
          <span className="font-normal text-[#8A7C76]"> (optional)</span>
        )}
      </label>
      {children}
      {hint && (
        <p className="font-manrope text-[11px] leading-4 text-[#8A7C76]">
          {hint}
        </p>
      )}
      {error && (
        <p
          id={`${id}-error`}
          role="alert"
          className="font-manrope text-xs text-red-600"
        >
          {error}
        </p>
      )}
    </div>
  );
}

function CheckboxItem({ label, checked, onChange }) {
  return (
    <label className="flex cursor-pointer items-center gap-2 font-manrope text-xs text-[#423738] sm:text-[13px]">
      <input
        type="checkbox"
        checked={checked}
        onChange={onChange}
        className="h-3.5 w-3.5 shrink-0 cursor-pointer accent-[#E59312]"
      />
      <span className="leading-snug">{label}</span>
    </label>
  );
}

// The "Post a Room / Bedspace Listing" form.
//   onSubmit(listing)   - async; called with clean data once everything is valid
//   submitLabel         - text of the main button
// Optional settings (Post a Room uses none of them; Edit Listing uses all):
//   heading             - title at the top of the form
//   submittingLabel     - button text while saving
//   submitErrorMessage  - message shown if onSubmit fails
//   initialValues       - starting values (see utils/listingFormValues.js)
//   requirePhotos       - false = photos are optional (editing keeps old ones)
//   photoNote           - small note shown above the photo picker
export default function ListingForm({
  onSubmit,
  submitLabel = "Publish Listing",
  submittingLabel = "Publishing...",
  submitErrorMessage = "We could not publish your listing. Please try again.",
  initialValues = null,
  requirePhotos = true,
  photoNote = "",
  fitViewport = false,
}) {
  const [values, setValues] = useState(() =>
    initialValues ? { ...DEFAULT_VALUES, ...initialValues } : DEFAULT_VALUES,
  );
  const [photos, setPhotos] = useState([]);
  const [errors, setErrors] = useState({});
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState("");

  // The building/street picked above fills in the housing type and address.
  const location = ALLOWED_LOCATIONS.find(
    (place) => place.name === values.propertyName,
  );

  const hasErrors = Object.values(errors).some(Boolean);

  function updateField(field, value) {
    setValues((previous) => ({ ...previous, [field]: value }));
    setErrors((previous) => ({ ...previous, [field]: "" }));
  }

  function toggleItem(field, item) {
    setValues((previous) => ({
      ...previous,
      [field]: previous[field].includes(item)
        ? previous[field].filter((entry) => entry !== item)
        : [...previous[field], item],
    }));
  }

  function handlePhotosChange(nextPhotos) {
    setPhotos(nextPhotos);
    setErrors((previous) => ({ ...previous, photos: "" }));
  }

  async function handleSubmit(event) {
    event.preventDefault();
    playButtonSound();
    setSubmitError("");

    const nextErrors = validate(values, photos);
    // when editing, photos are optional (the old photos are kept)
    if (!requirePhotos) delete nextErrors.photos;
    setErrors(nextErrors);

    const firstInvalid = FIELD_ORDER.find(([key]) => nextErrors[key]);
    if (firstInvalid) {
      document.getElementById(firstInvalid[1])?.focus();
      return;
    }

    setIsSubmitting(true);

    try {
      await onSubmit({
        propertyName: values.propertyName,
        housingType: location.housingType,
        address: location.address,
        title: values.title.trim(),
        purpose: values.purpose,
        furnish: values.furnish,
        noTenant: Number(values.noTenant),
        monthlyRent: Number(values.monthlyRent),
        assocDues:
          values.assocDues.trim() === "" ? 0 : Number(values.assocDues),
        advanceMonths: Number(values.advanceMonths),
        depositMonths: Number(values.depositMonths),
        waterIncluded: values.waterIncluded,
        electricityIncluded: values.electricityIncluded,
        wifiIncluded: values.wifiIncluded,
        isLongTerm: values.isLongTerm,
        description: values.description.trim(),
        inclusions: values.inclusions,
        houseRules: values.houseRules,
        // The first photo is the cover photo.
        photos: photos.map((photo) => photo.file),
      });
    } catch {
      setSubmitError(submitErrorMessage);
    } finally {
      setIsSubmitting(false);
    }
  }

  return (
    <form
      onSubmit={handleSubmit}
      noValidate
      className={`grid w-full grid-cols-1 gap-4 lg:grid-cols-[1fr_1.25fr_1fr] lg:items-stretch lg:gap-5 ${
        fitViewport ? "lg:h-full lg:min-h-0" : ""
      }`}
    >
      {/* Column 1 (Left) — 1. Property Location & 2. Additional Inclusions & House Rules (separate containers) */}
      <div className="flex min-w-0 flex-col gap-4 lg:min-h-0">
        <section
          aria-labelledby="post-section-location"
          className={`${cardPanelClass} gap-2.5`}
        >
          <h3 id="post-section-location" className={sectionTitleClass}>
            1. Property Location
          </h3>

          <Field
            id="post-location"
            label="Property / Street Location"
            required
            error={errors.propertyName}
          >
            <select
              {...controlProps("post-location", errors.propertyName, true)}
              value={values.propertyName}
              onChange={(event) =>
                updateField("propertyName", event.target.value)
              }
            >
              <option value="" disabled>
                Select a building or street
              </option>
              {LOCATION_GROUPS.map((group) => (
                <optgroup key={group} label={group}>
                  {ALLOWED_LOCATIONS.filter(
                    (place) => place.group === group,
                  ).map((place) => (
                    <option key={place.name} value={place.name}>
                      {place.name}
                    </option>
                  ))}
                </optgroup>
              ))}
            </select>
          </Field>

          <Field id="post-housing-type" label="Housing Type (auto-assigned)">
            <input
              id="post-housing-type"
              type="text"
              readOnly
              aria-readonly="true"
              value={location?.housingType ?? ""}
              placeholder="Auto-filled from location"
              className={readOnlyClass}
            />
          </Field>

          <Field id="post-address" label="Standardized Address">
            <input
              id="post-address"
              type="text"
              readOnly
              aria-readonly="true"
              value={location?.address ?? ""}
              placeholder="Select a building or street above"
              className={readOnlyClass}
            />
          </Field>
        </section>

        <section
          aria-labelledby="post-section-inclusions"
          className={`${cardPanelClass} flex-1 gap-3`}
        >
          <h3 id="post-section-inclusions" className={sectionTitleClass}>
            2. Additional Inclusions &amp; House Rules
          </h3>

          <fieldset className="min-w-0">
            <legend className={`${labelClass} mb-1.5`}>
              Select Included Inclusions
            </legend>
            <div className="grid grid-cols-2 gap-x-3 gap-y-1.5">
              {INCLUSION_OPTIONS.map((item) => (
                <CheckboxItem
                  key={item}
                  label={item}
                  checked={values.inclusions.includes(item)}
                  onChange={() => toggleItem("inclusions", item)}
                />
              ))}
            </div>
          </fieldset>

          <fieldset className="min-w-0">
            <legend className={`${labelClass} mb-1.5`}>
              House Rules (allowed)
            </legend>
            <div className="grid grid-cols-2 gap-x-3 gap-y-1.5">
              {HOUSE_RULE_OPTIONS.map((rule) => (
                <CheckboxItem
                  key={rule}
                  label={rule}
                  checked={values.houseRules.includes(rule)}
                  onChange={() => toggleItem("houseRules", rule)}
                />
              ))}
            </div>
          </fieldset>
        </section>
      </div>

      {/* Column 2 (Center) — 3. Listing Details & Pricing */}
      <section
        aria-labelledby="post-section-details"
        className={`${cardPanelClass} gap-2.5`}
      >
        <h3 id="post-section-details" className={sectionTitleClass}>
          3. Listing Details &amp; Pricing
        </h3>

        <Field
          id="post-title"
          label="Listing Title"
          required
          error={errors.title}
        >
          <input
            {...controlProps("post-title", errors.title, true)}
            type="text"
            maxLength={MAX_TITLE_LENGTH}
            value={values.title}
            onChange={(event) => updateField("title", event.target.value)}
            placeholder="e.g., Bedspace near PUP Teresa Gate (With WiFi & Submeter)"
          />
        </Field>

        <div className="grid gap-2.5 sm:grid-cols-3">
          <Field
            id="post-purpose"
            label="Purpose"
            required
            hint={
              values.purpose === "Sharer"
                ? "Unlocks Find a Beestie! once verified."
                : undefined
            }
          >
            <select
              {...controlProps("post-purpose", "", true)}
              value={values.purpose}
              onChange={(event) => updateField("purpose", event.target.value)}
            >
              {PURPOSES.map((purpose) => (
                <option key={purpose} value={purpose}>
                  {PURPOSE_FORM_LABELS[purpose]}
                </option>
              ))}
            </select>
          </Field>

          <Field id="post-furnishing" label="Furnishing" required>
            <select
              {...controlProps("post-furnishing", "", true)}
              value={values.furnish}
              onChange={(event) => updateField("furnish", event.target.value)}
            >
              {FURNISHING_OPTIONS.map((option) => (
                <option key={option} value={option}>
                  {option}
                </option>
              ))}
            </select>
          </Field>

          <Field
            id="post-max-tenants"
            label="Max Tenants"
            required
            error={errors.noTenant}
          >
            <input
              {...controlProps("post-max-tenants", errors.noTenant, true)}
              type="number"
              inputMode="numeric"
              min="1"
              value={values.noTenant}
              onChange={(event) => updateField("noTenant", event.target.value)}
            />
          </Field>
        </div>

        <div className="grid gap-2.5 sm:grid-cols-2">
          <Field
            id="post-rent"
            label="Monthly Rent (₱)"
            required
            error={errors.monthlyRent}
          >
            <input
              {...controlProps("post-rent", errors.monthlyRent, true)}
              type="number"
              inputMode="numeric"
              min="0"
              value={values.monthlyRent}
              onChange={(event) =>
                updateField("monthlyRent", event.target.value)
              }
              placeholder="e.g., 3500"
            />
          </Field>

          <Field
            id="post-dues"
            label="Association Dues (₱)"
            optional
            error={errors.assocDues}
          >
            <input
              {...controlProps("post-dues", errors.assocDues)}
              type="number"
              inputMode="numeric"
              min="0"
              value={values.assocDues}
              onChange={(event) => updateField("assocDues", event.target.value)}
            />
          </Field>

          <Field
            id="post-advance"
            label="Advance Payment (Months)"
            required
            error={errors.advanceMonths}
          >
            <input
              {...controlProps("post-advance", errors.advanceMonths, true)}
              type="number"
              inputMode="numeric"
              min="0"
              value={values.advanceMonths}
              onChange={(event) =>
                updateField("advanceMonths", event.target.value)
              }
            />
          </Field>

          <Field
            id="post-deposit"
            label="Security Deposit (Months)"
            required
            error={errors.depositMonths}
          >
            <input
              {...controlProps("post-deposit", errors.depositMonths, true)}
              type="number"
              inputMode="numeric"
              min="0"
              value={values.depositMonths}
              onChange={(event) =>
                updateField("depositMonths", event.target.value)
              }
            />
          </Field>
        </div>

        <div className="grid grid-cols-2 gap-x-3 gap-y-1.5 pt-0.5">
          <CheckboxItem
            label="Water Included in Rent"
            checked={values.waterIncluded}
            onChange={(event) =>
              updateField("waterIncluded", event.target.checked)
            }
          />
          <CheckboxItem
            label="Electricity Included in Rent"
            checked={values.electricityIncluded}
            onChange={(event) =>
              updateField("electricityIncluded", event.target.checked)
            }
          />
          <CheckboxItem
            label="Wi-Fi Included in Rent"
            checked={values.wifiIncluded}
            onChange={(event) =>
              updateField("wifiIncluded", event.target.checked)
            }
          />
          <CheckboxItem
            label="Long-Term Stay Allowed"
            checked={values.isLongTerm}
            onChange={(event) =>
              updateField("isLongTerm", event.target.checked)
            }
          />
        </div>

        <Field id="post-description" label="Description" optional>
          <textarea
            {...controlProps("post-description", "")}
            rows={3}
            maxLength={MAX_DESCRIPTION_LENGTH}
            value={values.description}
            onChange={(event) => updateField("description", event.target.value)}
            placeholder="Describe ventilation, bed setup, study area, flood-free access, etc."
            className={`${fieldClass(false)} h-auto resize-none py-2`}
          />
          <p className="ml-auto font-manrope text-[11px] text-[#8A7C76]">
            {values.description.length}/{MAX_DESCRIPTION_LENGTH}
          </p>
        </Field>
      </section>

      {/* Column 3 (Right) — 4. Room Photos & Bottom-Right Submit */}
      <section
        aria-labelledby="post-section-photos"
        className={`${cardPanelClass} justify-between gap-3`}
      >
        <div className="flex min-h-0 flex-1 flex-col gap-2.5">
          <h3 id="post-section-photos" className={sectionTitleClass}>
            4. Room Photos
          </h3>

          {photoNote && (
            <p className="rounded-xl border border-[#D3AF85]/50 bg-[#FFF9E8] p-2.5 font-manrope text-xs leading-4.5 text-[#8E5915]">
              {photoNote}
            </p>
          )}

          <PhotoUploader
            inputId="post-photos"
            photos={photos}
            onChange={handlePhotosChange}
            error={errors.photos}
            fillHeight={fitViewport}
          />
        </div>

        <div className="shrink-0 border-t border-[#D3AF85]/35 pt-3">
          {hasErrors && (
            <p
              role="alert"
              className="mb-2 font-manrope text-xs font-semibold text-red-600"
            >
              Please refer to the highlighted fields and try again.
            </p>
          )}

          {submitError && (
            <p role="alert" className="mb-2 font-manrope text-xs text-red-600">
              {submitError}
            </p>
          )}

          <div className={`flex justify-end ${fitViewport ? "lg:pr-44" : ""}`}>
            <button
              type="submit"
              disabled={isSubmitting}
              className="inline-flex items-center justify-center gap-2 rounded-full border border-[#B8750D] bg-linear-to-b from-[#FFF0A6] via-[#F4B315] to-[#E59312] px-6 py-2.5 font-manrope text-sm font-bold text-[#1A141A] shadow-[0_2px_10px_rgba(229,147,18,0.28)] transition-all hover:brightness-105 active:brightness-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8E5915] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
            >
              {isSubmitting ? (
                <>
                  <LoaderCircle
                    size={16}
                    className="animate-spin"
                    aria-hidden="true"
                  />
                  {submittingLabel}
                </>
              ) : (
                submitLabel
              )}
            </button>
          </div>
        </div>
      </section>
    </form>
  );
}
