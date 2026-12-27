import { esc } from "./dom.js";
import { cropImage } from "./crop.js";
import { openDialog, DIALOG_TITLE_ID } from "./dialog.js";

/** Interaktivne točke na ilustraciji: klik otvara prozor s izrezom i tekstom točke. */
export function initSpots(data) {
  const byId = new Map(data.spots.map((s) => [s.id, s]));

  document.querySelectorAll(".hep-landing .spot").forEach((button) => {
    const spot = byId.get(button.dataset.spot);
    if (!spot) return;
    button.addEventListener("click", () => {
      openDialog((body) => {
        body.innerHTML = `<figure>${cropImage(data.image, spot.crop)}</figure><article><h3 id="${DIALOG_TITLE_ID}">${esc(spot.title)}</h3><p>${esc(spot.text)}</p></article>`;
      });
    });
  });
}
