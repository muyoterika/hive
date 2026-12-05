import Skeleton from "./Skeleton";

function CardShell({ children, className = "" }) {
  return (
    <div
      className={`rounded-2xl border border-[#D3AF85]/40 bg-[#FFFCF5] p-4 shadow-[0_8px_24px_rgba(66,55,56,0.08)] sm:p-5 ${className}`}
    >
      {children}
    </div>
  );
}

// loading placeholder for Room Details page
export default function RoomDetailsSkeleton() {
  return (
    <div
      role="status"
      aria-busy="true"
      className="flex flex-col lg:h-full lg:min-h-0 lg:overflow-hidden"
    >
      <span className="sr-only">Loading listing details...</span>

      <div aria-hidden="true" className="flex flex-col lg:h-full lg:min-h-0 lg:overflow-hidden">
        <div className="w-full shrink-0 border-b border-[#3A2510]/15 bg-[#FFF6DE] px-5 py-2.5 shadow-[0_2px_10px_rgba(58,37,16,0.06)] sm:px-7">
          <div className="flex items-center gap-3.5">
            <Skeleton className="h-9 w-44 rounded-full" />
            <Skeleton className="h-7 w-36" />
          </div>
        </div>

        <div className="px-5 pt-3.5 pb-20 sm:px-7 lg:min-h-0 lg:flex-1 lg:overflow-hidden lg:pb-4">
          <div className="grid w-full grid-cols-1 items-start gap-5 lg:grid-cols-[0.85fr_1.4fr_0.9fr]">
          {/* Section 1 — Left Main Card */}
          <CardShell className="p-3.5!">
            <Skeleton className="h-48 w-full rounded-xl sm:h-50" />
            <div className="mt-3.5 flex flex-col gap-2.5">
              <div className="flex flex-wrap gap-1.5">
                <Skeleton className="h-6 w-16 rounded-full" />
                <Skeleton className="h-6 w-24 rounded-full" />
                <Skeleton className="h-6 w-20 rounded-full" />
                <Skeleton className="h-6 w-28 rounded-full" />
              </div>
              <Skeleton className="h-7 w-3/4" />
              <Skeleton className="h-4 w-5/6" />
            </div>
          </CardShell>

          {/* Section 2 — Center Details & Reviews */}
          <div className="flex min-w-0 flex-col gap-6">
            <CardShell>
              <Skeleton className="h-6 w-40" />
              <Skeleton className="mt-3 h-4 w-full" />
              <Skeleton className="mt-2 h-4 w-5/6" />
              <div className="mt-5 flex flex-col gap-3">
                {[1, 2, 3, 4, 5].map((row) => (
                  <Skeleton key={row} className="h-4 w-full" />
                ))}
              </div>
              <div className="mt-5 flex flex-wrap gap-2">
                {[1, 2, 3, 4].map((chip) => (
                  <Skeleton key={chip} className="h-7 w-24 rounded-full" />
                ))}
              </div>
            </CardShell>

            <CardShell>
              <Skeleton className="h-6 w-36" />
              <Skeleton className="mt-4 h-32 w-full rounded-xl" />
              <Skeleton className="mt-4 h-20 w-full rounded-xl" />
            </CardShell>
          </div>

          {/* Section 3 — Right Price & Report */}
          <div className="flex min-w-0 flex-col gap-5">
            <CardShell>
              <Skeleton className="h-9 w-40" />
              <Skeleton className="mt-2 h-3 w-32" />
              <Skeleton className="mt-6 h-5 w-32" />
              <Skeleton className="mt-2 h-4 w-40" />
              <Skeleton className="mt-5 h-12 w-full rounded-xl" />
            </CardShell>

            <CardShell>
              <Skeleton className="h-5 w-36" />
              <Skeleton className="mt-3 h-11 w-full rounded-xl" />
            </CardShell>
          </div>
        </div>
        </div>
      </div>
    </div>
  );
}
