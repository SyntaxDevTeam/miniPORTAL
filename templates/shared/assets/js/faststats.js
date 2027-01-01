const script = document.getElementById("faststats-analytics");
const consentKey = "miniportal.cookie-consent.v2";
const optOutKey = "disable-faststats";
const siteKey = script?.dataset.faststatsSiteKey;
const enabled = (name) => script.dataset[name] === "1";

function hasConsent() {
  try {
    const consent = JSON.parse(localStorage.getItem(consentKey) || "null");
    return consent?.necessary === true && consent?.analytics === true
      && localStorage.getItem(optOutKey) !== "true";
  } catch {
    return false;
  }
}

if (script?.hasAttribute("data-faststats-boost") || document.body?.getAttribute("hx-boost") === "true") {
  document.addEventListener("htmx:beforeSwap", (event) => {
    const { boosted, shouldSwap, xhr } = event.detail;
    if (!boosted || !shouldSwap || !hasConsent() || !xhr.responseURL) return;

    const destination = new URL(xhr.responseURL);
    if (destination.origin !== location.origin) return;
    const nextPage = new DOMParser().parseFromString(xhr.responseText, "text/html");
    const nextKey = nextPage.querySelector("#faststats-analytics")?.dataset.faststatsSiteKey;
    const differentView = siteKey && destination.pathname === location.pathname
      && destination.search !== location.search && nextPage.title !== document.title;
    if (nextKey === siteKey && !differentView) return;

    // A new document starts or tears down the SDK before the destination is displayed.
    event.preventDefault();
    const anchor = event.detail.pathInfo?.anchor;
    if (anchor) destination.hash = anchor;
    location.assign(destination);
  });
}

async function startAnalytics() {
  if (!siteKey || !hasConsent()) return;

  const [{ createClient }, ...extensions] = await Promise.all([
    import("https://cdn.jsdelivr.net/npm/@faststats/web@0.16.0/+esm"),
    enabled("faststatsErrorTracking")
      ? import("https://cdn.jsdelivr.net/npm/@faststats/web@0.16.0/error/+esm").then(({ errorTracking }) => errorTracking()).catch(() => null)
      : null,
    enabled("faststatsWebVitals")
      ? import("https://cdn.jsdelivr.net/npm/@faststats/web@0.16.0/web-vitals/+esm").then(({ webVitals }) => webVitals()).catch(() => null)
      : null,
    enabled("faststatsSessionReplays")
      ? import("https://cdn.jsdelivr.net/npm/@faststats/web@0.16.0/replay/+esm").then(({ sessionReplay }) => sessionReplay()).catch(() => null)
      : null,
  ]);
  if (!hasConsent()) return;

  const client = createClient({
    siteKey,
    cookieless: enabled("faststatsCookieless"),
    debug: enabled("faststatsDebug"),
    consent: "granted",
    extensions: extensions.filter(Boolean),
  });
  const updateConsent = () => client.setConsentMode(hasConsent() ? "granted" : "denied");
  document.addEventListener("miniportal:cookie-consent", updateConsent);
  window.addEventListener("pageshow", updateConsent);
  window.addEventListener("storage", ({ key }) => {
    if (key === null || key === consentKey || key === optOutKey) {
      updateConsent();
    }
  });
  client.start();

  const trackArticle = (article, name, properties = {}) => {
    if (hasConsent() && /^\/article\/[a-z0-9-]+$/.test(article)) {
      client.track(name, { article, ...properties });
    }
  };

  document.addEventListener("miniportal:article-share", ({ detail }) => {
    trackArticle(detail?.article, "article_share");
  });

  const trackDownload = (event) => {
    if (event.defaultPrevented || event.button !== (event.type === "auxclick" ? 1 : 0)) return;
    const link = event.target.closest?.("a[href]");
    const header = document.querySelector("[data-article-statistics]");
    if (!link || !header || link.origin !== location.origin) return;

    const article = header.dataset.sharePath;
    if (link.pathname === article + "/pdf") {
      trackArticle(article, "article_download_click", { file_type: "pdf" });
    } else if (link.pathname === "/files/download" && new URL(link.href).searchParams.has("article")) {
      trackArticle(article, "article_download_click", { file_type: "attachment" });
    }
  };
  document.addEventListener("click", trackDownload);
  document.addEventListener("auxclick", trackDownload);
}

if (document.prerendering) {
  document.addEventListener("prerenderingchange", () => void startAnalytics().catch(() => {}), { once: true });
} else {
  void startAnalytics().catch(() => {});
}
