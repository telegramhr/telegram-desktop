const FALLBACK_LABEL = "Posjeti Telemach";
const ARTICLE_LABEL = "Pročitaj članak";

/** Modal "Otkrij više": popunjava naslov, tekst i link iz podataka priče. */
export function initStoryDialog(stories) {
  const dialog = document.getElementById("tm-story");
  if (!dialog || typeof dialog.showModal !== "function") return;

  const title = dialog.querySelector("#tm-story-title");
  const text = dialog.querySelector("#tm-story-text");
  const link = dialog.querySelector("#tm-story-link");
  const fallbackHref = link.getAttribute("href");
  const byId = new Map(stories.map((story) => [story.id, story]));

  const open = (story) => {
    title.textContent = story.title;
    text.textContent = story.text;
    link.href = story.link || fallbackHref;
    link.textContent = story.link ? ARTICLE_LABEL : FALLBACK_LABEL;
    dialog.showModal();
  };

  document.querySelectorAll("[data-story]").forEach((button) => {
    button.addEventListener("click", () => {
      const story = byId.get(button.dataset.story);
      if (story) open(story);
    });
  });

  dialog.querySelector(".tm-close")?.addEventListener("click", () => dialog.close());

  // Klik na backdrop zatvara modal
  dialog.addEventListener("click", (event) => {
    if (event.target !== dialog) return;
    const rect = dialog.getBoundingClientRect();
    const isOutside =
      event.clientX < rect.left ||
      event.clientX > rect.right ||
      event.clientY < rect.top ||
      event.clientY > rect.bottom;
    if (isOutside) dialog.close();
  });
}
