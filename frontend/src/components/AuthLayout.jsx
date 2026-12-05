import bee from "../assets/bee.svg";
import beehive from "../assets/beehive.svg";
import hiveLogo from "../assets/hive-logo-login.png";
import hiveLogoName from "../assets/hive-logo-name.png";
import honeycombBorder from "../assets/honeycomb-border.svg";
import buildings from "../assets/buildings.svg";
import pupPylon from "../assets/pup-pylon.svg";

const TRUST_FEATURES_ROW_1 = [
  "Completely free",
  "Verified landlords",
  "Legitimate listings",
];
const TRUST_FEATURES_ROW_2 = [
  "Secure messaging feature",
  "BuzzBot AI assistant",
];

function TopHoneycombBanner() {
  return (
    <div
      aria-hidden="true"
      className="h-[108px] w-full bg-repeat-x"
      style={{
        backgroundImage: `url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='96' height='108' viewBox='0 0 96 108'%3E%3Cdefs%3E%3ClinearGradient id='hl' x1='0' y1='0' x2='0.4' y2='1'%3E%3Cstop offset='0%25' stop-color='%23FFE680'/%3E%3Cstop offset='55%25' stop-color='%23F4B315'/%3E%3Cstop offset='100%25' stop-color='%23E59312'/%3E%3C/linearGradient%3E%3ClinearGradient id='hm' x1='0' y1='0' x2='0.2' y2='1'%3E%3Cstop offset='0%25' stop-color='%23FAD04B'/%3E%3Cstop offset='60%25' stop-color='%23EE9E12'/%3E%3Cstop offset='100%25' stop-color='%23D47E0A'/%3E%3C/linearGradient%3E%3ClinearGradient id='hw' x1='0.2' y1='0' x2='0.8' y2='1'%3E%3Cstop offset='0%25' stop-color='%23FFD966'/%3E%3Cstop offset='50%25' stop-color='%23F4B315'/%3E%3Cstop offset='100%25' stop-color='%23C97308'/%3E%3C/linearGradient%3E%3ClinearGradient id='hd' x1='0' y1='0' x2='0.3' y2='1'%3E%3Cstop offset='0%25' stop-color='%23F4B315'/%3E%3Cstop offset='65%25' stop-color='%23E59312'/%3E%3Cstop offset='100%25' stop-color='%23B86B09'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cg stroke='%23B8750D' stroke-width='1.15' stroke-linejoin='round'%3E%3Cpolygon points='12,-7 24,0 24,14 12,21 0,14 0,0' fill='url(%23hm)'/%3E%3Cpolygon points='36,-7 48,0 48,14 36,21 24,14 24,0' fill='url(%23hl)'/%3E%3Cpolygon points='60,-7 72,0 72,14 60,21 48,14 48,0' fill='url(%23hd)'/%3E%3Cpolygon points='84,-7 96,0 96,14 84,21 72,14 72,0' fill='url(%23hw)'/%3E%3Cpolygon points='0,14 12,21 12,35 0,42 -12,35 -12,21' fill='url(%23hw)'/%3E%3Cpolygon points='24,14 36,21 36,35 24,42 12,35 12,21' fill='url(%23hd)'/%3E%3Cpolygon points='48,14 60,21 60,35 48,42 36,35 36,21' fill='url(%23hl)'/%3E%3Cpolygon points='72,14 84,21 84,35 72,42 60,35 60,21' fill='url(%23hm)'/%3E%3Cpolygon points='96,14 108,21 108,35 96,42 84,35 84,21' fill='url(%23hw)'/%3E%3Cpolygon points='12,35 24,42 24,56 12,63 0,56 0,42' fill='url(%23hl)'/%3E%3Cpolygon points='36,35 48,42 48,56 36,63 24,56 24,42' fill='url(%23hw)'/%3E%3Cpolygon points='60,35 72,42 72,56 60,63 48,56 48,42' fill='url(%23hm)'/%3E%3Cpolygon points='84,35 96,42 96,56 84,63 72,56 72,42' fill='url(%23hd)'/%3E%3Cpolygon points='0,56 12,63 12,77 0,84 -12,77 -12,63' fill='url(%23hd)'/%3E%3Cpolygon points='24,56 36,63 36,77 24,84 12,77 12,63' fill='url(%23hm)'/%3E%3Cpolygon points='48,56 60,63 60,77 48,84 36,77 36,63' fill='url(%23hw)'/%3E%3Cpolygon points='72,56 84,63 84,77 72,84 60,77 60,63' fill='url(%23hl)'/%3E%3Cpolygon points='96,56 108,63 108,77 96,84 84,77 84,63' fill='url(%23hd)'/%3E%3Cpolygon points='12,77 24,84 24,98 12,105 0,98 0,84' fill='url(%23hm)'/%3E%3Cpolygon points='36,77 48,84 48,98 36,105 24,98 24,84' fill='url(%23hl)'/%3E%3Cpolygon points='60,77 72,84 72,98 60,105 48,98 48,84' fill='url(%23hd)'/%3E%3Cpolygon points='84,77 96,84 96,98 84,105 72,98 72,84' fill='url(%23hw)'/%3E%3C/g%3E%3C/svg%3E")`,
        backgroundSize: "96px 108px",
        filter: "drop-shadow(0 3px 4px rgba(142, 89, 21, 0.18))",
      }}
    />
  );
}

