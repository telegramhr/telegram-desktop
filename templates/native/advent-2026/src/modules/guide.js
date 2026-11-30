/*
 * Adventski vodič: stanice na karti i zimske aktivnosti po gradovima.
 * Svaka aktivnost pripada jednom gradu (story.city = city.id); filter ispod karte i
 * stanica na karti dijele isto stanje, kao kategorije i kuglice na boru.
 */
import { $, esc } from "./dom.js";
import { showDialog } from "./dialog.js";
import { storyCard, countLabel } from "./cards.js";
import { CAROUSELS, updateCarousel } from "./carousel.js";

export const WINTER = "Zimske aktivnosti";
const ALL_CITIES = "";

const activityThumb = (s) =>
  s.image
    ? `<img class="city-activity-img" src="${esc(s.image)}" alt="" width="112" height="84" loading="lazy">`
    : `<span class="city-activity-img is-icon" aria-hidden="true">${esc(s.icon || "✧")}</span>`;

const cityActivity = (s) =>
  `<li><button class="city-activity" type="button" data-story="${esc(s.id)}">${activityThumb(s)}<span class="city-activity-text"><small>${esc(s.portal)}</small><span class="city-activity-title">${esc(s.title)} →</span></span></button></li>`;

function cityDialogHtml(city, index, activities, isDemo) {
  const list = activities.length
    ? `<h3 class="city-activities-title">Zimske aktivnosti</h3><ul class="city-activities">${activities.map(cityActivity).join("")}</ul>`
    : `<p><em>Aktivnosti za ${esc(city.name)} stižu uskoro.</em></p>`;
  const note = isDemo ? "<small>Ogledni vodič · Programi i termini adventa za 2026. nisu potvrđeni ovim previewom.</small>" : "";
  return `<p class="eyebrow">Adventski vodič · Stanica ${index + 1}</p><h2>${esc(city.name)}</h2><p class="hand">${esc(city.tagline)}</p><p>${esc(city.body)}</p>${list}${note}`;
}

/** @returns {(index: number) => void} otvara stanicu (koristi i chat) */
export function initGuide({ stories, cities, isDemo }, onStoryClick) {
  const activities = stories.filter((s) => s.category === WINTER);
  const byCity = (id) => activities.filter((s) => s.city === id);
  let filter = ALL_CITIES;

  function renderStations() {
    $("#stations").innerHTML = cities
      .map((c, i) => {
        const count = byCity(c.id).length;
        const badge = count ? `<span class="station-count" aria-label="${esc(countLabel(count))}">${count}</span>` : "";
        return `<button class="station${filter === c.id ? " active" : ""}" type="button" style="left:${Number(c.x)}%;top:${Number(c.y)}%" data-city="${i}" aria-pressed="${filter === c.id}">${esc(c.name)}${badge}</button>`;
      })
      .join("");
  }

  function renderFilter() {
    const options = [{ id: ALL_CITIES, name: "Svi gradovi" }, ...cities];
    $("#cityFilter").innerHTML = options
      .map((c) => `<button type="button" class="${filter === c.id ? "active" : ""}" aria-pressed="${filter === c.id}" data-city-filter="${esc(c.id)}">${esc(c.name)}</button>`)
      .join("");
  }

  function renderActivities() {
    const shown = filter === ALL_CITIES ? activities : byCity(filter);
    $("#winterCount").textContent = countLabel(shown.length);
    $("#winterGrid").innerHTML = shown.length
      ? shown.map(storyCard).join("")
      : `<p class="winter-empty">Aktivnosti za ovaj grad stižu uskoro.</p>`;
    $("#winterGrid").scrollLeft = 0;
    requestAnimationFrame(() => CAROUSELS.forEach(updateCarousel));
  }

  function setFilter(id) {
    filter = id;
    renderStations();
    renderFilter();
    renderActivities();
  }

  function showCity(i) {
    const city = cities[i];
    if (!city) return;
    setFilter(city.id);
    showDialog(cityDialogHtml(city, i, byCity(city.id), isDemo));
  }

  $("#stations").addEventListener("click", (e) => {
    const b = e.target.closest("[data-city]");
    if (b) showCity(Number(b.dataset.city));
  });
  $("#cityFilter").addEventListener("click", (e) => {
    const b = e.target.closest("[data-city-filter]");
    if (b) setFilter(b.dataset.cityFilter);
  });
  // Aktivnost iz dijaloga stanice otvara članak u istom prozoru.
  $("#detailBody").addEventListener("click", (e) => {
    const b = e.target.closest(".city-activity[data-story]");
    if (b) onStoryClick(b.dataset.story);
  });

  $(".winter-stories").hidden = activities.length === 0;
  setFilter(ALL_CITIES);
  return showCity;
}
