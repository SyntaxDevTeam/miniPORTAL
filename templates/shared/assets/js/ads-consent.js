(() => {
  "use strict";

  // Loaded before adsbygoogle.js. The Google script may show its consent message, but no ad is requested
  // until the visitor decides or Google reports that no consent is needed in the visitor's country.
  const ads = (window.adsbygoogle = window.adsbygoogle || []);
  ads.pauseAdRequests = 1;

  const google = (window.googlefc = window.googlefc || {});
  google.callbackQueue = google.callbackQueue || [];
  google.callbackQueue.push({
    CONSENT_DATA_READY: () => {
      const resume = () => {
        window.adsbygoogle.pauseAdRequests = 0;
      };
      if (typeof window.__tcfapi !== "function") {
        resume();
        return;
      }
      // Google reads the choice itself and limits the ads after a refusal.
      window.__tcfapi("addEventListener", 2, (data, success) => {
        if (success && (data.gdprApplies === false || data.eventStatus === "tcloaded" || data.eventStatus === "useractioncomplete")) {
          resume();
        }
      });
    },
  });
})();
