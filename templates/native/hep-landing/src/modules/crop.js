import { esc } from "./dom.js";

const CROPS = new Set(["solar", "wind", "grid", "wide"]);

/** Sve fotografije su izrezi iste ilustracije; položaj izreza je u styles/base.css (.crop-*). */
export const cropImage = (src, crop) =>
  `<img class="crop crop-${CROPS.has(crop) ? crop : "wide"}" src="${esc(src)}" alt="">`;
