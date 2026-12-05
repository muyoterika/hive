import { useState } from "react";
import { CheckCircle2, Star, Upload } from "lucide-react";
import ConfirmDialog from "./ConfirmDialog";
import HiveButton from "./HiveButton";
import { submitReview } from "../services/mockApi";
import { REVIEW_RATING_OPTIONS, RESIDENCY_OPTIONS } from "../data/lookups";
import { validateUploadFile } from "../utils/fileValidation";
import { playButtonSound } from "../utils/buttonSound";

const MAX_COMMENT_LENGTH = 500;

const labelClass = "font-manrope text-sm font-semibold text-[#423738]";

const fieldClass = (hasError) =>
  `h-11 w-full rounded-xl border bg-white px-3 font-manrope text-sm text-[#1A141A] outline-none transition-colors ${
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

// onSubmitted({ rating, tenantStatus, comment }) is called when the form is
// valid. BACKEND PLACEHOLDER: this is where the review (with the proof file)
// will be sent to the server later.
export default function ReviewForm({
  listingId,
  listingTitle = "This listing",
  onSubmitted,
}) {
  const [rating, setRating] = useState("");
  const [residency, setResidency] = useState("");
  const [proofFile, setProofFile] = useState(null);
  const [comment, setComment] = useState("");
  const [errors, setErrors] = useState({});
  const [success, setSuccess] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState("");
  const [confirmOpen, setConfirmOpen] = useState(false);
  // changing this key empties the file input after a successful submit
  const [fileInputKey, setFileInputKey] = useState(0);

  function handleOpenConfirm(event) {
    event.preventDefault();
    if (isSubmitting) return;
    playButtonSound();
    setSuccess(false);
    setSubmitError("");

    const nextErrors = {};

    if (!rating) nextErrors.rating = "Please choose a rating.";
    if (!residency) {
      nextErrors.residency = "Please choose your residency status.";
    }

    const fileError = validateUploadFile(
      proofFile,
      "Please upload your proof of tenancy.",
    );
    if (fileError) nextErrors.proof = fileError;

    if (!comment.trim()) {
      nextErrors.comment = "Please share a short comment about your stay.";
    }

    setErrors(nextErrors);
    if (Object.keys(nextErrors).length > 0) return;

    setConfirmOpen(true);
  }

  function handleEditReview() {
    if (isSubmitting) return;
    playButtonSound();
    setConfirmOpen(false);
  }

  async function handleConfirmSubmit() {
    if (isSubmitting) return;
    playButtonSound();
    setSubmitError("");

    const review = {
      rating: Number(rating),
      tenantStatus: residency,
      comment: comment.trim(),
    };

    setIsSubmitting(true);

    try {
      // BACKEND PLACEHOLDER: submitReview (services/mockApi.js) uploads
      // nothing yet. The real one should THROW an Error when it fails.
      await submitReview({ listingId, ...review, proofFile });

      onSubmitted(review);

      setRating("");
      setResidency("");
      setProofFile(null);
      setComment("");
      setFileInputKey((key) => key + 1);
      setConfirmOpen(false);
      setSuccess(true);
    } catch {
      setConfirmOpen(false);
      setSubmitError("We couldn't submit your review. Please try again.");
    } finally {
      setIsSubmitting(false);
    }
  }

  const ratingLabel =
    REVIEW_RATING_OPTIONS.find((opt) => String(opt.value) === String(rating))
      ?.label ?? rating;
  const residencyLabel =
    RESIDENCY_OPTIONS.find((opt) => opt.value === residency)?.label ??
    residency;

  return (
    <>
      <form
        onSubmit={handleOpenConfirm}
        noValidate
        className="flex flex-col gap-4"
      >
      <div className="grid gap-4 sm:grid-cols-2">
        <div className="flex flex-col gap-1.5">
          <label htmlFor="review-rating" className={labelClass}>
            Rating
          </label>
          <select
            id="review-rating"
            value={rating}
            onChange={(event) => {
              setRating(event.target.value);
              setErrors((previous) => ({ ...previous, rating: "" }));
            }}
            aria-invalid={Boolean(errors.rating)}
            aria-describedby={errors.rating ? "review-rating-error" : undefined}
            className={fieldClass(errors.rating)}
          >
            <option value="" disabled>
              Select a rating
            </option>
            {REVIEW_RATING_OPTIONS.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </select>
          <ErrorText id="review-rating-error">{errors.rating}</ErrorText>
        </div>

        <div className="flex flex-col gap-1.5">
          <label htmlFor="review-residency" className={labelClass}>
            Your Residency Status
          </label>
          <select
            id="review-residency"
            value={residency}
            onChange={(event) => {
              setResidency(event.target.value);
              setErrors((previous) => ({ ...previous, residency: "" }));
            }}
            aria-invalid={Boolean(errors.residency)}
            aria-describedby={
              errors.residency ? "review-residency-error" : undefined
            }
            className={fieldClass(errors.residency)}
          >
            <option value="" disabled>
              Select your status
            </option>
            {RESIDENCY_OPTIONS.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </select>
          <ErrorText id="review-residency-error">{errors.residency}</ErrorText>
        </div>
      </div>

      {/* Proof of tenancy */}
      <div className="flex flex-col gap-1.5">
        <span id="review-proof-label" className={labelClass}>
          Proof of Tenancy (required: photo of receipt, lease, or utility bill)
        </span>

        <label
          htmlFor="review-proof"
          className={`flex min-h-24 cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed bg-white px-4 py-4 text-center transition hover:border-[#E59312] hover:bg-[#FFF9E8] focus-within:ring-2 focus-within:ring-[#F4B315]/60 ${
            errors.proof ? "border-red-500" : "border-[#D3AF85]"
          }`}
        >
          <Upload size={20} aria-hidden="true" className="text-[#E59312]" />
          <span className="mt-1 font-manrope text-sm font-bold text-[#8E5915]">
            Upload PNG, JPG, JPEG, or PDF
          </span>
          <span className="mt-0.5 font-manrope text-xs text-[#8A7C76]">
            Maximum file size: 5 MB
          </span>

          {proofFile && (
            <span className="mt-2 max-w-full break-all font-manrope text-xs font-semibold text-[#423738]">
              Selected: {proofFile.name}
            </span>
          )}

          <input
            key={fileInputKey}
            id="review-proof"
            type="file"
            accept="image/png,image/jpeg,application/pdf"
            aria-labelledby="review-proof-label"
            aria-invalid={Boolean(errors.proof)}
            aria-describedby={errors.proof ? "review-proof-error" : undefined}
            className="sr-only"
            onChange={(event) => {
              setProofFile(event.target.files?.[0] || null);
              setErrors((previous) => ({ ...previous, proof: "" }));
            }}
          />
        </label>

        <ErrorText id="review-proof-error">{errors.proof}</ErrorText>
      </div>

      {/* Comment */}
      <div className="flex flex-col gap-1.5">
        <label htmlFor="review-comment" className={labelClass}>
          Comment
        </label>
        <textarea
          id="review-comment"
          rows={4}
          maxLength={MAX_COMMENT_LENGTH}
          value={comment}
          onChange={(event) => {
            setComment(event.target.value);
            setErrors((previous) => ({ ...previous, comment: "" }));
          }}
          placeholder="Share your experience with the unit, landlord, or neighborhood..."
          aria-invalid={Boolean(errors.comment)}
          aria-describedby={errors.comment ? "review-comment-error" : undefined}
          className={`${fieldClass(errors.comment)} h-auto resize-y py-2.5 placeholder:text-[#B5A69A]`}
        />
        <div className="flex items-start justify-between gap-3">
          <ErrorText id="review-comment-error">{errors.comment}</ErrorText>
          <p className="ml-auto font-manrope text-xs text-[#8A7C76]">
            {comment.length}/{MAX_COMMENT_LENGTH}
          </p>
        </div>
      </div>

      <HiveButton type="submit" marginTop={false} disabled={isSubmitting}>
        Submit Review for Verification
      </HiveButton>

      {submitError && (
        <p role="alert" className="font-manrope text-xs text-red-600">
          {submitError}
        </p>
      )}

      {success && (
        <p
          role="status"
          className="flex items-start gap-2 rounded-xl border border-[#4BB543]/40 bg-[#4BB543]/10 p-3 font-manrope text-xs leading-5 text-[#1F6B1A]"
        >
          <CheckCircle2
            size={16}
            aria-hidden="true"
            className="mt-0.5 shrink-0"
          />
          <span>
            <span className="font-bold">Review Submitted:</span> Thank you! Your
            review and proof of tenancy are now queued for administrator
            verification.
          </span>
        </p>
      )}
    </form>

    <ConfirmDialog
      open={confirmOpen}
      title="Confirm Review Submission"
      subtitle="Please review your tenant review and proof of tenancy below before submitting for verification."
      icon={<Star size={18} aria-hidden="true" />}
      iconTone="primary"
      confirmVariant="primary"
      isSubmitting={isSubmitting}
      onEdit={handleEditReview}
      onConfirm={handleConfirmSubmit}
      items={[
        { label: "Listing Name", value: listingTitle, bold: true },
        { label: "Rating", value: ratingLabel },
        { label: "Residency Status", value: residencyLabel },
        {
          label: "Proof of Tenancy",
          value: proofFile?.name || "None uploaded",
        },
        { label: "Comment", value: comment.trim() },
      ]}
    />
  </>
  );
}
