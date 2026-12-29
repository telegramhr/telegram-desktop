import { $, esc } from "./dom.js";
import { openDialog, DIALOG_TITLE_ID } from "./dialog.js";

const INLINE_TITLE_ID = "hepInlineTitle";

const YOUTUBE_HOSTS = /^(www\.|m\.)?(youtube\.com|youtube-nocookie\.com)$/i;
const YOUTUBE_ID = /^[\w-]{11}$/;

/** ID videa iz YouTube poveznice (watch, shorts, embed, live, youtu.be); null ako nije YouTube. */
export function youtubeId(url) {
  let parsed;
  try {
    parsed = new URL(url);
  } catch {
    return null;
  }
  const parts = parsed.pathname.split("/").filter(Boolean);
  let id = null;
  if (/^youtu\.be$/i.test(parsed.hostname)) id = parts[0];
  else if (YOUTUBE_HOSTS.test(parsed.hostname)) {
    id = parts[0] === "watch" ? parsed.searchParams.get("v") : ["shorts", "embed", "live"].includes(parts[0]) ? parts[1] : null;
  }
  return id && YOUTUBE_ID.test(id) ? id : null;
}

function renderYoutube(host, id, video, autoplay) {
  const el = document.createElement("iframe");
  el.src = `https://www.youtube-nocookie.com/embed/${id}?playsinline=1&rel=0${autoplay ? "&autoplay=1" : ""}`;
  el.title = video.title;
  el.allow = "autoplay; encrypted-media; picture-in-picture; fullscreen";
  el.allowFullscreen = true;
  el.loading = "lazy";
  el.referrerPolicy = "strict-origin-when-cross-origin";
  host.append(el);
}

function renderVideo(host, video, autoplay) {
  const id = youtubeId(video.url);
  if (id) {
    renderYoutube(host, id, video, autoplay);
    return;
  }
  const el = document.createElement("video");
  el.src = video.url;
  el.controls = true;
  el.playsInline = true;
  el.autoplay = autoplay;
  el.preload = "metadata";
  if (video.poster) el.poster = video.poster;
  el.setAttribute("aria-label", video.title);
  host.append(el);
}

/** Ogledna priča: prikazuje se samo kad nema ni videa iz admina ni priloženog videa. */
function renderPreview(host, data, titleId) {
  const { slides } = data.video;
  if (!slides.length) return;
  const texts = new Map(data.spots.map((s) => [s.id, s.text]));
  const frame = document.createElement("div");
  frame.className = "preview";
  frame.style.setProperty("--poster", `url("${encodeURI(data.image)}")`);
  host.append(frame);

  let current = 0;
  const render = () => {
    const slide = slides[current];
    const isLast = current === slides.length - 1;
    frame.style.backgroundPosition = slide.position || "center";
    frame.innerHTML = `<small>KORLAT · ${current + 1} / ${slides.length}</small><h3 id="${titleId}">${esc(slide.title)}</h3><p>${esc(texts.get(slide.spot))}</p><button type="button">${isLast ? "Pogledaj ponovno" : "Dalje"}</button>`;
  };
  frame.addEventListener("click", (e) => {
    if (!e.target.closest("button")) return;
    current = (current + 1) % slides.length;
    render();
    frame.querySelector("button").focus();
  });
  render();
}

function renderPlayer(host, data, { autoplay, titleId }) {
  host.replaceChildren();
  if (data.video.url) renderVideo(host, data.video, autoplay);
  else renderPreview(host, data, titleId);
}

/** Desktop: poster otvara video u prozoru. Mobitel: video ostaje na stranici (.inline). */
export function initFilm(data) {
  const inline = $("#hepInlinePlayer");
  const poster = $("#hepFilm");
  if (!inline || !poster) return;

  renderPlayer(inline, data, { autoplay: false, titleId: INLINE_TITLE_ID });
  poster.addEventListener("click", () => {
    openDialog((body) => renderPlayer(body, data, { autoplay: true, titleId: DIALOG_TITLE_ID }), {
      portrait: true,
      label: data.video.url ? data.video.title : "",
    });
  });
}
