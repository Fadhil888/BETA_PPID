(() => {
  if (window.__navigationLoaderInitialized) return;
  window.__navigationLoaderInitialized = true;

  const isHomePage = document.body && document.body.classList.contains("page-home");
  const navElement = isHomePage ? document.querySelector("body.page-home nav") : null;
  const navLogo = isHomePage ? document.querySelector("body.page-home .nav-logo-full") : null;
  const logoLightSrc = "/logo_putih.webp";

  const style = document.createElement("style");
  style.textContent = `
    .nav-loading-overlay {
      position: fixed;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      background: rgba(255, 255, 255, 0.5);
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.15s ease;
      z-index: 9999;
    }
    .nav-loading-overlay.is-visible {
      opacity: 1;
    }
    .nav-loading-spinner {
      width: 48px;
      height: 48px;
      border-radius: 999px;
      border: 4px solid rgba(22, 110, 83, 0.22);
      border-top-color: #166e53;
      animation: nav-loader-spin 0.75s linear infinite;
    }
    @keyframes nav-loader-spin {
      to { transform: rotate(360deg); }
    }
  `;
  document.head.appendChild(style);

  const overlay = document.createElement("div");
  overlay.className = "nav-loading-overlay";
  overlay.setAttribute("aria-hidden", "true");
  overlay.innerHTML = '<div class="nav-loading-spinner"></div>';
  document.body.appendChild(overlay);

  const MIN_SHOW_DELAY_MS = 300;
  const INTENT_TTL_MS = 1500;
  const FAILSAFE_HIDE_MS = 8000;

  let isVisible = false;
  let interactionAt = 0;
  let showTimer = null;
  let intentTimer = null;
  let failsafeTimer = null;

  const showLoader = () => {
    if (isVisible) return;
    isVisible = true;
    overlay.classList.add("is-visible");
  };

  const hideLoader = () => {
    isVisible = false;
    overlay.classList.remove("is-visible");
  };

  const clearTimers = () => {
    if (showTimer) clearTimeout(showTimer);
    if (intentTimer) clearTimeout(intentTimer);
    if (failsafeTimer) clearTimeout(failsafeTimer);
    showTimer = null;
    intentTimer = null;
    failsafeTimer = null;
  };

  const cancelIntent = () => {
    interactionAt = 0;
    clearTimers();
    hideLoader();
  };

  const armInteraction = () => {
    interactionAt = Date.now();
    if (intentTimer) clearTimeout(intentTimer);
    intentTimer = setTimeout(() => {
      interactionAt = 0;
    }, INTENT_TTL_MS);
  };

  const queueLoaderWithDelay = () => {
    const elapsed = interactionAt ? Date.now() - interactionAt : 0;
    const delay = Math.max(0, MIN_SHOW_DELAY_MS - elapsed);
    if (showTimer) clearTimeout(showTimer);
    showTimer = setTimeout(() => {
      showLoader();
    }, delay);
    if (failsafeTimer) clearTimeout(failsafeTimer);
    failsafeTimer = setTimeout(cancelIntent, FAILSAFE_HIDE_MS);
  };

  const isModifiedClick = (event) =>
    event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0;

  const shouldHandleAnchor = (anchor, event) => {
    const href = anchor.getAttribute("href");
    if (!href || href.startsWith("#") || href.startsWith("javascript:")) return false;
    if (anchor.hasAttribute("download")) return false;
    if (anchor.target && anchor.target.toLowerCase() !== "_self") return false;
    if (isModifiedClick(event)) return false;
    return true;
  };

  document.addEventListener(
    "pointerdown",
    (event) => {
      const trigger = event.target.closest('a, button, [role="button"], input[type="submit"]');
      if (trigger) armInteraction();
    },
    true
  );

  document.addEventListener(
    "click",
    (event) => {
      if (event.defaultPrevented) return;

      const anchor = event.target.closest("a[href]");
      if (anchor && shouldHandleAnchor(anchor, event)) {
        queueLoaderWithDelay();
        setTimeout(() => {
          if (event.defaultPrevented) cancelIntent();
        }, 0);
        return;
      }
    },
    true
  );

  document.addEventListener(
    "submit",
    (event) => {
      const form = event.target;
      if (!(form instanceof HTMLFormElement)) return;
      if (event.defaultPrevented) return;

      const target = (form.getAttribute("target") || "").toLowerCase();
      if (target && target !== "_self") return;

      queueLoaderWithDelay();
      setTimeout(() => {
        if (event.defaultPrevented) cancelIntent();
      }, 0);
    },
    true
  );

  window.addEventListener("pageshow", cancelIntent);
  window.addEventListener("focus", cancelIntent);
  document.addEventListener("visibilitychange", () => {
    if (document.visibilityState === "visible") cancelIntent();
  });
  window.addEventListener("beforeunload", () => {
    if (!interactionAt) return;
    queueLoaderWithDelay();
  });

  if (isHomePage && navElement) {
    let lastScrolledState = null;

    const updateNavState = () => {
      const scrolled = window.scrollY > 8;
      if (scrolled === lastScrolledState) return;
      lastScrolledState = scrolled;
      navElement.classList.toggle("is-scrolled", scrolled);
      if (navLogo) {
        navLogo.src = logoLightSrc;
      }
    };

    updateNavState();
    window.addEventListener("scroll", updateNavState, { passive: true });
  }
})();
