import { trackArticleClick } from "./track.js";

/** Klikovi na članke na telegram.hr broje se u GA4 (vanjske poveznice već broji GTM). */
export function initStories() {
  document.querySelectorAll(".hep-landing .story").forEach((link) => {
    link.addEventListener("click", () => trackArticleClick(link.href));
  });
}
