import { loadStories } from "./modules/data.js";
import { initReveals } from "./modules/reveal.js";
import { initStoryDialog } from "./modules/dialog.js";

window.addEventListener("DOMContentLoaded", () => {
  initReveals();
  initStoryDialog(loadStories());
});
