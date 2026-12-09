import { loadData } from "./modules/data.js";
import { initDialog, showStory } from "./modules/dialog.js";
import { initCarousels } from "./modules/carousel.js";
import { createTree } from "./modules/tree.js";
import { initTrain } from "./modules/train.js";
import { initGuide } from "./modules/guide.js";
import { initChat } from "./modules/chat.js";
import { initClientLogos } from "./modules/client-logos.js";

window.addEventListener("DOMContentLoaded", () => {
  const data = loadData();
  const byId = new Map(data.stories.map((s) => [s.id, s]));
  const openStory = (id) => showStory(byId.get(id));

  initDialog();
  createTree(data, openStory);
  initCarousels(openStory);
  initGuide(data, openStory);
  initTrain();
  initChat(data);
  initClientLogos();
});
