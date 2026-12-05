import Skeleton from "./Skeleton";

// loading placeholder for one MyListingCard
export default function MyListingCardSkeleton() {
  return (
    <div
      aria-hidden="true"
      className="flex w-full flex-col items-stretch justify-between overflow-hidden rounded-2xl border border-[#3A2510]/14 bg-[#FFFDF7] shadow-[0_6px_20px_rgba(66,55,56,0.06)] md:flex-row"
    >
      <Skeleton className="h-48 w-full shrink-0 rounded-none md:h-auto md:min-h-[185px] md:w-64 lg:w-68" />

      <div className="flex min-w-0 flex-1 flex-col justify-center gap-2.5 px-5 py-4.5 sm:px-6 sm:py-5">
        <div className="flex gap-2">
          <Skeleton className="h-6 w-20 rounded-full" />
          <Skeleton className="h-4 w-48" />
        </div>
        <Skeleton className="h-6 w-3/4" />
        <Skeleton className="h-4 w-2/3" />
        <Skeleton className="h-6 w-40" />
        <Skeleton className="h-3 w-56" />
      </div>

      <div className="flex w-full shrink-0 flex-col justify-center gap-2 border-t border-[#3A2510]/10 bg-[#FFF9E8]/35 p-4 md:w-62 md:border-t-0 md:border-l md:p-5">
        <Skeleton className="h-10 w-full rounded-full" />
        <Skeleton className="h-10 w-full rounded-full" />
        <Skeleton className="h-10 w-full rounded-full" />
        <Skeleton className="h-10 w-full rounded-full" />
      </div>
    </div>
  );
}
