import { useEffect, useRef, useState } from "react";
import { ImagePlus, Star, X } from "lucide-react";
import Tag from "./Tag";
import { validatePhotoFile } from "../utils/fileValidation";

// Frontend limit only. Change this number if the team decides differently.
export const MAX_PHOTOS = 8;

const labelClass = "font-manrope text-sm font-semibold text-[#423738]";

// Photo picker with previews.
//   photos   - list of { id, file, url }; the first one is the cover photo
//   onChange - onChange(newList)
//   error    - "required" message from the form
//   inputId  - id of the file input (the form focuses it on errors)
export default function PhotoUploader({
  photos,
  onChange,
  error,
  inputId,
  fillHeight = false,
}) {
  const [rejected, setRejected] = useState([]);
  const nextId = useRef(0);
  const photosRef = useRef(photos);

  // Remember the latest list so previews can be released when leaving.
  useEffect(() => {
    photosRef.current = photos;
  }, [photos]);

  useEffect(() => {
    return () => {
      photosRef.current.forEach((photo) => URL.revokeObjectURL(photo.url));
    };
  }, []);

  const atLimit = photos.length >= MAX_PHOTOS;

  function handleChange(event) {
    const files = Array.from(event.target.files || []);
    // Empty the input so the same file can be chosen again later.
    event.target.value = "";

    const messages = [];
    const accepted = [];
    const room = MAX_PHOTOS - photos.length;
    let skippedForLimit = 0;

    files.forEach((file) => {
      const message = validatePhotoFile(file);

      if (message) {
        messages.push(message);
      } else if (accepted.length >= room) {
        skippedForLimit += 1;
      } else {
        nextId.current += 1;
        accepted.push({
          id: nextId.current,
          file,
          url: URL.createObjectURL(file),
        });
      }
    });

    if (skippedForLimit > 0) {
      messages.push(
        `Only ${MAX_PHOTOS} photos are allowed. ${skippedForLimit} extra ${
          skippedForLimit === 1 ? "photo was" : "photos were"
        } not added.`,
      );
    }

    setRejected(messages);
    if (accepted.length > 0) onChange([...photos, ...accepted]);
  }

  function handleRemove(photo) {
    URL.revokeObjectURL(photo.url);
    setRejected([]);
    onChange(photos.filter((item) => item.id !== photo.id));
  }

  function handleMakeCover(photo) {
    onChange([photo, ...photos.filter((item) => item.id !== photo.id)]);
  }

  return (
    <div
      className={`flex flex-col gap-1.5 ${fillHeight ? "min-h-0 flex-1" : ""}`}
    >
      <span id={`${inputId}-label`} className={labelClass}>
        Upload Room Photos <span aria-hidden="true">*</span>
      </span>
      <p className="font-manrope text-xs text-[#8A7C76]">
        The first photo becomes the primary cover photo. Up to {MAX_PHOTOS}{" "}
        photos.
      </p>

      <label
        htmlFor={inputId}
        className={`flex flex-col items-center justify-center rounded-xl border-2 border-dashed bg-white px-4 py-4 text-center transition focus-within:ring-2 focus-within:ring-[#F4B315]/60 ${
          fillHeight
            ? photos.length > 0
              ? "min-h-24 shrink-0"
              : "min-h-40 flex-1"
            : "min-h-28 py-5"
        } ${
          atLimit
            ? "cursor-not-allowed opacity-60"
            : "cursor-pointer hover:border-[#E59312] hover:bg-[#FFF9E8]"
        } ${error ? "border-red-500" : "border-[#D3AF85]"}`}
      >
        <ImagePlus size={22} aria-hidden="true" className="text-[#E59312]" />
        <span className="mt-1 font-manrope text-sm font-bold text-[#8E5915]">
          {atLimit
            ? "Photo limit reached"
            : "Choose JPG, PNG, or WEBP photos to upload"}
        </span>
        <span className="my-0.5 font-manrope text-xs text-[#8A7C76]">
          Maximum file size per photo: 5MB
        </span>
        <span className="mt-0.5 font-manrope text-xs text-[#8A7C76]">
          {photos.length} of {MAX_PHOTOS} selected
        </span>

        <input
          id={inputId}
          type="file"
          multiple
          accept="image/jpeg,image/png,image/webp"
          disabled={atLimit}
          aria-labelledby={`${inputId}-label`}
          aria-invalid={Boolean(error)}
          aria-describedby={error ? `${inputId}-error` : undefined}
          className="sr-only"
          onChange={handleChange}
        />
      </label>

      {error && (
        <p
          id={`${inputId}-error`}
          role="alert"
          className="font-manrope text-xs text-red-600"
        >
          {error}
        </p>
      )}

      {rejected.length > 0 && (
        <ul
          role="alert"
          className="list-disc space-y-0.5 pl-5 font-manrope text-xs text-red-600"
        >
          {rejected.map((message) => (
            <li key={message} className="wrap-break-word">
              {message}
            </li>
          ))}
        </ul>
      )}

      {photos.length > 0 && (
        <ul
          aria-label="Selected photos"
          className={`mt-1 grid grid-cols-2 gap-2.5 sm:grid-cols-3 ${
            fillHeight
              ? "min-h-0 flex-1 overflow-y-auto overscroll-contain pr-1 [scrollbar-gutter:stable]"
              : "lg:grid-cols-4"
          }`}
        >
          {photos.map((photo, index) => (
            <li
              key={photo.id}
              className="flex min-w-0 flex-col overflow-hidden rounded-xl border border-[#D3AF85]/40 bg-white"
            >
              <div className="relative">
                <img
                  src={photo.url}
                  alt={`Preview of ${photo.file.name}`}
                  className="aspect-4/3 w-full object-cover"
                />
                {index === 0 && (
                  <span className="absolute left-1.5 top-1.5">
                    <Tag tone="honey">Cover</Tag>
                  </span>
                )}
                <button
                  type="button"
                  onClick={() => handleRemove(photo)}
                  aria-label={`Remove ${photo.file.name}`}
                  className="absolute right-1.5 top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-[#1A141A]/70 text-white transition-colors hover:bg-red-600"
                >
                  <X size={14} aria-hidden="true" />
                </button>
              </div>

              <div className="flex flex-1 flex-col gap-1 p-2">
                <p className="truncate font-manrope text-xs text-[#423738]">
                  {photo.file.name}
                </p>
                {index > 0 && (
                  <button
                    type="button"
                    onClick={() => handleMakeCover(photo)}
                    className="inline-flex items-center gap-1 self-start font-manrope text-xs font-bold text-[#8E5915] hover:text-[#E59312] hover:underline"
                  >
                    <Star size={12} aria-hidden="true" />
                    Make cover
                  </button>
                )}
              </div>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
