import { useState } from "react";
import { Eye, EyeOff } from "lucide-react";

export default function AuthInput({
  label,
  name,
  type = "text",
  placeholder,
  autoComplete,
  error,
  value,
  onChange,
  compact = false,
}) {
  const [showPassword, setShowPassword] = useState(false);

  const isPassword = type === "password";

  return (
    <div
      className={`flex min-w-0 flex-col ${compact ? "gap-1" : "gap-1.5"}`}
    >
      <label
        htmlFor={name}
        className={`font-manrope ${
          compact
            ? "text-sm font-medium text-stone-800"
            : "text-sm font-semibold text-[#423738]"
        }`}
      >
        {label}
      </label>

      <div className="relative w-full">
        <input
          id={name}
          name={name}
          type={isPassword && showPassword ? "text" : type}
          placeholder={placeholder}
          autoComplete={autoComplete}
          required
          aria-invalid={Boolean(error)}
          aria-describedby={error ? `${name}-error` : undefined}
          value={value}
          onChange={onChange}
          className={`font-manrope w-full rounded-xl border bg-[#FFFDF7] px-3.5 text-[#1A141A] caret-[#F4B315] outline-none transition-all duration-200 placeholder:text-[#B5A69A] ${
            compact ? "py-2.5 text-sm sm:text-base" : "h-11 text-sm"
          } ${
            error
              ? "border-red-500 ring-2 ring-red-500/20 ring-offset-1"
              : "border-[#D3AF85]/50 focus:border-[#F4B315]"
          } ${isPassword ? "pr-11" : ""}`}
        />

        {isPassword && (
          <button
            type="button"
            onClick={() => setShowPassword(!showPassword)}
            aria-label={showPassword ? "Hide password" : "Show password"}
            className="absolute right-3 top-1/2 -translate-y-1/2 text-[#423738] transition hover:text-[#8E5915]"
          >
            {showPassword ? (
              <EyeOff size={compact ? 19 : 20} strokeWidth={2} />
            ) : (
              <Eye size={compact ? 19 : 20} strokeWidth={2} />
            )}
          </button>
        )}
      </div>

      {error && (
        <p
          id={`${name}-error`}
          role="alert"
          className="font-manrope text-xs text-red-600"
        >
          {error}
        </p>
      )}
    </div>
  );
}
