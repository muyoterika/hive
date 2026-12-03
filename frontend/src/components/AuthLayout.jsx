import bee from "../assets/bee.svg";
import beehive from "../assets/beehive.svg";
import hiveLogo from "../assets/hive-logo.PNG";
import hiveLogoName from "../assets/hive-logo-name.png";
import honeyDrips from "../assets/honeydrip.svg";
import honeycombBg from "../assets/honeycomb-bg.jpg";
import buildings from "../assets/buildings.svg";
import pupPylon from "../assets/pup-pylon.svg";

export default function AuthLayout({
  title,
  subtitle,
  children,
  footer,
  siteFooter,
  isLogin = true,
}) {
  return (
    <div className="relative flex min-h-svh flex-col overflow-x-hidden bg-[#FFF9E8] font-manrope text-[#1A141A]">
      {/* Honeycomb background */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute inset-0 z-0"
        style={{
          backgroundImage: `url("${honeycombBg}")`,
          backgroundRepeat: "repeat-y",
          backgroundSize: "100% auto",
          backgroundPosition: "top center",
          opacity: 0.13,
        }}
      />

      {/* Top honey drips and hanging beehive - login only */}
      {isLogin && (
        <div
          aria-hidden="true"
          className="pointer-events-none absolute left-0 top-0 z-0 w-full"
        >
          <img
            src={honeyDrips}
            alt=""
            className="block h-auto max-h-32 w-full object-fill sm:max-h-36 md:max-h-40 lg:max-h-44 xl:max-h-none"
          />

          {/* Beehive attached to the second honey drip */}
          <div className="absolute left-[13%] top-[52%] hidden sm:block">
            <img
              src={beehive}
              alt=""
              className="h-14 w-14 animate-[hiveSway_5s_ease-in-out_infinite] object-contain xl:h-25 xl:w-25"
            />

            <img
              src={bee}
              alt=""
              className="absolute -right-2 -top-4 h-6 w-6 animate-[beeFlying2_5s_ease-in-out_infinite]"
            />

            <img
              src={bee}
              alt=""
              className="absolute -left-3 top-5 h-6 w-6 animate-[beeFlying4_6s_ease-in-out_infinite]"
            />

            <img
              src={bee}
              alt=""
              className="absolute left-18 top-18 h-6 w-6 animate-[beeFlying4_6s_ease-in-out_infinite]"
            />
          </div>
        </div>
      )}

      {/* Main content */}
      <main
        className={`relative z-20 mx-auto flex min-h-0 w-full flex-1 px-4 sm:px-6 md:px-10 ${
          isLogin
            ? "max-w-6xl grid grid-cols-1 items-center gap-5 pt-10 pb-2 sm:gap-6 sm:pt-12 sm:pb-3 lg:grid-cols-[minmax(0,1fr)_minmax(360px,420px)] lg:gap-6 lg:pt-8 lg:pb-1 xl:gap-10"
            : "max-w-none items-center justify-center pt-12 pb-12 sm:pt-16 sm:pb-16"
        }`}
      >
        {/* Login welcome section */}
        {isLogin && (
          <section className="relative mx-auto flex w-full max-w-lg flex-col items-center text-center">
            {/* HIVE slogan (right on top of the logos) */}
            <p className="mb-0.5 font-manrope text-sm italic text-[#70420F] sm:text-base">
              "Find a place where you beelong."
            </p>

            {/* HIVE logo name with the mascot logo right next to it */}
            <div className="flex items-center justify-center gap-0.5 sm:gap-1">
              <img
                src={hiveLogoName}
                alt="HIVE"
                className="-mt-3 h-auto w-44 object-contain sm:w-52 lg:w-56 xl:w-64"
              />
              <img
                src={hiveLogo}
                alt=""
                aria-hidden="true"
                className="-mt-3 h-auto w-12 object-contain sm:w-14 lg:w-16 xl:w-20"
              />
            </div>

            <div className="relative -mt-3">
              <h1 className="font-barlow text-3xl font-extrabold leading-tight text-[#1A141A] sm:text-3xl lg:text-3xl xl:text-5xl">
                Find dormitories
                <span className="block text-[#C46F00]">near PUP Main.</span>
              </h1>

              <img
                src={bee}
                alt=""
                aria-hidden="true"
                className="pointer-events-none absolute -right-2 top-23 hidden h-7 w-7 -translate-y-1/2 animate-[beeFlying3_5.5s_ease-in-out_infinite] sm:block"
              />
            </div>

            <p className="mt-3 max-w-md font-manrope text-sm leading-6 text-[#423738] sm:text-base">
              Discover potential roommates with similar preferences and connect
              with landlords using our secure chat feature.
            </p>

            {/* Buildings and PUP pylon */}
            <div
              className="mt-2 flex h-24 w-full items-end justify-center gap-1 sm:h-28 lg:h-32"
              aria-hidden="true"
            >
              {/* Left buildings */}
              <img
                src={buildings}
                alt=""
                className="h-[82%] w-[18%] object-contain object-bottom opacity-80"
              />

              <img
                src={buildings}
                alt=""
                className="h-[82%] w-[18%] object-contain object-bottom opacity-80"
              />

              {/* PUP pylon */}
              <img
                src={pupPylon}
                alt=""
                className="h-[90%] w-[13%] shrink-0 self-end object-contain object-bottom"
              />

              {/* Right buildings */}
              <img
                src={buildings}
                alt=""
                className="h-[82%] w-[18%] object-contain object-bottom opacity-80"
              />

              <img
                src={buildings}
                alt=""
                className="h-[82%] w-[18%] object-contain object-bottom opacity-80"
              />
            </div>

            {/* HIVE features and bee */}
            <div className="relative mt-3 w-full">
              <img
                src={bee}
                alt=""
                aria-hidden="true"
                className="pointer-events-none absolute -top-7 hidden h-7 w-7 animate-[beeFlying1_5s_ease-in-out_infinite] sm:block"
              />

              {/* HIVE features */}
              <div className="relative z-10 flex flex-wrap items-center justify-center gap-x-5 gap-y-2">
                {[
                  "Completely free",
                  "Verified landlords",
                  "Legitimate listings",
                  "Secure messaging feature",
                  "BuzzBot AI assistant",
                ].map((feature) => (
                  <div key={feature} className="flex items-center gap-2">
                    <span className="flex h-4 w-4 shrink-0 items-center justify-center rounded-full border border-[#8E5915] text-[10px] font-bold text-[#8E5915]">
                      ✓
                    </span>
                    <span className="font-manrope text-xs text-[#423738]">
                      {feature}
                    </span>
                  </div>
                ))}
              </div>
            </div>
          </section>
        )}

        {/* Authentication card and flying bees */}
        <section
          className={`relative mx-auto w-full ${
            isLogin ? "max-w-110" : "max-w-140"
          }`}
        >
          {/* Flying bees */}
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-0 z-11 hidden sm:block"
          >
            <img
              src={bee}
              alt=""
              className="absolute -top-9 left-[12%] h-7 w-7 animate-[beeFlying1_5s_ease-in-out_infinite]"
            />

            <img
              src={bee}
              alt=""
              className="absolute -top-5 right-[15%] h-7 w-7 animate-[beeFlying2_6s_ease-in-out_infinite]"
            />

            <img
              src={bee}
              alt=""
              className="absolute -bottom-2 right-40 h-7 w-7 animate-[beeFlying5_7s_ease-in-out_infinite]"
            />

            {!isLogin && (
              <>
                <img
                  src={bee}
                  alt=""
                  className="absolute -left-10 top-[85%] h-6 w-6 animate-[beeFlying3_6s_ease-in-out_infinite]"
                />

                <img
                  src={bee}
                  alt=""
                  className="absolute -right-2 bottom-[30%] h-6 w-6 animate-[beeFlying1_6.5s_ease-in-out_infinite]"
                />
              </>
            )}
          </div>

          {/* Authentication card */}
          <div className="relative z-10 overflow-hidden rounded-[25px] border border-[#8E5915]/20 bg-white shadow-[0_10px_30px_rgba(180,110,0,0.3)]">
            {/* Card honey drips */}
            <img
              src={honeyDrips}
              alt=""
              aria-hidden="true"
              className="pointer-events-none absolute left-0 top-0 z-0 h-17 w-full object-cover object-top"
            />

            <div
              className={`relative z-10 px-5 sm:px-8 ${
                isLogin ? "pb-6 pt-10 sm:pb-7" : "pb-8 pt-13 sm:pt-18"
              }`}
            >
              <div className="mb-5 text-center">
                <h2 className="font-barlow text-2xl font-extrabold text-[#1A141A] sm:text-3xl">
                  {title}
                </h2>

                <p className="font-manrope mt-2 text-xs text-[#8A7C76] sm:text-sm">
                  {subtitle}
                </p>
              </div>

              {children}

              {/* Existing account navigation footer */}
              <div className="font-manrope mt-5 text-center text-xs text-[#423738] sm:text-sm">
                {footer}
              </div>
            </div>
          </div>
        </section>
      </main>

      {/* Separate site footer */}
      {siteFooter && (
        <footer className="relative z-10 w-full px-4 pb-4 pt-2 text-center">
          <div className="mx-auto max-w-6xl font-manrope text-[11px] text-[#70420F] sm:text-xs">
            {siteFooter}
          </div>
        </footer>
      )}
    </div>
  );
}
