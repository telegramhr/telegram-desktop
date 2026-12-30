import { initClickTracking, initScrollDepth } from "./modules/track.js";
import { initVideos } from "./modules/video.js";
import { initCarousels } from "./modules/carousel.js";
import { initSeasonsAll } from "./modules/seasons.js";
import { initMaps } from "./modules/map.js";

window.addEventListener("DOMContentLoaded", () => {
  document.documentElement.classList.add("mm-js");
  initClickTracking();
  initScrollDepth();
  initVideos();
  initCarousels();
  initSeasonsAll();
  initMaps();
});
