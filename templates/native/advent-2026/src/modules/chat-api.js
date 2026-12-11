/* Poziv Borkovog AI endpointa (plugins/advent-borko/rest.php). */

const TIMEOUT_MS = 45000; // do dva kruga pretrage arhive + odgovor
const MAX_HISTORY = 12;   // mora odgovarati ADVENT_BORKO_MAX_MESSAGES na serveru
const MAX_ASSISTANT_CHARS = 1500;

export class BorkoError extends Error {
  /** @param {string} message @param {number} status */
  constructor(message, status) {
    super(message);
    this.name = "BorkoError";
    this.status = status;
  }
}

/** Zadnjih MAX_HISTORY poruka, tako da povijest uvijek počinje korisnikovim pitanjem. */
export function trimHistory(history) {
  const recent = history.slice(-MAX_HISTORY);
  return recent[0]?.role === "assistant" ? recent.slice(1) : recent;
}

/**
 * @param {{ endpoint: string, postId: number }} chat
 * @param {{ role: "user"|"assistant", content: string }[]} history zadnja poruka je korisnikova
 * @returns {Promise<{
 *   reply: string,
 *   items: { id: string, title: string, portal: string, url: string, image: string }[],
 *   product: { id: string, shop: string, title: string, price: string, image: string, url: string } | null,
 *   source: { label: string, url: string } | null
 * }>}
 */
export async function askBorko(chat, history) {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), TIMEOUT_MS);
  const messages = trimHistory(history).map((m) => ({ role: m.role, content: m.content.slice(0, MAX_ASSISTANT_CHARS) }));
  try {
    const response = await fetch(chat.endpoint, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      credentials: "same-origin",
      body: JSON.stringify({ post_id: chat.postId, messages }),
      signal: controller.signal,
    });
    const body = await response.json().catch(() => null);
    if (!response.ok || !body?.success || typeof body.data?.reply !== "string") {
      throw new BorkoError(body?.error?.message || "Borko trenutno ne može odgovoriti.", response.status);
    }
    const { reply, items, product, source } = body.data;
    return {
      reply,
      items: Array.isArray(items) ? items : [],
      product: product && typeof product === "object" ? product : null,
      source: source && typeof source === "object" ? source : null,
    };
  } catch (error) {
    if (error instanceof BorkoError) throw error;
    const timedOut = error instanceof DOMException && error.name === "AbortError";
    throw new BorkoError(timedOut ? "Borko predugo razmišlja." : "Veza nije uspjela.", 0);
  } finally {
    clearTimeout(timer);
  }
}
