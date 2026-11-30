import { esc } from "./dom.js";
import { storyArt } from "./dialog.js";

export const storyCard = (s) =>
  `<button class="story-card" type="button" data-story="${esc(s.id)}">${storyArt(s, "story-art")}<span class="meta">${esc(s.portal)} / ${esc(s.cityName || s.category)}</span><h3>${esc(s.title)}</h3><p>${esc(s.excerpt)}</p><span class="more">Otkrij priču →</span></button>`;

export const countLabel = (n) => {
  const mod10 = n % 10, mod100 = n % 100;
  const word = mod10 === 1 && mod100 !== 11 ? "priča" : mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14) ? "priče" : "priča";
  return `${n} ${word}`;
};
