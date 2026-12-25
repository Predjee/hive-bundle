import { Controller } from "@hotwired/stimulus"
import { boxesOf, handlesOf, percentOf } from "./range_slider.js"

// A number filter the editor shows as a slider: two native range handles over the From and To boxes. The boxes stay
// the form's fields, so the page works without JavaScript and the live search filters as the visitor pauses.
export default class extends Controller {
  static targets = ["track", "min", "max"]
  static values = { lowest: Number, highest: Number, handleClass: String }

  connect() {
    const [low, high] = handlesOf(this.minTarget.value, this.maxTarget.value, this.lowestValue, this.highestValue)
    this.low = this.handle(this.minTarget, low)
    this.high = this.handle(this.maxTarget, high)
    this.trackTarget.replaceChildren(this.low, this.high)
    this.follow = () => this.fromBoxes()
    this.minTarget.addEventListener("change", this.follow)
    this.maxTarget.addEventListener("change", this.follow)
    this.paint()
  }

  disconnect() {
    this.minTarget.removeEventListener("change", this.follow)
    this.maxTarget.removeEventListener("change", this.follow)
  }

  handle(box, value) {
    const input = document.createElement("input")
    input.type = "range"
    input.min = String(this.lowestValue)
    input.max = String(this.highestValue)
    input.step = "1"
    input.value = String(value)
    input.className = this.handleClassValue
    input.setAttribute("aria-label", box.getAttribute("aria-label") ?? "")
    // So focus comes back to this handle once the list is drawn again.
    input.dataset.focusKey = `${box.name}:slider`
    // Before the live search hears this input bubble up and waits for the visitor to pause.
    input.addEventListener("input", () => this.slide(input))

    return input
  }

  slide(input) {
    // The handles never cross.
    if (input === this.low && Number(this.low.value) > Number(this.high.value)) this.low.value = this.high.value
    if (input === this.high && Number(this.high.value) < Number(this.low.value)) this.high.value = this.low.value
    const [min, max] = boxesOf(Number(this.low.value), Number(this.high.value), this.lowestValue, this.highestValue)
    this.minTarget.value = min
    this.maxTarget.value = max
    this.paint()
  }

  fromBoxes() {
    const [low, high] = handlesOf(this.minTarget.value, this.maxTarget.value, this.lowestValue, this.highestValue)
    this.low.value = String(low)
    this.high.value = String(high)
    this.paint()
  }

  paint() {
    this.trackTarget.style.setProperty("--hive-range-from", `${percentOf(Number(this.low.value), this.lowestValue, this.highestValue)}%`)
    this.trackTarget.style.setProperty("--hive-range-to", `${percentOf(Number(this.high.value), this.lowestValue, this.highestValue)}%`)
  }
}
