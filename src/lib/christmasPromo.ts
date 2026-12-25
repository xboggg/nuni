import { useEffect, useState } from "react";

// Both Christmas offers (bundles and the Kumasi promo) end at midnight on
// 31 December 2026. Ghana is on UTC all year, so the "Z" is Ghana time.
export const CHRISTMAS_OFFER_ENDS = new Date("2027-01-01T00:00:00Z").getTime();

/** True until the offers end; flips to false by itself, even on an open page. */
export const useChristmasOffersActive = () => {
  const [active, setActive] = useState(() => Date.now() < CHRISTMAS_OFFER_ENDS);

  useEffect(() => {
    if (!active) return;
    const timer = setInterval(() => {
      if (Date.now() >= CHRISTMAS_OFFER_ENDS) setActive(false);
    }, 60_000);
    return () => clearInterval(timer);
  }, [active]);

  return active;
};
