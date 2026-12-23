import { loadData } from "./modules/data.js";
import { initDialog } from "./modules/dialog.js";
import { initSpots } from "./modules/spots.js";
import { initFilm } from "./modules/film.js";
import { initStories } from "./modules/stories.js";

window.addEventListener("DOMContentLoaded", () => {
  const data = loadData();

  initDialog();
  initSpots(data);
  initFilm(data);
  initStories();
});
