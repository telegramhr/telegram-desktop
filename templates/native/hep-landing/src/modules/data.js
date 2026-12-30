import { isSafeUrl } from "./dom.js";

const EMPTY = { image: "", spots: [], video: { url: "", poster: "", title: "", slides: [] } };

function parseVideo(video) {
  if (!video || typeof video !== "object") return EMPTY.video;
  return {
    url: isSafeUrl(video.url) ? video.url : "",
    poster: isSafeUrl(video.poster) ? video.poster : "",
    title: typeof video.title === "string" ? video.title : "",
    slides: Array.isArray(video.slides) ? video.slides : [],
  };
}

/** Sadržaj dolazi iz inc/data.php kroz <script type="application/json" id="hep-data">. */
export function loadData() {
  const node = document.getElementById("hep-data");
  if (!node) {
    console.error("[hep-landing] Nedostaje #hep-data");
    return EMPTY;
  }
  try {
    const data = JSON.parse(node.textContent);
    return {
      image: typeof data.image === "string" ? data.image : "",
      spots: Array.isArray(data.spots) ? data.spots : [],
      video: parseVideo(data.video),
    };
  } catch (error) {
    console.error("[hep-landing] Neispravan JSON sadržaja", error);
    return EMPTY;
  }
}
