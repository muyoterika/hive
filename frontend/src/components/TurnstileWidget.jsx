import { useEffect, useRef } from "react";

const SITE_KEY =
  import.meta.env.VITE_TURNSTILE_SITE_KEY || "0x4AAAAAAGexE2adDHwBBf8H";
const SCRIPT_ID = "cloudflare-turnstile-script";

export default function TurnstileWidget({
  onTokenChange,
  onError,
  size = "flexible",
}) {
  const containerRef = useRef(null);
  const widgetIdRef = useRef(null);

  // Keep the latest callbacks without re-rendering the widget.
  const callbacksRef = useRef({ onTokenChange, onError });
  useEffect(() => {
    callbacksRef.current = { onTokenChange, onError };
  }, [onTokenChange, onError]);

  useEffect(() => {
    let cancelled = false;

    function renderWidget() {
      if (
        cancelled ||
        !containerRef.current ||
        !window.turnstile ||
        widgetIdRef.current !== null
      ) {
        return;
      }

      widgetIdRef.current = window.turnstile.render(containerRef.current, {
        sitekey: SITE_KEY,
        theme: "light",
        size,

        callback: (token) => {
          callbacksRef.current.onTokenChange(token);
          callbacksRef.current.onError("");
        },

        "expired-callback": () => {
          callbacksRef.current.onTokenChange("");
          callbacksRef.current.onError(
            "Your security verification expired. Please verify again.",
          );
        },

        "error-callback": () => {
          callbacksRef.current.onTokenChange("");
          callbacksRef.current.onError(
            "Unable to load security verification. Please try again.",
          );
          return true;
        },
      });
    }

    let script = document.getElementById(SCRIPT_ID);

    if (!script) {
      script = document.createElement("script");
      script.id = SCRIPT_ID;
      script.src =
        "https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit";
      script.async = true;
      script.defer = true;
    }

    script.addEventListener("load", renderWidget);
    script.addEventListener("error", handleScriptError);

    function handleScriptError() {
      callbacksRef.current.onError(
        "Security verification could not be loaded. Please refresh and try again.",
      );
    }

    // The script may already be loaded from an earlier render.
    if (window.turnstile) {
      renderWidget();
    } else if (!script.parentNode) {
      document.head.appendChild(script);
    }

    return () => {
      cancelled = true;
      script.removeEventListener("load", renderWidget);
      script.removeEventListener("error", handleScriptError);

      if (widgetIdRef.current !== null && window.turnstile) {
        window.turnstile.remove(widgetIdRef.current);
        widgetIdRef.current = null;
      }
    };
  }, [size]);

  return (
    <div className={size === "flexible" ? "w-full" : "inline-block max-w-full"}>
      <div
        ref={containerRef}
        className={size === "flexible" ? "w-full" : "inline-block max-w-full"}
      />
    </div>
  );
}
