import { $ } from "./dom.js";

export const DIALOG_TITLE_ID = "hepDialogTitle";

/**
 * Otvara prozor. `render` dobiva prazan spremnik i puni ga sadržajem.
 * `portrait` je uski prozor za vertikalni video; `label` je naziv prozora kad u sadržaju nema naslova.
 */
export function openDialog(render, { portrait = false, label = "" } = {}) {
  const dialog = $("#hepDialog");
  const body = $("#hepDialogBody");
  body.replaceChildren();
  dialog.classList.toggle("portrait", portrait);
  if (label) {
    dialog.removeAttribute("aria-labelledby");
    dialog.setAttribute("aria-label", label);
  } else {
    dialog.removeAttribute("aria-label");
    dialog.setAttribute("aria-labelledby", DIALOG_TITLE_ID);
  }
  render(body);
  dialog.showModal();
}

export function initDialog() {
  const dialog = $("#hepDialog");
  const body = $("#hepDialogBody");
  if (!dialog || !body) return;

  $("#hepDialogClose").addEventListener("click", () => dialog.close());
  // Klik na backdrop zatvara prozor.
  dialog.addEventListener("click", (e) => {
    if (e.target !== dialog) return;
    const r = dialog.getBoundingClientRect();
    const outside = e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    if (outside) dialog.close();
  });
  // Pražnjenjem sadržaja zaustavlja se i video.
  dialog.addEventListener("close", () => body.replaceChildren());
}
