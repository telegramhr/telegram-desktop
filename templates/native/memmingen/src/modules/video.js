import { track } from "./track.js";

const MOBILE = window.matchMedia("(max-width: 899px)");

/**
 * Poster + play gumb. <video> se stvara tek na klik, s izvorom iz bucketa
 * (manja datoteka na mobitelu). Šalje play i 25/50/75/100 % napretka.
 */
function initVideo(el) {
  const button = el.querySelector(".mm-video__play");
  const id = el.dataset.video;
  const src = MOBILE.matches && el.dataset.srcMobile ? el.dataset.srcMobile : el.dataset.src;
  if (!button || !src) return;

  button.addEventListener("click", () => {
    const video = document.createElement("video");
    video.src = src;
    video.controls = true;
    video.playsInline = true;
    video.preload = "auto";
    video.className = "mm-video__player";

    const sent = new Set();
    video.addEventListener("play", () => {
      if (!sent.has("play")) {
        sent.add("play");
        track(`${id}:play`);
      }
    });
    video.addEventListener("timeupdate", () => {
      if (!video.duration) return;
      const pct = (video.currentTime / video.duration) * 100;
      for (const mark of [25, 50, 75]) {
        if (pct >= mark && !sent.has(mark)) {
          sent.add(mark);
          track(`${id}:${mark}`);
        }
      }
    });
    video.addEventListener("ended", () => {
      if (!sent.has("complete")) {
        sent.add("complete");
        track(`${id}:complete`);
      }
    });

    el.classList.add("is-playing");
    el.appendChild(video);
    button.remove();
    video.play().catch(() => {
      /* Autoplay odbijen (npr. štednja baterije) — kontrole su vidljive, korisnik pokreće sam. */
    });
    video.focus();
  });
}

export function initVideos(root = document) {
  root.querySelectorAll("[data-video]").forEach(initVideo);
}
