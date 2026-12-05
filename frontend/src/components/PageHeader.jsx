// Reusable page title block used at the top of app pages.
export default function PageHeader({
  title,
  subtitle,
  actions,
  variant = "inline",
  className = "",
}) {
  const isBand = variant === "band";

  return (
    <header
      className={
        isBand
          ? `hive-hex-header-band w-full shrink-0 border-b border-[#3A2510]/12 px-4 py-4 sm:px-6 ${className}`
          : `mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between ${className}`
      }
    >
      <div
        className={
          isBand
            ? "flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            : "contents"
        }
      >
        <div className="min-w-0">
          <h1 className="font-barlow text-2xl font-extrabold leading-tight text-[#1A141A] sm:text-3xl">
            {title}
          </h1>

          {subtitle && (
            <p className="mt-0.5 font-manrope text-sm text-[#5A5248]">
              {subtitle}
            </p>
          )}
        </div>

        {actions && (
          <div className="flex shrink-0 flex-wrap gap-2">{actions}</div>
        )}
      </div>
    </header>
  );
}
