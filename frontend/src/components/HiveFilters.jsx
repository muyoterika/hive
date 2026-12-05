import HiveButton from "./HiveButton";
import { playButtonSound } from "../utils/buttonSound";
import {
  ALLOWED_LOCATIONS,
  LOCATION_GROUPS,
  HOUSING_TYPES,
  PURPOSES,
  PURPOSE_FILTER_LABELS,
  FURNISHING_OPTIONS,
  INCLUSION_OPTIONS,
  HOUSE_RULE_OPTIONS,
  RATING_OPTIONS,
} from "../data/lookups";

const labelClass = "font-manrope text-sm font-semibold text-[#423738]";

const fieldClass =
  "h-10 w-full rounded-xl border border-[#D3AF85]/50 bg-white px-3 font-manrope text-sm text-[#1A141A] outline-none transition-colors placeholder:text-[#B5A69A] focus:border-[#F4B315]";

function SelectField({ id, label, value, onChange, children }) {
  return (
    <div className="flex flex-col gap-1.5">
      <label htmlFor={id} className={labelClass}>
        {label}
      </label>
      <select
        id={id}
        value={value}
        onChange={(event) => onChange(event.target.value)}
        className={fieldClass}
      >
        {children}
      </select>
    </div>
  );
}

function CheckboxGroup({ legend, options, selected, onToggle }) {
  return (
    <fieldset className="min-w-0">
      <legend className={`${labelClass} mb-2`}>{legend}</legend>

      <div className="flex flex-col gap-2">
        {options.map((option) => (
          <label
            key={option}
            className="flex cursor-pointer items-center gap-2 font-manrope text-sm text-[#423738]"
          >
            <input
              type="checkbox"
              checked={selected.includes(option)}
              onChange={() => onToggle(option)}
              className="h-4 w-4 shrink-0 cursor-pointer accent-[#E59312]"
            />
            {option}
          </label>
        ))}
      </div>
    </fieldset>
  );
}

// The filter panel. It only DISPLAYS values: the page (HivesHub) keeps them.
//   values   - the current (not yet applied) filter values
//   onChange - onChange("purpose", "Sharer")
//   onToggle - onToggle("inclusions", "Aircon")
//   onApply / onReset - buttons
//   error    - message shown under the budget boxes
export default function HiveFilters({
  values,
  onChange,
  onToggle,
  onApply,
  onReset,
  error,
  embedded = false,
}) {
  function handleSubmit(event) {
    event.preventDefault();
    playButtonSound();
    onApply();
  }

  function handleReset() {
    playButtonSound();
    onReset();
  }

  return (
    <form
      onSubmit={handleSubmit}
      noValidate
      aria-label="Filter hives"
      className={
        embedded
          ? "flex h-full min-h-0 flex-col"
          : "flex flex-col rounded-2xl border border-[#D3AF85] bg-[#FFFCF5] shadow-[0_8px_24px_rgba(66,55,56,0.08)]"
      }
    >
      {!embedded && (
        <div className="sticky top-0 z-10 shrink-0 rounded-t-2xl border-b border-[#D3AF85] bg-[#FFF3D0] px-4 py-3 text-center">
          <h2 className="font-barlow text-xl font-bold text-[#70420F]">
            Filter Hives
          </h2>
        </div>
      )}

      <div
        className={
          embedded
            ? "flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto overscroll-contain p-4 [scrollbar-gutter:stable]"
            : "flex flex-col gap-4 p-4"
        }
      >

      <SelectField
        id="filter-location"
        label="Building / Street Location"
        value={values.location}
        onChange={(value) => onChange("location", value)}
      >
        <option value="">All Locations</option>
        {LOCATION_GROUPS.map((group) => (
          <optgroup key={group} label={group}>
            {ALLOWED_LOCATIONS.filter((place) => place.group === group).map(
              (place) => (
                <option key={place.name} value={place.name}>
                  {place.name}
                </option>
              ),
            )}
          </optgroup>
        ))}
      </SelectField>

      <SelectField
        id="filter-housing-type"
        label="Housing Type"
        value={values.housingType}
        onChange={(value) => onChange("housingType", value)}
      >
        <option value="">All Types</option>
        {HOUSING_TYPES.map((type) => (
          <option key={type} value={type}>
            {type}
          </option>
        ))}
      </SelectField>

      <SelectField
        id="filter-purpose"
        label="Listing Purpose"
        value={values.purpose}
        onChange={(value) => onChange("purpose", value)}
      >
        <option value="">Any (Lessor / Sharer)</option>
        {PURPOSES.map((purpose) => (
          <option key={purpose} value={purpose}>
            {PURPOSE_FILTER_LABELS[purpose]}
          </option>
        ))}
      </SelectField>

      <fieldset className="min-w-0">
        <legend className={`${labelClass} mb-1.5`}>Monthly Budget (₱)</legend>

        <div className="grid grid-cols-2 gap-2">
          <input
            type="number"
            inputMode="numeric"
            min="0"
            placeholder="Min"
            aria-label="Minimum monthly budget in pesos"
            aria-invalid={Boolean(error)}
            aria-describedby={error ? "filter-budget-error" : undefined}
            value={values.budgetMin}
            onChange={(event) => onChange("budgetMin", event.target.value)}
            className={fieldClass}
          />
          <input
            type="number"
            inputMode="numeric"
            min="0"
            placeholder="Max"
            aria-label="Maximum monthly budget in pesos"
            aria-invalid={Boolean(error)}
            aria-describedby={error ? "filter-budget-error" : undefined}
            value={values.budgetMax}
            onChange={(event) => onChange("budgetMax", event.target.value)}
            className={fieldClass}
          />
        </div>

        {error && (
          <p
            id="filter-budget-error"
            role="alert"
            className="mt-1.5 font-manrope text-xs text-red-600"
          >
            {error}
          </p>
        )}
      </fieldset>

      <SelectField
        id="filter-furnishing"
        label="Furnishing"
        value={values.furnishing}
        onChange={(value) => onChange("furnishing", value)}
      >
        <option value="">Any</option>
        {FURNISHING_OPTIONS.map((option) => (
          <option key={option} value={option}>
            {option}
          </option>
        ))}
      </SelectField>

      <SelectField
        id="filter-min-rating"
        label="Minimum Rating"
        value={values.minRating}
        onChange={(value) => onChange("minRating", value)}
      >
        <option value="">Any Rating</option>
        {RATING_OPTIONS.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </SelectField>

      <CheckboxGroup
        legend="Inclusions"
        options={INCLUSION_OPTIONS}
        selected={values.inclusions}
        onToggle={(option) => onToggle("inclusions", option)}
      />

      <CheckboxGroup
        legend="House Rules"
        options={HOUSE_RULE_OPTIONS}
        selected={values.houseRules}
        onToggle={(option) => onToggle("houseRules", option)}
      />
      </div>

      <div
        className={
          embedded
            ? "flex shrink-0 gap-2 border-t border-[#D3AF85]/50 bg-[#FFFCF5] px-4 py-3"
            : "flex gap-2 border-t border-[#D3AF85]/40 px-4 py-3"
        }
      >
        <HiveButton type="submit" marginTop={false}>
          Apply
        </HiveButton>

        <button
          type="button"
          onClick={handleReset}
          className="h-12 shrink-0 rounded-xl border border-[#D3AF85] px-5 font-manrope font-bold text-[#423738] transition-colors hover:bg-[#FFF3D0] hover:text-[#8E5915]"
        >
          Reset
        </button>
      </div>
    </form>
  );
}
