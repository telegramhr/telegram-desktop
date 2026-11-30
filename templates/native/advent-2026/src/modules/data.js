const NO_CHAT = { enabled: false, endpoint: "", postId: 0 };
const EMPTY = { categories: ["Sve kuglice"], stories: [], cities: [], isDemo: true, chat: NO_CHAT };

function parseChat(chat) {
  if (!chat || chat.enabled !== true || typeof chat.endpoint !== "string" || !chat.endpoint) return NO_CHAT;
  return { enabled: true, endpoint: chat.endpoint, postId: Number(chat.post_id) || 0 };
}

/** Zimskim aktivnostima dodaje naziv grada (cityName) iz popisa gradova vodiča. */
function withCityNames(stories, cities) {
  const names = new Map(cities.map((c) => [c.id, c.name]));
  return stories.map((s) => ({ ...s, cityName: names.get(s.city) ?? "" }));
}

/** Sadržaj dolazi iz inc/data.php kroz <script type="application/json" id="advent-data">. */
export function loadData() {
  const node = document.getElementById("advent-data");
  if (!node) {
    console.error("[advent-2026] Nedostaje #advent-data");
    return EMPTY;
  }
  try {
    const data = JSON.parse(node.textContent);
    const cities = Array.isArray(data.cities) ? data.cities : [];
    return {
      categories: Array.isArray(data.categories) ? data.categories : EMPTY.categories,
      stories: withCityNames(Array.isArray(data.stories) ? data.stories : [], cities),
      cities,
      isDemo: data.is_demo !== false,
      chat: parseChat(data.chat),
    };
  } catch (error) {
    console.error("[advent-2026] Neispravan JSON sadržaja", error);
    return EMPTY;
  }
}
