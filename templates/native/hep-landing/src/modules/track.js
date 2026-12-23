/*
 * GA4 mjerenje klikova na članke, bez ijedne izmjene u GTM-u.
 * GTM-ov tag "Outbound click" hvata samo poveznice na druge domene (story.hr), a većina članaka je na
 * telegram.hr. Za te interne poveznice šaljemo isti događaj s istim parametrima (Category/Action/Label)
 * izravno Google tagu koji je GTM već učitao, pa se svaki klik na članak broji točno jednom.
 */
const GA4_ID = "G-9WS0P831P6";
const OWN_DOMAIN = /(^|\.)telegram\.hr$/i;

function gtag() {
  // Google tag čita samo objekt `arguments`, ne obično polje.
  (window.dataLayer = window.dataLayer || []).push(arguments);
}

export function trackArticleClick(url) {
  let host = "";
  try {
    host = new URL(url).hostname;
  } catch {
    return;
  }
  if (!OWN_DOMAIN.test(host)) return; // vanjske poveznice već broji GTM
  gtag("event", "Outbound click", { Category: "Oubound click", Action: host, Label: url, send_to: GA4_ID });
}
