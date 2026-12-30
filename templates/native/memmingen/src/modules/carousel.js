import { track } from "./track.js";

const REDUCED = window.matchMedia("(prefers-reduced-motion: reduce)");

/**
 * Crossfade carousel događanja. Automatski prelazi svakih `data-autoplay` ms
 * (10 s iz Figme) dok je vidljiv; staje kad korisnik klikne strelicu, prelazi mišem,
 * fokusira unutar ili ima uključen reduced motion.
 */
function initCarousel(el) {
  const slides = [...el.querySelectorAll(".mm-carousel__slide")];
  if (slides.length < 2) return;
  const delay = Number(el.dataset.autoplay) || 10000;
  let index = 0;
  let timer = null;
  let visible = false;
  let paused = false;
  let stopped = REDUCED.matches;

  const show = (next) => {
    slides[index].classList.remove("is-active");
    slides[index].setAttribute("aria-hidden", "true");
    index = (next + slides.length) % slides.length;
    slides[index].classList.add("is-active");
    slides[index].removeAttribute("aria-hidden");
  };

  const schedule = () => {
    clearTimeout(timer);
    if (stopped || paused || !visible || document.hidden) return;
    timer = setTimeout(() => {
      show(index + 1);
      schedule();
    }, delay);
  };

  el.querySelectorAll("[data-dir]").forEach((button) => {
    button.addEventListener("click", () => {
      const dir = Number(button.dataset.dir);
      show(index + dir);
      stopped = true;
      clearTimeout(timer);
      track(`carousel:${dir > 0 ? "next" : "prev"}:${slides[index].dataset.slide}`);
    });
  });

  /* Swipe na dodir. */
  let startX = null;
  el.addEventListener("touchstart", (e) => { startX = e.touches[0].clientX; }, { passive: true });
  el.addEventListener("touchend", (e) => {
    if (startX === null) return;
    const dx = e.changedTouches[0].clientX - startX;
    startX = null;
    if (Math.abs(dx) < 40) return;
    const dir = dx < 0 ? 1 : -1;
    show(index + dir);
    stopped = true;
    clearTimeout(timer);
    track(`carousel:swipe-${dir > 0 ? "next" : "prev"}:${slides[index].dataset.slide}`);
  });

  el.addEventListener("mouseenter", () => { paused = true; schedule(); });
  el.addEventListener("mouseleave", () => { paused = false; schedule(); });
  el.addEventListener("focusin", () => { paused = true; schedule(); });
  el.addEventListener("focusout", () => { paused = false; schedule(); });
  document.addEventListener("visibilitychange", schedule);

  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    schedule();
  }, { threshold: 0.4 }).observe(el);
}

export function initCarousels(root = document) {
  root.querySelectorAll("[data-carousel]").forEach(initCarousel);
}