function CardHoneyDrip() {
  return (
    <svg
      xmlns="http://www.w3.org/2000/svg"
      viewBox="0 0 400 72"
      preserveAspectRatio="none"
      aria-hidden="true"
      className="pointer-events-none absolute inset-x-0 top-0 z-0 block h-16 w-full"
    >
      <defs>
        <linearGradient id="cardHoneyGrad" x1="0" y1="0" x2="0.2" y2="1">
          <stop offset="0%" stopColor="#FFE680" />
          <stop offset="28%" stopColor="#F4B315" />
          <stop offset="72%" stopColor="#E59312" />
          <stop offset="100%" stopColor="#B86B09" />
        </linearGradient>
        <linearGradient id="cardHoneyHighlight" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stopColor="#FFF6CC" stopOpacity="0.65" />
          <stop offset="100%" stopColor="#FFF6CC" stopOpacity="0" />
        </linearGradient>
      </defs>
      <path
        d="M0,0 H400 V16 C386,16 382,36 368,36 C354,36 354,18 340,18 C326,18 324,52 308,52 C292,52 292,20 276,20 C260,20 258,42 242,42 C226,42 224,18 206,18 C188,18 186,58 170,58 C154,58 154,22 136,22 C118,22 116,44 100,44 C84,44 82,18 64,18 C46,18 44,48 30,48 C16,48 14,22 0,24 Z"
        fill="url(#cardHoneyGrad)"
      />
      <path
        d="M0,0 H400 V7 C340,10 260,8 200,9 C130,10 60,7 0,9 Z"
        fill="url(#cardHoneyHighlight)"
      />
    </svg>
  );
}

