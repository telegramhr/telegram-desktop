const MIN = 0;
const MAX = 100;
const clamp = (value) => Math.max(MIN, Math.min(MAX, value));

/**
 * Before/after slider. Range input radi za tipkovnicu i dodir,
 * a na mišu podjela prati pokazivač bez klika.
 */
function initReveal(el) {
  const input = el.querySelector(".tm-slider");
  if (!input) return;

  const setSplit = (raw) => {
    const value = clamp(Number(raw));
    el.style.setProperty("--split", `${value}%`);
    input.value = String(value);
    input.setAttribute("aria-valuetext", `${Math.round(value)}% prvog prizora`);
  };

  input.addEventListener("input", () => setSplit(input.value));

  el.addEventListener("pointermove", (event) => {
    if (event.pointerType !== "mouse") return;
    const rect = el.getBoundingClientRect();
    setSplit(((event.clientX - rect.left) / rect.width) * 100);
  });

  setSplit(input.value);
}

export function initReveals(root = document) {
  root.querySelectorAll(".tm-reveal").forEach(initReveal);
}
