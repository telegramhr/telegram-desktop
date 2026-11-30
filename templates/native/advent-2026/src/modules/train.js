import { $, reducedMotion } from "./dom.js";

const TRIP_MS = 65000; // jedan smjer
const MAX_FRAME_MS = 64;
const LOOKAHEAD = 16;
const TURN_SMOOTHING_MS = 85;

/** Vlak vozi po #route, ostaje uspravan i okreće se horizontalno; na kraju se vraća istom trasom. */
export function initTrain() {
  const route = $("#route");
  const train = $("#train");
  if (!route || !train) return;
  const length = route.getTotalLength();

  let travel = 0, direction = 1, facing = 1, displayFacing = 1, last = 0, inView = true;

  new IntersectionObserver((entries) => { inView = entries[0].isIntersecting; }, { rootMargin: "150px" }).observe($("#map"));

  function draw(dt = 16) {
    const d = travel * length;
    const p = route.getPointAtLength(d);
    const a = route.getPointAtLength(Math.max(0, d - LOOKAHEAD));
    const b = route.getPointAtLength(Math.min(length, d + LOOKAHEAD));
    const dx = (b.x - a.x) * direction;
    if (Math.abs(dx) > 2) facing = dx < 0 ? -1 : 1;
    displayFacing += (facing - displayFacing) * (1 - Math.exp(-dt / TURN_SMOOTHING_MS));
    train.setAttribute("transform", `translate(${p.x},${p.y}) scale(${displayFacing},1)`);
  }

  function frame(t) {
    const dt = last ? Math.min(t - last, MAX_FRAME_MS) : 0;
    last = t;
    if (inView && !document.hidden && !reducedMotion.matches) {
      travel += (direction * dt) / TRIP_MS;
      if (travel >= 1) { travel = 2 - travel; direction = -1; }
      else if (travel <= 0) { travel = -travel; direction = 1; }
      draw(dt);
    }
    requestAnimationFrame(frame);
  }

  draw();
  requestAnimationFrame(frame);
}
