import { $, isSafeUrl } from "./dom.js";
import { askBorko, BorkoError } from "./chat-api.js";
import { trackArticleClick } from "./track.js";

const RATE_LIMITED = 429;
const UNAVAILABLE = "Ups! Borko je trenutno na kratkoj pauzi i ne može odgovarati. Uskoro sam opet tu za tebe, pokušaj ponovno malo kasnije. 🎄";

export function initChat({ chat: chatConfig }) {
  const chat = $("#chat");
  const askHero = $("#askHero");
  const form = $("#chatForm");
  const input = $("#question");
  const messages = $("#messages");
  let history = [];
  let busy = false;

  function setOpen(open) {
    chat.classList.toggle("open", open);
    askHero.setAttribute("aria-expanded", String(open));
  }
  function openChat() {
    $("#tree").scrollIntoView({ behavior: "smooth", block: "center" });
    setOpen(true);
    input.focus({ preventScroll: true });
  }
  function closeChat() {
    setOpen(false);
    askHero.focus({ preventScroll: true });
  }

  function bubble(text, className = "") {
    const b = document.createElement("div");
    b.className = `bubble ${className}`.trim();
    b.textContent = text;
    messages.append(b);
    messages.scrollTop = messages.scrollHeight;
    return b;
  }
  /** Preporuka iz AI odgovora: prava poveznica na članak (otvara se u novoj kartici, razgovor ostaje). */
  function articleLink(target, item) {
    if (!isSafeUrl(item.url) || typeof item.title !== "string") return;
    const a = document.createElement("a");
    a.className = "chat-link";
    a.href = item.url;
    a.target = "_blank";
    a.rel = "noopener";
    const portal = document.createElement("small");
    portal.textContent = String(item.portal || "");
    const title = document.createElement("span");
    title.textContent = `${item.title} ↗`;
    a.append(portal, title);
    a.addEventListener("click", () => trackArticleClick(a.href));
    target.append(a);
  }

  /** Preporuka proizvoda partnera (plaćena suradnja), označena kao takva; otvara se u novoj kartici. */
  function productLink(target, product) {
    if (!product || !isSafeUrl(product.url) || typeof product.title !== "string") return;
    const a = document.createElement("a");
    a.className = "chat-link chat-product";
    a.href = product.url;
    a.target = "_blank";
    a.rel = "noopener sponsored";
    if (isSafeUrl(product.image)) {
      const img = document.createElement("img");
      img.src = product.image;
      img.alt = "";
      img.width = 48;
      img.height = 48;
      img.loading = "lazy";
      a.append(img);
    }
    const text = document.createElement("div");
    const label = document.createElement("small");
    label.textContent = `Preporuka partnera · ${String(product.shop || "")}`;
    const title = document.createElement("span");
    title.textContent = `${product.title} ↗`;
    text.append(label, title);
    if (typeof product.price === "string" && product.price) {
      const price = document.createElement("strong");
      price.textContent = product.price;
      text.append(price);
    }
    a.append(text);
    target.append(a);
  }

  /** Izvor podataka u odgovoru (DHMZ prognoza: licenca traži navođenje izvora). */
  function sourceLine(target, source) {
    if (!source || typeof source.label !== "string" || !isSafeUrl(source.url)) return;
    const a = document.createElement("a");
    a.className = "chat-source";
    a.href = source.url;
    a.target = "_blank";
    a.rel = "noopener";
    a.textContent = source.label;
    target.append(a);
  }

  function setBusy(value) {
    busy = value;
    chat.setAttribute("aria-busy", String(value));
    form.querySelector(".send").disabled = value;
    chat.querySelectorAll("[data-query]").forEach((b) => { b.disabled = value; });
  }

  async function answerFromAi(question) {
    history = [...history, { role: "user", content: question }];
    const typing = bubble("Borko razmišlja…", "typing");
    setBusy(true);
    try {
      const { reply, items, products, source } = await askBorko(chatConfig, history);
      typing.remove();
      const b = bubble(reply);
      items.forEach((item) => articleLink(b, item));
      products.forEach((product) => productLink(b, product));
      sourceLine(b, source);
      history = [...history, { role: "assistant", content: reply }];
    } catch (error) {
      typing.remove();
      history = history.slice(0, -1); // neodgovoreno pitanje ne ide u povijest
      if (error instanceof BorkoError && error.status === RATE_LIMITED) {
        bubble(error.message);
      } else {
        bubble(UNAVAILABLE);
      }
    } finally {
      setBusy(false);
      messages.scrollTop = messages.scrollHeight;
    }
  }

  function answer(q) {
    const question = q.trim();
    if (!question || busy) return;
    bubble(question, "user");
    // Bez AI-ja (nema ključa ili Borko nije uključen na postu) nema zamjenskih odgovora.
    if (chatConfig.enabled) {
      answerFromAi(question);
    } else {
      bubble(UNAVAILABLE);
    }
  }

  askHero.addEventListener("click", openChat);
  $("#closeChat").addEventListener("click", closeChat);
  document.addEventListener("keydown", (e) => {
    // Escape u otvorenom prozoru članka zatvara samo prozor.
    if (e.key === "Escape" && chat.classList.contains("open") && !$("#detail").open) closeChat();
  });
  form.addEventListener("submit", (e) => {
    e.preventDefault();
    answer(input.value);
    input.value = "";
  });
  document.querySelectorAll("[data-query]").forEach((b) => b.addEventListener("click", () => answer(b.dataset.query)));
}
