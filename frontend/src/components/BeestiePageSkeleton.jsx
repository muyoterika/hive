import Skeleton from "./Skeleton";
import BeestieCardSkeleton from "./BeestieCardSkeleton";

// loading placeholder for the whole Find a Beestie! page
export default function BeestiePageSkeleton() {
  return (
    <div
      role="status"
      aria-busy="true"
      className="flex flex-col px-4 py-5 sm:px-6 lg:h-full lg:min-h-0 lg:flex-row lg:overflow-hidden lg:p-0"
    >
      <span className="sr-only">Loading Beesties...</span>

      {/* Desktop Left Docked Sidebar Placeholder */}
      <aside
        aria-hidden="true"
        className="hidden lg:flex lg:h-full lg:w-72 lg:min-h-0 lg:shrink-0 lg:flex-col lg:border-r lg:border-[#D3AF85]/70 lg:bg-[#FFFCF5] xl:w-76"
      >
        <div className="border-b border-[#D3AF85] bg-[#382314] px-5 py-4">
          <Skeleton className="h-7 w-40 bg-white/20" />
          <Skeleton className="mt-2 h-3.5 w-52 bg-white/15" />
        </div>
        <div className="border-b border-[#D3AF85] bg-[#FFF3D0] px-5 py-2.5">
          <Skeleton className="mx-auto h-5 w-28" />
        </div>
        <div className="flex flex-1 flex-col gap-4 p-4">
          {[1, 2, 3, 4].map((row) => (
            <div key={row} className="space-y-1.5">
              <Skeleton className="h-4 w-32" />
              <Skeleton className="h-10 w-full rounded-xl" />
            </div>
          ))}
        </div>
      </aside>

      <div
        aria-hidden="true"
        className="min-w-0 flex-1 lg:h-full lg:overflow-y-auto lg:px-6 lg:py-5 lg:pr-10"
      >
        {/* Mobile page title */}
        <div className="mb-6 space-y-2 lg:hidden">
          <Skeleton className="h-8 w-56" />
          <Skeleton className="h-4 w-80 max-w-full" />
        </div>

        <div className="mb-4">
          <div className="rounded-2xl border border-[#3A2510]/12 bg-[#FFF0CF] px-4 py-3.5 lg:rounded-none lg:border-x-0 lg:border-t-0 lg:border-b lg:px-7 lg:py-4">
            <div className="flex flex-col items-start gap-4 lg:grid lg:grid-cols-[1fr_auto_1fr] lg:items-center">
              <div aria-hidden="true" className="hidden lg:block" />
              <div className="w-full max-w-xl lg:justify-self-center">
                <div className="hive-hex-card-frame bg-[#D3AF85]/60 p-[1.5px]">
                  <div className="hive-hex-card-inner hive-hex-header-band flex items-center gap-5 px-6 py-4 sm:gap-6 sm:px-8">
                    <Skeleton className="h-[100px] w-[100px] shrink-0 rounded-full" />
                    <div className="space-y-2.5">
                      <Skeleton className="h-6 w-40" />
                      <Skeleton className="h-4.5 w-48" />
                      <Skeleton className="h-4 w-36" />
                      <Skeleton className="h-5 w-18 rounded-full" />
                    </div>
                  </div>
                </div>
              </div>
              <Skeleton className="hidden h-10 w-48 rounded-full lg:block lg:justify-self-end" />
            </div>
          </div>
          <Skeleton className="mt-3 hidden h-4 w-44 lg:ml-6 lg:block" />
        </div>

        <ul className="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          {[1, 2, 3, 4, 5, 6, 7, 8].map((item) => (
            <li key={item} className="flex min-w-0">
              <BeestieCardSkeleton />
            </li>
          ))}
        </ul>
      </div>
    </div>
  );
}
