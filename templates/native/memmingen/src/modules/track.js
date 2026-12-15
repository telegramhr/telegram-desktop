/**
 * GA4 event za interakcije. gtag i Consent Mode postavlja inc/analytics.php.
 * event_category / event_label su već registrirane custom dimenzije u GA4 propertyju
 * ("Widget category" / "Widget label"), pa nove dimenzije nisu potrebne.
 */
const category = () => document.querySelector("[data-track-category]")?.dataset.trackCategory || "memmingen";

export function track(label) {
  if (typeof window.gtag !== "function") return;
  window.gtag("event", "native_interaction", {
    event_category: category(),
    event_label: label,
  });
}

/** Klikovi na elemente s data-track="oznaka". */
export function initClickTracking(root = document) {
  root.addEventListener("click", (event) => {
    const el = event.target.closest("[data-track]");
    if (el) track(el.dataset.track);
  });
}

/** Dubina skrolanja 25/50/75/100 %, svaki prag jednom po posjetu stranice. */
export function initScrollDepth() {
  const marks = [25, 50, 75, 100];
  const sent = new Set();
  let ticking = false;

  const check = () => {
    ticking = false;
    const doc = document.documentElement;
    const max = doc.scrollHeight - window.innerHeight;
    if (max <= 0) return;
    const pct = (window.scrollY / max) * 100;
    for (const mark of marks) {
      if (pct >= mark - 1 && !sent.has(mark)) {
        sent.add(mark);
        track(`scroll:${mark}`);
      }
    }
    if (sent.size === marks.length) window.removeEventListener("scroll", onScroll);
  };
  const onScroll = () => {
    if (!ticking) {
      ticking = true;
      requestAnimationFrame(check);
    }
  };
  window.addEventListener("scroll", onScroll, { passive: true });
}
