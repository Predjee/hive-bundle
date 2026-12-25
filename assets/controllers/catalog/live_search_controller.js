import { Controller } from "@hotwired/stimulus"
import { TYPING_DELAY_MS, controlFor, focusKeyOf, timingOf } from "./live_search.js"

// Around a product list and the forms that narrow it. Without JavaScript the forms submit as pages; with it each
// change submits into the list's Turbo frame, so only the list is drawn again.
export default class extends Controller {
  static targets = ["count", "status", "submit"]

  // Every change already filters, so a button to filter would only suggest it is needed.
  submitTargetConnected(button) {
    button.hidden = true
  }

  disconnect() {
    clearTimeout(this.timer)
  }

  change(event) {
    const control = event.target
    const timing = timingOf(control)
    // A choice answers on change, typing on input, so a ticked box is not sent twice.
    const due = timing === "now" ? event.type === "change" : timing === "later" && event.type === "input"
    if (!due || !control.form) return

    clearTimeout(this.timer)
    this.focusKey = focusKeyOf(control)
    if (timing === "now") {
      control.form.requestSubmit()
      return
    }
    this.timer = setTimeout(() => control.form.requestSubmit(), TYPING_DELAY_MS)
  }

  // After the frame is drawn: back to the control the visitor used, and the new count read out.
  render(event) {
    const control = controlFor(event.target, this.focusKey ?? null)
    if (control && !control.contains(document.activeElement)) control.focus()
    if (this.hasStatusTarget) {
      this.statusTarget.textContent = this.hasCountTarget ? this.countTarget.textContent.trim() : ""
    }
  }
}
