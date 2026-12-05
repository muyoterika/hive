import Skeleton from "./Skeleton";

// loading placeholder for one HiveCard
export default function HiveCardSkeleton() {
  return (
    <div
      aria-hidden="true"
      className="flex w-full flex-col overflow-clip rounded-2xl border border-[#D3AF85] bg-[#FFFCF5] shadow-[0_6px_18px_rgba(66,55,56,0.07)]"
    >
      <Skeleton className="aspect-2/1 w-full rounded-none" />

      <div className="flex flex-1 flex-col gap-3 p-3.5">
        <div className="flex gap-1.5">
          <Skeleton className="h-6 w-16 rounded-full" />
          <Skeleton className="h-6 w-24 rounded-full" />
          <Skeleton className="h-6 w-28 rounded-full" />
        </div>

        <Skeleton className="h-5 w-4/5" />
        <Skeleton className="h-3 w-full" />

        <div className="flex items-center justify-between gap-3">
          <Skeleton className="h-6 w-24" />
          <Skeleton className="h-3 w-20" />
        </div>

        <Skeleton className="mt-auto h-12 w-full rounded-xl" />
      </div>
    </div>
  );
}
