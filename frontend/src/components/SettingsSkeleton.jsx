import Skeleton from "./Skeleton";

// loading placeholder for the Settings card
export default function SettingsSkeleton() {
  return (
    <div
      role="status"
      aria-busy="true"
      className="flex w-full flex-col gap-6 rounded-2xl border border-[#3A2510]/14 bg-[#FFFDF7] p-5 shadow-[0_10px_28px_rgba(66,55,56,0.08)] sm:p-7 lg:grid lg:grid-cols-[0.9fr_1.2fr] lg:items-stretch lg:gap-8 lg:px-9 lg:py-7"
    >
      <span className="sr-only">Loading your account settings...</span>

      <div aria-hidden="true" className="flex flex-col justify-between gap-4">
        <div>
          <Skeleton className="h-8 w-52" />
          <div className="mt-3 flex gap-2">
            <Skeleton className="h-6 w-16 rounded-full" />
            <Skeleton className="h-6 w-24 rounded-full" />
          </div>
          <Skeleton className="mt-4 h-18 w-full rounded-xl" />
        </div>

        <div className="flex flex-col gap-3 border-t border-[#D3AF85]/35 pt-4">
          {[1, 2, 3].map((field) => (
            <div key={field} className="flex flex-col gap-1.5">
              <Skeleton className="h-4 w-28" />
              <Skeleton className="h-10 w-full rounded-xl" />
            </div>
          ))}
        </div>
      </div>

      <div
        aria-hidden="true"
        className="flex flex-col justify-between gap-5 border-t border-[#D3AF85]/35 pt-5 lg:border-t-0 lg:border-l lg:pl-8 lg:pt-0"
      >
        <div className="flex flex-col gap-4">
          <Skeleton className="h-7 w-40" />
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div className="flex flex-col gap-1.5">
              <Skeleton className="h-4 w-24" />
              <Skeleton className="h-10.5 w-full rounded-xl" />
            </div>
            <div className="flex flex-col gap-1.5">
              <Skeleton className="h-4 w-24" />
              <Skeleton className="h-10.5 w-full rounded-xl" />
            </div>
          </div>
          <div className="flex flex-col gap-1.5">
            <Skeleton className="h-4 w-16" />
            <Skeleton className="h-10.5 w-full rounded-xl" />
          </div>
        </div>

        <div className="flex flex-col gap-3 border-t border-[#D3AF85]/35 pt-4 sm:flex-row sm:justify-end sm:gap-3.5">
          <Skeleton className="h-11 w-full rounded-full sm:w-40" />
          <Skeleton className="h-11 w-full rounded-full sm:w-36" />
        </div>
      </div>
    </div>
  );
}
