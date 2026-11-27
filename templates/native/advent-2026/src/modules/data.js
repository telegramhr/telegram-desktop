const NO_CHAT = { enabled: false, endpoint: "", postId: 0 };
const EMPTY = { categories: ["Sve kuglice"], stories: [], cities: [], chat: NO_CHAT };

function parseChat(chat) {
  if (!chat || chat.enabled !== true || typeof chat.endpoint !== "string" || !chat.endpoint) return NO_CHAT;
  return { enabled: true, endpoint: chat.endpoint, postId: Number(chat.post_id) || 0 };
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
    return {
      categories: Array.isArray(data.categories) ? data.categories : EMPTY.categories,
      stories: Array.isArray(data.stories) ? data.stories : [],
      cities: Array.isArray(data.cities) ? data.cities : [],
      chat: parseChat(data.chat),
    };
  } catch (error) {
    console.error("[advent-2026] Neispravan JSON sadržaja", error);
    return EMPTY;
  }
}