export default function AuthLayout({
  title,
  subtitle,
  children,
  footer,
  siteFooter,
  isLogin = true,
}) {
  return (
    <div
      className={`relative flex flex-col overflow-x-clip font-manrope text-[#1A141A] ${
        isLogin
          ? "min-h-svh bg-white lg:h-dvh lg:overflow-hidden"
          : "bg-honeycomb min-h-svh"
      }`}
    >
      {/* Top 5-row golden honeycomb banner + hanging beehive attached flush to bottom edge (Login only) */}
      {isLogin && (
        <div
          aria-hidden="true"
          className="pointer-events-none relative left-0 top-0 z-10 w-full shrink-0"
        >
          <TopHoneycombBanner />

          {/* Hanging beehive attached flush to the bottom edge of the last honeycomb row */}
          <div className="absolute left-[8%] top-[calc(100%-5px)] hidden sm:block lg:left-[10%]">
            <img
              src={beehive}
              alt=""
              className="h-16 w-16 origin-top animate-[hiveSway_5s_ease-in-out_infinite] object-contain xl:h-19 xl:w-19"
            />
          </div>
        </div>
      )}

      {/* Main content */}
      <main
        className={`relative z-20 mx-auto flex min-h-0 w-full flex-1 px-4 sm:px-6 md:px-10 ${
          isLogin
            ? "max-w-[1120px] grid grid-cols-1 items-center gap-6 py-4 lg:grid-cols-[1.1fr_0.9fr] lg:gap-12 lg:py-2"
            : "max-w-none items-center justify-center py-6 sm:py-8"
        }`}
      >
        {/* Login Left Column: Hero Branding & Highlights */}
        {isLogin && (
          <section className="relative mx-auto flex w-full max-w-lg flex-col items-center text-center">
            <p className="mb-0.5 font-manrope text-sm text-[#423738] sm:text-base">
              &ldquo;Find the place where you{" "}
              <span className="font-bold text-[#F4B315]">BEE-Long</span>.&rdquo;
            </p>

            {/* Outlined golden HIVE wordmark paired with bee mascot on its right */}
            <div className="flex items-center justify-center">
              <img
                src={hiveLogoName}
                alt="HIVE"
                className="-my-6 h-auto w-64 object-contain sm:-my-7 sm:w-76 lg:-my-7 lg:w-80 xl:w-88"
              />
              <img
                src={hiveLogo}
                alt=""
                aria-hidden="true"
                className="-ml-4 -my-3 h-auto w-15 shrink-0 object-contain sm:-ml-5 sm:w-19 lg:w-21"
              />
            </div>

            <div className="relative -mt-2.5">
              <h1 className="font-barlow text-3xl font-extrabold leading-[1.08] text-[#1A141A] sm:text-4xl lg:text-[2.2rem] xl:text-[2.5rem]">
                Find dormitories
                <span className="block text-[#C46F00]">near PUP Main.</span>
              </h1>

              <img
                src={bee}
                alt=""
                aria-hidden="true"
                className="pointer-events-none absolute -right-7 bottom-2 hidden h-6 w-6 animate-[beeFlying3_5.5s_ease-in-out_infinite] sm:block"
              />
            </div>

            <p className="mt-2 max-w-md font-manrope text-sm leading-5.5 text-[#423738] sm:text-[15px]">
              Discover potential roommates with similar preferences and connect
              with landlords using our secure chat feature.
            </p>

            {/* Cityscape / dormitory skyline + PUP pylon */}
            <div
              className="mt-2 flex h-22 w-full items-end justify-center gap-1 sm:h-24 lg:h-26"
              aria-hidden="true"
            >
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
              <img
                src={pupPylon}
                alt=""
                className="h-[92%] w-[13%] shrink-0 self-end object-contain object-bottom"
              />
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

            {/* Two-row 5-badge checkmark trust bar */}
            <div className="relative mt-2.5 w-full">
              <img
                src={bee}
                alt=""
                aria-hidden="true"
                className="pointer-events-none absolute -top-6 left-4 hidden h-6 w-6 animate-[beeFlying1_5s_ease-in-out_infinite] sm:block"
              />

              <div className="relative z-10 flex flex-col items-center gap-1.5">
                {[TRUST_FEATURES_ROW_1, TRUST_FEATURES_ROW_2].map(
                  (row, idx) => (
                    <div
                      key={idx}
                      className="flex flex-wrap items-center justify-center gap-x-5 gap-y-1.5"
                    >
                      {row.map((feature) => (
                        <div key={feature} className="flex items-center gap-1.5">
                          <span className="flex h-4 w-4 shrink-0 items-center justify-center rounded-full border border-[#8E5915] text-[10px] font-bold text-[#8E5915]">
                            ✓
                          </span>
                          <span className="font-manrope text-xs font-medium text-[#423738]">
                            {feature}
                          </span>
                        </div>
                      ))}
                    </div>
                  ),
                )}
              </div>
            </div>
          </section>
        )}

        {/* Right Column: Honey-Drip Card (Login) or Hex-Border Card (Signup) */}
        <section
          className={`relative mx-auto w-full ${
            isLogin ? "max-w-[400px]" : "max-w-2xl lg:max-w-3xl"
          }`}
        >
          {/* Flying bees around the card */}
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-0 z-20 hidden sm:block"
          >
            <img
              src={bee}
              alt=""
              className="absolute -bottom-3 right-10 h-6 w-6 animate-[beeFlying5_7s_ease-in-out_infinite]"
            />

            {!isLogin && (
              <>
                <img
                  src={bee}
                  alt=""
                  className="absolute -top-6 left-[12%] h-7 w-7 animate-[beeFlying1_5s_ease-in-out_infinite]"
                />
                <img
                  src={bee}
                  alt=""
                  className="absolute -top-4 right-[15%] h-7 w-7 animate-[beeFlying2_6s_ease-in-out_infinite]"
                />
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

          {isLogin ? (
            <div className="relative z-10 overflow-hidden rounded-[18px] border-[1.5px] border-[#E5A93C] bg-white shadow-[0_12px_32px_rgba(142,89,21,0.12)]">
              {/* Glossy golden-amber melting honey drip flush 100% across upper card edge */}
              <CardHoneyDrip />

              <div className="relative z-10 px-6 pb-5 pt-12 sm:px-7">
                <div className="mb-3.5 text-center">
                  <h2 className="font-barlow text-2xl font-extrabold text-[#1A141A] sm:text-[1.75rem]">
                    {title}
                  </h2>
                  <p className="font-manrope mt-1 text-xs text-[#8A7C76] sm:text-sm">
                    {subtitle}
                  </p>
                </div>

                {children}

                <div className="mt-3.5 text-center font-manrope text-xs text-[#423738] sm:text-sm">
                  {footer}
                </div>
              </div>
            </div>
          ) : (
            <div className="relative z-10 drop-shadow-[0_8px_20px_rgba(142,89,21,0.10)]">
              <div className="hive-hex-card-frame bg-[#B8750D] p-[1.5px]">
                <div className="hive-hex-card-inner relative overflow-clip bg-white">
                  <img
                    src={honeycombBorder}
                    alt=""
                    aria-hidden="true"
                    className="pointer-events-none absolute left-0 top-0 z-0 block h-7 w-full object-cover object-top sm:h-8"
                  />

                  <div className="relative z-10 px-5 pb-3 pt-10 sm:px-8 sm:pt-11">
                    <div className="mb-4 text-center">
                      <h2 className="font-barlow text-2xl font-bold leading-tight text-[#1A141A] sm:text-3xl">
                        {title}
                      </h2>
                      <p className="font-manrope mt-1 text-sm text-[#8A7C76] sm:text-base">
                        {subtitle}
                      </p>
                    </div>

                    {children}

                    {footer && (
                      <div className="mt-3 text-center font-manrope text-sm text-[#423738]">
                        {footer}
                      </div>
                    )}
                  </div>
                </div>
              </div>
            </div>
          )}
        </section>
      </main>

      {/* Compact centered footer */}
      {siteFooter && (
        <footer className="relative z-10 w-full shrink-0 px-4 pb-3.5 pt-1 text-center">
          <div className="mx-auto max-w-[1120px] font-manrope text-[11px] text-[#70420F] sm:text-xs">
            {siteFooter}
          </div>
        </footer>
      )}
    </div>
  );
}
