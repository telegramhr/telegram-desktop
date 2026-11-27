/*
 * Odgovori prema ključnim riječima: demo bez AI-ja, i rezerva kad AI razgovor nije dostupan
 * (nema API ključa, greška, limit). Pravila hvataju cijele riječi i njihove nastavke
 * (\bkeks → keksi), ne dijelove riječi ("bor" ne hvata "Borko").
 */
const RULES = [
  { test: /\b(poklon|darov|darak|kuhar)/, cats: ["Pokloni", "Recepti"], text: "Za nekoga tko voli kuhati biram nešto što će stvarno koristiti. A uz poklon možeš dodati i nešto domaće!" },
  { test: /\b(keks|recept|kuha|kolac|kolaci|hran)/, cats: ["Recepti"], text: "Tu sam na domaćem terenu! Krenimo od keksa — možeš ih zadržati za sebe ili spakirati kao mali poklon." },
  { test: /\b(stan|uredi|dom\b|doma\b|dekor|bor\b|bora\b)/, cats: ["Dom"], text: "Za blagdanski ugođaj ne treba ti puno kvadrata. Jedna lijepo uređena polica već radi razliku." },
  { test: /\b(izlet|putova|advent|vikend|djec|kamo)/, cats: ["Zimske aktivnosti"], text: "Predlažem kratki izlet s dovoljno vremena za šetnju i nešto toplo. U Adventskom vodiču možeš istražiti i pojedine gradove." },
  { test: /\b(ljep|njeg|lice\b|lica\b|kozmet)/, cats: ["Ljepota"], text: "Imam ideju za mali ritual i poklon prilagođen osobi kojoj daruješ." },
  { test: /\b(odjec|stil|nositi|outfit|kaput)/, cats: ["Stil"], text: "Krenimo od omiljenih komada koje već imaš i dodajmo jedan svečaniji detalj." },
];
const FALLBACK = { cats: ["Recepti", "Pokloni", "Zimske aktivnosti"], text: "Mogu ti predložiti poklone, recepte, uređenje doma i zimske izlete. Evo nekoliko ideja za početak:" };
const TRAVEL = /\b(izlet|putova|advent|vikend|kamo)/;
const MAX_SUGGESTIONS = 2;

export const normalize = (q) => q.toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");

/** Prve preporuke iz zadanih kategorija (najviše MAX_SUGGESTIONS po kategoriji). */
const pickStories = (stories, cats) =>
  cats.flatMap((cat) => stories.filter((s) => s.category === cat).slice(0, MAX_SUGGESTIONS));

/**
 * @returns {{ text: string, stories: object[], cityIndex: number, travel: boolean }}
 */
export function demoAnswer(question, { stories, cities }) {
  const n = normalize(question);
  const cityIndex = cities.findIndex((c) => new RegExp(`\\b${normalize(c.name)}`).test(n));
  if (cityIndex >= 0) {
    return { text: `${cities[cityIndex].name}? Dobar izbor! Imam jednu stanicu baš za tebe.`, stories: [], cityIndex, travel: false };
  }
  const rule = RULES.find((r) => r.test.test(n)) ?? FALLBACK;
  return { text: rule.text, stories: pickStories(stories, rule.cats), cityIndex: -1, travel: TRAVEL.test(n) };
}
