import { useEffect, useId, useRef } from "react";
import ButtonSpinner from "./ButtonSpinner";

function isPointerOutsideDialog(event, dialog) {
  const rect = dialog.getBoundingClientRect();
  return (
    event.clientX < rect.left ||
    event.clientX > rect.right ||
    event.clientY < rect.top ||
    event.clientY > rect.bottom
  );
}

const CONFIRM_STYLES = {
  primary:
    "border border-[#B8750D] bg-linear-to-b from-[#FFF0A6] via-[#F4B315] to-[#E59312] text-[#1A141A] hover:brightness-105 focus-visible:ring-[#8E5915]",
  danger:
    "bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-700",
};

/**
 * Shared top-layer confirmation dialog backed by native `<dialog>.showModal()`.
 * Shows a summary list of `items`, an "Edit" pill button, and a primary confirm pill.
 */
export default function ConfirmDialog({
  open,
  title,
  subtitle,
  icon,
  iconTone = "primary",
  items = [],
  confirmLabel = "Submit",
  submittingLabel = "Submitting...",
  confirmVariant = "primary",
  isSubmitting = false,
  onEdit,
  onConfirm,
}) {
  const titleId = useId();
  const dialogRef = useRef(null);
  const editButtonRef = useRef(null);
  const pressedOutsideRef = useRef(false);

  useEffect(() => {
    const dialog = dialogRef.current;
    if (!dialog) return;

    if (open && !dialog.open) {
      dialog.showModal();
      editButtonRef.current?.focus();
    } else if (!open && dialog.open) {
      dialog.close();
    }
  }, [open]);

  const iconBadgeClass =
    iconTone === "danger"
      ? "bg-red-100 text-red-700"
      : "bg-[#FFF3D0] text-[#8E5915]";

  return (
    <dialog
      ref={dialogRef}
      aria-labelledby={titleId}
      {...{ closedby: isSubmitting ? "none" : "any" }}
      onCancel={(event) => {
        if (isSubmitting) event.preventDefault();
      }}
      onClose={() => {
        if (open && !isSubmitting) onEdit();
      }}
      onPointerDown={(event) => {
        if (!dialogRef.current || isSubmitting) return;
        pressedOutsideRef.current = isPointerOutsideDialog(
          event,
          dialogRef.current,
        );
      }}
      onPointerUp={(event) => {
        if (
          !dialogRef.current ||
          isSubmitting ||
          "closedBy" in HTMLDialogElement.prototype
        ) {
          return;
        }
        if (
          pressedOutsideRef.current &&
          isPointerOutsideDialog(event, dialogRef.current)
        ) {
          onEdit();
        }
        pressedOutsideRef.current = false;
      }}
      className="m-auto w-[calc(100vw-2rem)] max-w-md rounded-2xl border border-[#D3AF85]/60 bg-[#FFFDF7] p-6 text-[#1A141A] shadow-[0_20px_50px_rgba(42,26,14,0.28)] backdrop:bg-black/50"
    >
      <div className="flex items-center gap-2.5">
        {icon && (
          <span
            className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full ${iconBadgeClass}`}
          >
            {icon}
          </span>
        )}
        <h1
          id={titleId}
          className="font-barlow text-xl font-extrabold text-[#2B1B0E]"
        >
          {title}
        </h1>
      </div>

      {subtitle && (
        <p className="mt-2 font-manrope text-sm leading-5 text-[#5A5248]">
          {subtitle}
        </p>
      )}

      <dl className="mt-4 space-y-2.5 rounded-xl border border-[#D3AF85]/45 bg-[#FFF6DE] p-4 font-manrope text-sm">
        {items.map((item, idx) => (
          <div
            key={item.label}
            className={
              idx > 0 ? "border-t border-[#D3AF85]/35 pt-2.5" : undefined
            }
          >
            <dt className="text-xs font-bold uppercase tracking-wide text-[#8E5915]">
              {item.label}
            </dt>
            <dd
              className={`mt-0.5 whitespace-pre-wrap wrap-break-word ${
                item.bold
                  ? "font-bold text-[#2B1B0E]"
                  : "font-medium text-[#1A141A]"
              }`}
            >
              {item.value}
            </dd>
          </div>
        ))}
      </dl>

      <div className="mt-5 flex items-center justify-end gap-3">
        <button
          ref={editButtonRef}
          type="button"
          autoFocus
          disabled={isSubmitting}
          onClick={onEdit}
          className="rounded-full border border-[#D3AF85] bg-[#FFFDF7] px-5 py-2.5 font-manrope text-sm font-bold text-[#2B1B0E] transition-colors hover:bg-[#FFF3D0] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8E5915] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
        >
          Edit
        </button>

        <button
          type="button"
          disabled={isSubmitting}
          onClick={onConfirm}
          className={`inline-flex items-center justify-center gap-2 rounded-full px-6 py-2.5 font-manrope text-sm font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 ${
            CONFIRM_STYLES[confirmVariant] ?? CONFIRM_STYLES.primary
          }`}
        >
          {isSubmitting ? (
            <>
              <ButtonSpinner />
              {submittingLabel}
            </>
          ) : (
            confirmLabel
          )}
        </button>
      </div>
    </dialog>
  );
}
