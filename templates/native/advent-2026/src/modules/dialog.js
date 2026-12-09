import { $, esc, isSafeUrl } from "./dom.js";
import { trackArticleClick } from "./track.js";

export function showDialog(html) {
  $("#detailBody").innerHTML = html;
  $("#detail").showModal();
}

function storyArt(story, className) {
  if (story.image) {
    return `<img class="${className} is-photo" src="${esc(story.image)}" alt="${esc(story.image_alt)}" loading="lazy">`;
  }
  return `<div class="${className}" aria-hidden="true">${esc(story.icon)}</div>`;
}
export { storyArt };

export function showStory(story) {
  if (!story) return;
  // Bez poveznice na članak nema ni napomene ni gumba "Otkrij više".
  const link = isSafeUrl(story.url)
    ? `<small>Pročitaj cijeli članak na portalu ${esc(story.portal)}.</small><br><a class="pill red article-link" href="${esc(story.url)}">Otkrij više ↗</a>`
    : "";

  showDialog(`<p class="eyebrow">${esc(story.portal)} · ${esc(story.category)}${story.cityName ? ` · ${esc(story.cityName)}` : ""}</p>${storyArt(story, "dialog-art")}<h2>${esc(story.title)}</h2>${story.excerpt ? `<p><em>${esc(story.excerpt)}</em></p>` : ""}${story.body ? `<p>${esc(story.body)}</p>` : ""}${link}`);
}

export function showAbout() {
  showDialog('<p class="eyebrow">Borko &amp; Presshaus</p><h2>Otključaj svoj prosinac</h2><p>Kako stižu nove priče s portala Telegram, Super1 i Story, na bor dodajemo nove kuglice. Sve objavljene članke možeš pronaći i ispod bora.</p><p>Adventski vodič vodi te kroz hrvatske gradove, a Borko pomaže pronaći ideju baš za tebe.</p>');
}

export function initDialog() {
  const dialog = $("#detail");
  $("#closeDetail").addEventListener("click", () => dialog.close());
  // Klik na backdrop zatvara prozor.
  dialog.addEventListener("click", (e) => {
    if (e.target !== dialog) return;
    const r = dialog.getBoundingClientRect();
    const outside = e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    if (outside) dialog.close();
  });
  $("#about")?.addEventListener("click", showAbout);
  $("#detailBody").addEventListener("click", (e) => {
    const a = e.target.closest("a.article-link");
    if (a) trackArticleClick(a.href);
  });
}
