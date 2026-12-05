import { useState } from "react";
import { Link } from "react-router-dom";
import AuthLayout from "../../components/AuthLayout";
import AuthInput from "../../components/AuthInput";
import HiveButton from "../../components/HiveButton";
import { playButtonSound } from "../../utils/buttonSound";
import { signupRequest } from "../../services/mockApi";
import TermsModal from "../../components/TermsModal";
import TurnstileWidget from "../../components/TurnstileWidget";
import { Upload, LoaderCircle } from "lucide-react";

export default function Signup() {
  const [accountType, setAccountType] = useState("");
  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [idFile, setIdFile] = useState(null);
  const [corFile, setCorFile] = useState(null);
  const [errors, setErrors] = useState({});
  const [showSuccess, setShowSuccess] = useState(false);
  const [showTerms, setShowTerms] = useState(false);
  const [turnstileToken, setTurnstileToken] = useState("");
  const [turnstileError, setTurnstileError] = useState("");
  const [isLoading, setIsLoading] = useState(false);
  const [signupError, setSignupError] = useState("");

  const livePasswordMismatch =
    confirmPassword.length > 0 && password !== confirmPassword;
  const confirmPasswordError = livePasswordMismatch
    ? "Passwords do not match."
    : errors.confirm_password;

  function handleAccountTypeChange(event) {
    const selectedType = event.target.value;

    setAccountType(selectedType);

    if (selectedType === "seeker") {
      setIdFile(null);
      setErrors((previousErrors) => ({
        ...previousErrors,
        valid_id_type: "",
        valid_id_file: "",
      }));
    }

    if (selectedType === "keeper") {
      setCorFile(null);
      setErrors((previousErrors) => ({
        ...previousErrors,
        cor_file: "",
      }));
    }
  }

  async function handleSignup(event) {
    event.preventDefault();
    if (isLoading) return;
    playButtonSound();
    setSignupError("");

    const formData = new FormData(event.currentTarget);

    const getValue = (name) => String(formData.get(name) || "").trim();

    const firstName = getValue("first_name");
    const lastName = getValue("last_name");
    const username = getValue("username");
    const email = getValue("email");
    const contactNumber = getValue("contact_no");
    const contactNo = `+63${contactNumber}`;
    const sex = getValue("sex");
    const validIdType = getValue("valid_id_type");
    const termsAccepted = getValue("terms_accepted");

    const newErrors = {};

    if (!termsAccepted) {
      newErrors.terms_accepted =
        "Please agree to the Terms & Conditions and Data Privacy Policy.";
    }

    if (!turnstileToken) {
      newErrors.turnstile = "Please complete the security verification.";
    }

    if (!accountType) {
      newErrors.account_type = "Please choose an account type.";
    }

    if (!firstName) {
      newErrors.first_name = "Please enter your first name.";
    }

    if (!lastName) {
      newErrors.last_name = "Please enter your last name.";
    }

    if (!username) {
      newErrors.username = "Please enter a username.";
    } else if (username.length < 3) {
      newErrors.username = "Username must be at least 3 characters.";
    }

    if (!email) {
      newErrors.email = "Please enter a valid email address.";
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      newErrors.email = "Please enter a valid email address.";
    }

    if (!contactNumber) {
      newErrors.contact_no = "Please enter your contact number.";
    } else if (!/^9\d{9}$/.test(contactNumber)) {
      newErrors.contact_no = "Please enter a valid Philippine mobile number.";
    }

    if (!sex) {
      newErrors.sex = "Please choose your sex.";
    }

    if (!password.trim()) {
      newErrors.password = "Please enter a password.";
    } else if (password.length < 8) {
      newErrors.password = "Password must be at least 8 characters.";
    }

    if (!confirmPassword) {
      newErrors.confirm_password = "Please confirm your password.";
    } else if (password !== confirmPassword) {
      newErrors.confirm_password = "Passwords do not match.";
    }

    if (accountType === "seeker") {
      if (!corFile) {
        newErrors.cor_file = "Please upload your COR or Student ID.";
      } else {
        const allowedTypes = ["image/png", "image/jpeg", "application/pdf"];

        if (!allowedTypes.includes(corFile.type)) {
          newErrors.cor_file =
            "Only PNG, JPG, JPEG, and PDF files are allowed.";
        } else if (corFile.size > 5 * 1024 * 1024) {
          newErrors.cor_file = "File size must not exceed 5 MB.";
        }
      }
    }

    if (accountType === "keeper") {
      if (!validIdType) {
        newErrors.valid_id_type = "Please select your valid ID type.";
      }

      if (!idFile) {
        newErrors.valid_id_file = "Please upload your valid ID.";
      } else {
        const allowedTypes = ["image/png", "image/jpeg", "application/pdf"];

        if (!allowedTypes.includes(idFile.type)) {
          newErrors.valid_id_file =
            "Only PNG, JPG, JPEG, and PDF files are allowed.";
        } else if (idFile.size > 5 * 1024 * 1024) {
          newErrors.valid_id_file = "File size must not exceed 5 MB.";
        }
      }
    }

    setErrors(newErrors);

    if (Object.keys(newErrors).length > 0) {
      return;
    }

    setIsLoading(true);

    try {
      // BACKEND PLACEHOLDER: signupRequest (services/mockApi.js) saves nothing
      // yet. The real one should THROW an Error (with a message such as
      // "That username is already taken.") when signup fails.
      await signupRequest({
        accountType,
        firstName,
        lastName,
        username,
        email,
        contactNo,
        sex,
        password,
        validIdType,
        document: accountType === "seeker" ? corFile : idFile,
      });

      setShowSuccess(true);
    } catch (error) {
      setSignupError(
        error.message ||
          "We couldn't create your account. Please check your connection and try again.",
      );
    } finally {
      setIsLoading(false);
    }
  }

  const selectClass = (hasError) =>
    `font-manrope w-full rounded-xl border bg-[#FFFCF5] px-3.5 py-2.5 text-sm sm:text-base text-[#423738] caret-[#F4B315] outline-none transition-all duration-200 ${
      hasError
        ? "border-red-500 ring-2 ring-red-500/20 ring-offset-1"
        : "border-[#D3AF85]/50 focus:border-[#F4B315] focus:ring-2 focus:ring-[#F4B315]/40 focus:ring-offset-1"
    }`;

  return (
    <>
      <AuthLayout
        title="Create a Hive Account"
        subtitle="Join our community. Your hive awaits!"
        isLogin={false}
        siteFooter={
          <div className="flex flex-wrap items-center justify-center gap-x-3 gap-y-2">
            <span className="font-semibold">© HIVE (2026)</span>

            <span aria-hidden="true">•</span>

            <a
              href="mailto:hive1N.pup@gmail.com"
              className="font-semibold transition-colors hover:text-[#E59312] hover:underline"
            >
              hive1N.pup@gmail.com
            </a>

            <span aria-hidden="true">•</span>

            <button
              type="button"
              onClick={() => setShowTerms(true)}
              className="font-semibold transition-colors hover:text-[#E59312] hover:underline"
            >
              Terms & Conditions and Data Privacy Policy
            </button>
          </div>
        }
      >
        <form
          onSubmit={handleSignup}
          noValidate
          className="flex flex-col gap-4"
        >
          {/* Logical 2-column paired registration fields */}
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            {/* Row 1 (Role): Account Type spanning both columns */}
            <div className="flex min-w-0 flex-col gap-1 sm:col-span-2">
              <label
                htmlFor="account_type"
                className="text-sm font-medium text-stone-800"
              >
                Account Type
              </label>

              <select
                id="account_type"
                name="account_type"
                required
                value={accountType}
                onChange={handleAccountTypeChange}
                aria-invalid={Boolean(errors.account_type)}
                className={selectClass(errors.account_type)}
              >
                <option value="" disabled>
                  Select account type
                </option>
                <option value="seeker">Seeker (Find dorms & roommates)</option>
                <option value="keeper">Keeper (Post & manage listings)</option>
              </select>

              {errors.account_type && (
                <p role="alert" className="text-xs text-red-600">
                  {errors.account_type}
                </p>
              )}
            </div>

            {/* Row 2 (Personal Info — Name): First Name (left) | Last Name (right) */}
            <AuthInput
              label="First Name"
              name="first_name"
              placeholder="First name"
              autoComplete="given-name"
              error={errors.first_name}
              compact
            />

            <AuthInput
              label="Last Name"
              name="last_name"
              placeholder="Last name"
              autoComplete="family-name"
              error={errors.last_name}
              compact
            />

            {/* Row 3 (Personal Info — Demographics & Contact): Sex (left) | Contact Number (right) */}
            <div className="flex min-w-0 flex-col gap-1">
              <label
                htmlFor="sex"
                className="text-sm font-medium text-stone-800"
              >
                Sex
              </label>

              <select
                id="sex"
                name="sex"
                required
                defaultValue=""
                aria-invalid={Boolean(errors.sex)}
                className={selectClass(errors.sex)}
              >
                <option value="" disabled>
                  Select your sex
                </option>
                <option value="Female">Female</option>
                <option value="Male">Male</option>
                <option value="Non-binary/Other">Non-binary/Other</option>
                <option value="Prefer not to say">Prefer not to say</option>
              </select>

              {errors.sex && (
                <p role="alert" className="text-xs text-red-600">
                  {errors.sex}
                </p>
              )}
            </div>

            <div className="flex min-w-0 flex-col gap-1">
              <label
                htmlFor="contact_no"
                className="text-sm font-medium text-stone-800"
              >
                Contact Number
              </label>

              <div className="flex w-full">
                {/* Fixed country code */}
                <div className="flex items-center rounded-l-xl border border-r-0 border-[#D3AF85]/50 bg-[#FFF3D0] px-3.5 py-2.5 font-manrope text-sm font-bold text-[#8E5915] sm:text-base">
                  +63
                </div>

                {/* Mobile number input */}
                <input
                  id="contact_no"
                  name="contact_no"
                  type="tel"
                  inputMode="numeric"
                  maxLength={10}
                  placeholder="9123456789"
                  autoComplete="tel-national"
                  aria-invalid={Boolean(errors.contact_no)}
                  onChange={(event) => {
                    event.target.value = event.target.value.replace(/\D/g, "");
                  }}
                  className={`font-manrope min-w-0 flex-1 rounded-r-xl border bg-[#FFFCF5] px-3.5 py-2.5 text-sm text-[#423738] caret-[#F4B315] outline-none transition-all duration-200 sm:text-base ${
                    errors.contact_no
                      ? "border-red-500 ring-2 ring-red-500/20 ring-offset-1"
                      : "border-[#D3AF85]/50 focus:border-[#F4B315] focus:ring-2 focus:ring-[#F4B315]/40 focus:ring-offset-1"
                  }`}
                />
              </div>

              {errors.contact_no && (
                <p role="alert" className="text-xs text-red-600">
                  {errors.contact_no}
                </p>
              )}
            </div>

            {/* Row 4 (Account Info — Identity): Username (left) | Email Address (right) */}
            <AuthInput
              label="Username"
              name="username"
              placeholder="Create a username"
              autoComplete="username"
              error={errors.username}
              compact
            />

            <AuthInput
              label="Email Address"
              name="email"
              type="email"
              placeholder="e.g., hive_user@gmail.com"
              autoComplete="email"
              error={errors.email}
              compact
            />

            {/* Row 5: Password (left) | Confirm Password (right) */}
            <AuthInput
              label="Password"
              name="password"
              type="password"
              placeholder="At least 8 characters"
              autoComplete="new-password"
              value={password}
              onChange={(event) => {
                setPassword(event.target.value);
                if (errors.password || errors.confirm_password) {
                  setErrors((previousErrors) => ({
                    ...previousErrors,
                    password: "",
                    confirm_password: "",
                  }));
                }
              }}
              error={errors.password}
              compact
            />

            <AuthInput
              label="Confirm Password"
              name="confirm_password"
              type="password"
              placeholder="Re-enter your password"
              autoComplete="new-password"
              value={confirmPassword}
              onChange={(event) => {
                setConfirmPassword(event.target.value);
                if (errors.confirm_password) {
                  setErrors((previousErrors) => ({
                    ...previousErrors,
                    confirm_password: "",
                  }));
                }
              }}
              error={confirmPasswordError}
              compact
            />
          </div>

          {/* Seeker Verification */}
          {accountType === "seeker" && (
            <div className="flex flex-col gap-3 rounded-xl border border-[#D3AF85]/50 bg-[#FFFCF5] p-4">
              <div>
                <h3 className="font-barlow text-base font-semibold text-[#8E5915]">
                  Seeker Verification
                </h3>
                <p className="font-manrope mt-0.5 text-xs text-[#8A7C76] sm:text-sm">
                  Please upload your Certificate of Registration (COR) or
                  Student ID to verify your student status.
                </p>
              </div>

              <div className="flex min-w-0 flex-col gap-1">
                <label
                  htmlFor="cor_file"
                  className="text-sm font-medium text-stone-800"
                >
                  Upload COR / Student ID
                </label>

                <label
                  htmlFor="cor_file"
                  className={`flex cursor-pointer items-center gap-2.5 rounded-xl border-2 border-dashed bg-white px-4 py-3 transition hover:border-[#E59312] hover:bg-[#FFF9E8] ${
                    errors.cor_file ? "border-red-500" : "border-[#D3AF85]"
                  }`}
                >
                  <Upload
                    size={18}
                    aria-hidden="true"
                    className="shrink-0 text-[#E59312]"
                  />
                  <span className="min-w-0 flex-1 truncate font-manrope text-sm font-medium text-[#8E5915]">
                    {corFile
                      ? corFile.name
                      : "Upload PNG, JPG, JPEG, or PDF (max 5 MB)"}
                  </span>
                </label>

                <input
                  id="cor_file"
                  name="cor_file"
                  type="file"
                  accept="image/png,image/jpeg,image/jpg,application/pdf"
                  required
                  className="hidden"
                  onChange={(event) => {
                    setCorFile(event.target.files?.[0] || null);
                    setErrors((previousErrors) => ({
                      ...previousErrors,
                      cor_file: "",
                    }));
                  }}
                />

                {errors.cor_file && (
                  <p role="alert" className="text-xs text-red-600">
                    {errors.cor_file}
                  </p>
                )}
              </div>

              <div className="rounded-xl border border-[#D3AF85]/50 bg-[#FFF9E8] px-3.5 py-2.5">
                <p className="font-manrope text-xs leading-snug text-[#8E5915] sm:text-sm">
                  <span className="font-bold">Reminder:</span> Your account will
                  be verified once your document is reviewed and approved.
                </p>
              </div>
            </div>
          )}

          {/* Keeper Verification: 2-column Valid ID Type + Upload Valid ID, Reminder underneath */}
          {accountType === "keeper" && (
            <div className="flex flex-col gap-3 rounded-xl border border-[#D3AF85]/50 bg-[#FFFCF5] p-4">
              <div>
                <h3 className="font-barlow text-base font-semibold text-[#8E5915]">
                  Keeper Verification
                </h3>
                <p className="font-manrope mt-0.5 text-xs text-[#8A7C76] sm:text-sm">
                  Please provide a valid ID to verify your Keeper account.
                  Maximum file size: 5MB.
                </p>
              </div>

              <div className="grid grid-cols-1 items-end gap-4 sm:grid-cols-2">
                {/* Valid ID Type dropdown */}
                <div className="flex min-w-0 flex-col gap-1">
                  <label
                    htmlFor="valid_id_type"
                    className="text-sm font-medium text-stone-800"
                  >
                    Valid ID Type
                  </label>

                  <select
                    id="valid_id_type"
                    name="valid_id_type"
                    required
                    defaultValue=""
                    aria-invalid={Boolean(errors.valid_id_type)}
                    className={selectClass(errors.valid_id_type)}
                  >
                    <option value="" disabled>
                      Select your valid ID
                    </option>
                    <option value="National ID">National ID</option>
                    <option value="Passport">Passport</option>
                    <option value="Driver's License">
                      Driver&apos;s License
                    </option>
                    <option value="UMID">UMID</option>
                    <option value="PhilHealth ID">PhilHealth ID</option>
                    <option value="SSS ID">SSS ID</option>
                    <option value="Voter's ID">Voter&apos;s ID</option>
                    <option value="Postal ID">Postal ID</option>
                  </select>

                  {errors.valid_id_type && (
                    <p role="alert" className="text-xs text-red-600">
                      {errors.valid_id_type}
                    </p>
                  )}
                </div>

                {/* Upload Valid ID file dropzone */}
                <div className="flex min-w-0 flex-col gap-1">
                  <label
                    htmlFor="valid_id_file"
                    className="text-sm font-medium text-stone-800"
                  >
                    Upload Valid ID
                  </label>

                  <label
                    htmlFor="valid_id_file"
                    className={`flex cursor-pointer items-center gap-2 rounded-xl border-2 border-dashed bg-white px-3.5 py-2.5 transition hover:border-[#E59312] hover:bg-[#FFF9E8] ${
                      errors.valid_id_file
                        ? "border-red-500"
                        : "border-[#D3AF85]"
                    }`}
                  >
                    <Upload
                      size={17}
                      aria-hidden="true"
                      className="shrink-0 text-[#E59312]"
                    />
                    <span
                      className={`min-w-0 flex-1 font-manrope text-sm font-medium text-[#8E5915] ${
                        idFile ? "truncate" : ""
                      }`}
                    >
                      {idFile
                        ? idFile.name
                        : "Upload PNG, JPG, JPEG, or PDF"}
                    </span>
                  </label>

                  <input
                    id="valid_id_file"
                    name="valid_id_file"
                    type="file"
                    accept="image/png,image/jpeg,image/jpg,application/pdf"
                    required
                    className="hidden"
                    onChange={(event) => {
                      setIdFile(event.target.files?.[0] || null);

                      setErrors((previousErrors) => ({
                        ...previousErrors,
                        valid_id_file: "",
                      }));
                    }}
                  />

                  {errors.valid_id_file && (
                    <p role="alert" className="text-xs text-red-600">
                      {errors.valid_id_file}
                    </p>
                  )}
                </div>
              </div>

              <div className="rounded-xl border border-[#D3AF85]/50 bg-[#FFF9E8] px-3.5 py-2.5">
                <p className="font-manrope text-xs leading-snug text-[#8E5915] sm:text-sm">
                  <span className="font-bold">Reminder:</span> Your account will
                  be verified once your document is reviewed and approved.
                </p>
              </div>
            </div>
          )}

          {/* Centered vertical submission stack: Terms -> Turnstile */}
          <div className="flex flex-col items-center gap-3 pt-1 text-center">
            {/* 1. Terms & Conditions Checkbox */}
            <div className="flex flex-col items-center gap-1">
              <div className="flex items-start justify-center gap-2.5">
                <input
                  id="terms_accepted"
                  type="checkbox"
                  name="terms_accepted"
                  value="yes"
                  required
                  className="mt-1 h-4 w-4 shrink-0 cursor-pointer accent-[#E59312]"
                  aria-invalid={Boolean(errors.terms_accepted)}
                />

                <div className="font-manrope text-sm leading-5 text-[#423738]">
                  <label htmlFor="terms_accepted">
                    I have read and agree to the{" "}
                  </label>
                  <button
                    type="button"
                    onClick={() => setShowTerms(true)}
                    className="font-bold text-[#8E5915] hover:text-[#E59312] hover:underline"
                  >
                    Terms & Conditions and Data Privacy Policy
                  </button>
                  .
                </div>
              </div>

              {errors.terms_accepted && (
                <p role="alert" className="text-xs text-red-600">
                  {errors.terms_accepted}
                </p>
              )}
            </div>

            {/* 2. Cloudflare Turnstile Widget */}
            <div className="flex w-full flex-col items-center gap-1">
              <TurnstileWidget
                size="normal"
                onTokenChange={(token) => {
                  setTurnstileToken(token);

                  if (token) {
                    setErrors((previousErrors) => ({
                      ...previousErrors,
                      turnstile: "",
                    }));
                  }
                }}
                onError={setTurnstileError}
              />

              {(errors.turnstile || turnstileError) && (
                <p
                  role="alert"
                  className="text-center text-xs font-medium text-red-600"
                >
                  {turnstileError || errors.turnstile}
                </p>
              )}
            </div>

            {signupError && (
              <p
                role="alert"
                className="text-center text-sm font-medium text-red-600"
              >
                {signupError}
              </p>
            )}
          </div>

          {/* 3. Sticky Submit Footer */}
          <div className="sticky bottom-0 z-10 mt-3 flex flex-col items-center gap-2.5 border-t border-amber-100 bg-white/95 py-3 backdrop-blur-sm">
            <div className="w-full max-w-sm">
              <HiveButton
                type="submit"
                raised
                marginTop={false}
                disabled={isLoading}
                className="h-auto! px-6 py-2.5 text-base font-semibold"
              >
                {isLoading ? (
                  <>
                    <LoaderCircle className="h-5 w-5 animate-spin" />
                    Creating account...
                  </>
                ) : (
                  "Create Account →"
                )}
              </HiveButton>
            </div>

            <p className="font-manrope text-sm text-[#423738]">
              Already have an account?{" "}
              <Link
                to="/"
                className="font-bold text-[#8E5915] underline hover:text-[#E59312]"
              >
                Log in here
              </Link>
            </p>
          </div>
        </form>
      </AuthLayout>

      {showTerms && <TermsModal onClose={() => setShowTerms(false)} />}

      {/* once account is successfully created */}
      {showSuccess && (
        <div
          className="fixed inset-0 z-100 flex items-center justify-center bg-[#1A141A]/60 px-5 py-8"
          role="dialog"
          aria-modal="true"
          aria-labelledby="success-title"
        >
          <div className="w-full max-w-md rounded-2xl border border-[#D3AF85]/50 bg-[#FFF9E8] p-7 text-center shadow-2xl sm:p-9">
            <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[#4BB543]/20">
              <span className="text-4xl font-bold text-[#4BB543]">✓</span>
            </div>

            <h2
              id="success-title"
              className="font-barlow mt-5 text-xl font-bold text-[#1A141A] sm:text-2xl"
            >
              Account successfully created!
            </h2>

            <p className="font-manrope mt-3 text-sm text-[#423738]">
              You may now log in.
            </p>

            <HiveButton
              as={Link}
              to="/"
              onClick={playButtonSound}
              fullWidth={false}
              marginTop={false}
              className="mt-6"
            >
              Log in here
              <span className="text-xl">→</span>
            </HiveButton>
          </div>
        </div>
      )}
    </>
  );
}
