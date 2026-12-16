import { track } from "./track.js";

const MOBILE = window.matchMedia("(max-width: 899px)");
const GAP = 13;
const EDGE = 20;

/**
 * Statična karta s markerima. Klik na marker otvara popup:
 * na desktopu uz marker (desno, ili lijevo ako nema mjesta), na mobitelu ispod karte.
 */
function initMap(el) {
  const view = el.querySelector(".mm-map__view");
  const pins = [...el.querySelectorAll("[data-place]")].filter((n) => n.tagName === "BUTTON");
  const popups = new Map([...el.querySelectorAll("[data-popup]")].map((p) => [p.dataset.popup, p]));
  let openId = null;

  const position = (pin, popup) => {
    if (MOBILE.matches) {
      popup.style.left = popup.style.top = "";
      return;
    }
    const v = view.getBoundingClientRect();
    const r = pin.getBoundingClientRect();
    const w = popup.offsetWidth;
    const h = popup.offsetHeight;
    let left = r.right - v.left + GAP;
    if (left + w > v.width - EDGE) left = r.left - v.left - GAP - w;
    let top = r.top - v.top + r.height / 2 - h / 2;
    top = Math.max(EDGE, Math.min(v.height - h - EDGE, top));
    popup.style.left = `${Math.max(EDGE, left)}px`;
    popup.style.top = `${top}px`;
  };

  const close = () => {
    if (!openId) return;
    popups.get(openId).hidden = true;
    const pin = pins.find((p) => p.dataset.place === openId);
    pin.classList.remove("is-active");
    pin.setAttribute("aria-expanded", "false");
    openId = null;
  };

  const open = (pin) => {
    const id = pin.dataset.place;
    if (openId === id) return close();
    close();
    const popup = popups.get(id);
    popup.hidden = false;
    pin.classList.add("is-active");
    pin.setAttribute("aria-expanded", "true");
    openId = id;
    position(pin, popup);
    if (MOBILE.matches) popup.scrollIntoView({ block: "nearest", behavior: "smooth" });
    track(`map:${id}`);
  };

  pins.forEach((pin) => pin.addEventListener("click", () => open(pin)));
  popups.forEach((popup) => popup.querySelector(".mm-map__close").addEventListener("click", () => {
    const pin = pins.find((p) => p.dataset.place === openId);
    close();
    pin?.focus();
  }));
  el.addEventListener("keydown", (e) => { if (e.key === "Escape") close(); });
  view.addEventListener("click", (e) => { if (!e.target.closest("[data-place]")) close(); });
  window.addEventListener("resize", () => {
    if (openId) position(pins.find((p) => p.dataset.place === openId), popups.get(openId));
  });
}

export function initMaps(root = document) {
  root.querySelectorAll("[data-map]").forEach(initMap);
}
