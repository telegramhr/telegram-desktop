/** Čita podatke priča koje content.php ispiše u <script type="application/json">. */
export function loadStories() {
  const node = document.getElementById("telemach-data");
  if (!node) return [];

  try {
    const parsed = JSON.parse(node.textContent);
    return Array.isArray(parsed) ? parsed : [];
  } catch (error) {
    console.error("[telemach] Neispravni podaci priča", error);
    return [];
  }
}
