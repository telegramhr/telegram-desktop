import { track } from "./track.js";

/**
 * Godišnja doba: klik na segment, povlačenje ručice (pointer) ili strelice na ručici.
 * Ručica prati prst/miš i na otpuštanju se poravna na sredinu odabranog segmenta.
 */
function initSeasons(el) {
  const panels = [...el.querySelectorAll(".mm-season__panel")];
  const segments = [...el.querySelectorAll(".mm-timeline__segment")];
  const track_ = el.querySelector("[data-timeline]");
  const handle = el.querySelector("[data-handle]");
  const count = segments.length;
  let current = 0;

  const centerOf = (i) => ((i + 0.5) / count) * 100;
  const setHandle = (pct) => track_.style.setProperty("--handle", `${pct}%`);

  /* source === null: promjena bez trackanja (tijekom povlačenja; event ide na otpuštanju). */
  const select = (i, source, snap = true) => {
    i = Math.max(0, Math.min(count - 1, i));
    if (snap) setHandle(centerOf(i));
    if (i === current) return;
    panels[current].classList.remove("is-active");
    panels[current].hidden = true;
    segments[current].classList.remove("is-active");
    segments[current].setAttribute("aria-pressed", "false");
    current = i;
    panels[i].hidden = false;
    /* Reflow pa klasa, da se fade-in odvije i nakon hidden. */
    void panels[i].offsetWidth;
    panels[i].classList.add("is-active");
    segments[i].classList.add("is-active");
    segments[i].setAttribute("aria-pressed", "true");
    handle.setAttribute("aria-valuenow", String(i + 1));
    handle.setAttribute("aria-valuetext", segments[i].querySelector(".mm-timeline__name").textContent.trim());
    if (source) track(`season:${panels[i].id.replace("mm-season-", "")}:${source}`);
  };

  segments.forEach((segment, i) => segment.addEventListener("click", () => select(i, "click")));

  handle.addEventListener("keydown", (e) => {
    const step = { ArrowRight: 1, ArrowUp: 1, ArrowLeft: -1, ArrowDown: -1 }[e.key];
    if (e.key === "Home") select(0, "key");
    else if (e.key === "End") select(count - 1, "key");
    else if (step) select(current + step, "key");
    else return;
    e.preventDefault();
  });

  /* Povlačenje: pointer capture na ručici, a i "grab" bilo gdje na stazi. */
  let dragging = false;
  let dragStart = 0;
  const pctFromEvent = (e) => {
    const rect = track_.getBoundingClientRect();
    return Math.max(0, Math.min(100, ((e.clientX - rect.left) / rect.width) * 100));
  };
  const indexFromPct = (pct) => Math.min(count - 1, Math.floor((pct / 100) * count));

  handle.addEventListener("pointerdown", (e) => {
    dragging = true;
    dragStart = current;
    handle.setPointerCapture(e.pointerId);
    track_.classList.add("is-dragging");
    e.preventDefault();
  });
  handle.addEventListener("pointermove", (e) => {
    if (!dragging) return;
    const pct = pctFromEvent(e);
    setHandle(pct);
    select(indexFromPct(pct), null, false);
  });
  const end = () => {
    if (!dragging) return;
    dragging = false;
    track_.classList.remove("is-dragging");
    setHandle(centerOf(current));
    if (current !== dragStart) track(`season:${panels[current].id.replace("mm-season-", "")}:drag`);
  };
  handle.addEventListener("pointerup", end);
  handle.addEventListener("pointercancel", end);

  setHandle(centerOf(0));
}

export function initSeasonsAll(root = document) {
  root.querySelectorAll("[data-seasons]").forEach(initSeasons);
}
