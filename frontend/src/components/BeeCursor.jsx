import { useEffect, useRef } from "react";
import bee from "../assets/bee.svg";

export default function BeeCursor() {
  const cursorRef = useRef(null);

  useEffect(() => {
    if (!window.matchMedia("(pointer: fine)").matches) return;

    const cursor = cursorRef.current;
    if (!cursor) return;

    document.body.classList.add("bee-cursor-enabled");

    const supportsPopover = "popover" in HTMLElement.prototype;

    function promoteCursorToTopLayer() {
      if (!supportsPopover || !cursor.isConnected) return;
      try {
        if (!cursor.hasAttribute("popover")) {
          cursor.setAttribute("popover", "manual");
        }
        if (cursor.matches(":popover-open")) {
          cursor.hidePopover();
        }
        cursor.showPopover();
      } catch {
        // Ignore if element cannot enter top layer yet.
      }
    }

    promoteCursorToTopLayer();

    // Re-promote the cursor whenever any <dialog> enters the top layer so the
    // bee always stays above modal backdrops and dialog cards.
    const dialogObserver = new MutationObserver((mutations) => {
      for (const mutation of mutations) {
        if (
          mutation.type === "attributes" &&
          mutation.target instanceof HTMLDialogElement &&
          mutation.target.open
        ) {
          promoteCursorToTopLayer();
          break;
        }
        if (mutation.type === "childList") {
          const openedDialog = Array.from(mutation.addedNodes).some(
            (node) =>
              node instanceof Element &&
              (node.matches("dialog[open]") ||
                Boolean(node.querySelector("dialog[open]"))),
          );
          if (openedDialog) {
            promoteCursorToTopLayer();
            break;
          }
        }
      }
    });

    dialogObserver.observe(document.body, {
      subtree: true,
      childList: true,
      attributes: true,
      attributeFilter: ["open"],
    });

    function moveCursor(e) {
      if (e.clientX <= 0 && e.clientY <= 0) {
        cursor.style.opacity = "0";
        return;
      }

      const target = e.target;
      if (!(target instanceof Element)) return;

      const label = target.closest("label");
      const linkedInput = label?.htmlFor
        ? document.getElementById(label.htmlFor)
        : null;

      const isText =
        target.closest(
          "textarea, [contenteditable='true'], input:not([type='file']):not([type='checkbox']):not([type='radio']):not([type='button']):not([type='submit'])",
        ) ||
        linkedInput?.matches(
          "textarea, input:not([type='file']):not([type='checkbox']):not([type='radio'])",
        );

      if (isText) {
        cursor.style.opacity = "0";
        return;
      }

      const isClickable = target.closest(
        "a, button, label, select, [role='button'], [role='link'], input[type='checkbox'], input[type='radio'], [tabindex]:not([tabindex='-1'])",
      );

      cursor.className = `bee-custom-cursor ${
        isClickable ? "bee-pointer" : "bee-default"
      }`;

      cursor.style.left = `${e.clientX}px`;
      cursor.style.top = `${e.clientY}px`;
      cursor.style.opacity = "1";
    }

    function hideCursor() {
      cursor.style.opacity = "0";
    }

    window.addEventListener("pointermove", moveCursor);
    window.addEventListener("blur", hideCursor);
    window.addEventListener("pointerleave", hideCursor);

    return () => {
      dialogObserver.disconnect();
      if (supportsPopover && cursor.matches(":popover-open")) {
        try {
          cursor.hidePopover();
        } catch {
          // Ignore cleanup errors on unmount.
        }
      }
      document.body.classList.remove("bee-cursor-enabled");
      window.removeEventListener("pointermove", moveCursor);
      window.removeEventListener("blur", hideCursor);
      window.removeEventListener("pointerleave", hideCursor);
    };
  }, []);

  return (
    <img
      ref={cursorRef}
      src={bee}
      alt=""
      aria-hidden="true"
      className="bee-custom-cursor"
    />
  );
}
