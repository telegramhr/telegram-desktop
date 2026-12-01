/*
 * ClientLogos marquee: kad logotipi ne stanu u jedan red, dodaje se kopija liste (skrivena čitačima ekrana)
 * i traka se vrti u krug. Ako stanu ili je uključen reduced motion, ostaju statični (centrirani, u više redova).
 */
import { $, reducedMotion } from "./dom.js";

const SPEED_PX_PER_S = 40;

/** Širina svih logotipa u jednom redu (logotipi su različite širine). */
function rowWidth(list) {
  const items = [...list.children];
  if (!items.length) return 0;
  const gap = parseFloat(getComputedStyle(list).columnGap) || 0;
  return items.reduce((sum, item) => sum + item.getBoundingClientRect().width, 0) + (items.length - 1) * gap;
}

export function initClientLogos() {
  const section = $("#clientLogos");
  if (!section) return;
  const track = $(".client-logos-track", section);
  const marquee = $(".client-logos-marquee", section);
  const list = $(".client-logos-list", marquee);
  let clone = null;

  function enable() {
    if (!clone) {
      clone = list.cloneNode(true);
      clone.setAttribute("aria-hidden", "true");
      clone.querySelectorAll("img").forEach((img) => { img.alt = ""; });
      marquee.append(clone);
    }
    section.classList.add("is-marquee");
    // Ista brzina bez obzira na broj logotipa: trajanje raste sa širinom jedne liste.
    const seconds = list.getBoundingClientRect().width / SPEED_PX_PER_S;
    marquee.style.setProperty("--marquee-duration", `${seconds.toFixed(1)}s`);
  }

  function disable() {
    section.classList.remove("is-marquee");
    clone?.remove();
    clone = null;
  }

  function update() {
    // Mjerenje u statičnom stanju; vrijednosti varijabli (širina okvira, razmak) ovise o breakpointu.
    const wasMarquee = section.classList.contains("is-marquee");
    if (wasMarquee) section.classList.remove("is-marquee");
    const overflows = rowWidth(list) > track.clientWidth + 1;
    if (overflows && !reducedMotion.matches) enable();
    else disable();
  }

  new ResizeObserver(update).observe(track);
  reducedMotion.addEventListener("change", update);
}
