import { $, isSafeUrl } from "./dom.js";
import { askBorko, BorkoError } from "./chat-api.js";
import { demoAnswer } from "./chat-demo.js";

const RATE_LIMITED = 429;

export function initChat({ stories, cities, chat: chatConfig, showStory, showCity }) {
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
  function action(target, label, onClick) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.textContent = label;
    btn.addEventListener("click", onClick);
    target.append(btn);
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
    target.append(a);
  }

  function setBusy(value) {
    busy = value;
    chat.setAttribute("aria-busy", String(value));
    form.querySelector(".send").disabled = value;
    chat.querySelectorAll("[data-query]").forEach((b) => { b.disabled = value; });
  }

  function answerFromDemo(question, intro) {
    const result = demoAnswer(question, { stories, cities });
    const b = bubble(intro ? `${intro} ${result.text}` : result.text);
    if (result.cityIndex >= 0) {
      action(b, `Otkrij ${cities[result.cityIndex].name} →`, () => showCity(result.cityIndex));
      return;
    }
    result.stories.forEach((s) => action(b, `${s.title} →`, () => showStory(s)));
    if (result.travel) {
      action(b, "Ukrcaj se u Adventski vodič →", () => {
        closeChat();
        location.hash = "adventski-vodic";
      });
    }
  }

  async function answerFromAi(question) {
    history = [...history, { role: "user", content: question }];
    const typing = bubble("Borko razmišlja…", "typing");
    setBusy(true);
    try {
      const { reply, items } = await askBorko(chatConfig, history);
      typing.remove();
      const b = bubble(reply);
      items.forEach((item) => articleLink(b, item));
      history = [...history, { role: "assistant", content: reply }];
    } catch (error) {
      typing.remove();
      history = history.slice(0, -1); // neodgovoreno pitanje ne ide u povijest
      if (error instanceof BorkoError && error.status === RATE_LIMITED) {
        bubble(error.message);
      } else {
        answerFromDemo(question, "Ups, trenutno ne mogu potražiti članke. Evo nekoliko ideja:");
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
    if (chatConfig.enabled) {
      answerFromAi(question);
    } else {
      answerFromDemo(question);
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
