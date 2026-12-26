import { Controller } from "@hotwired/stimulus"
import { TYPING_DELAY_MS, controlFor, focusKeyOf, timingOf } from "./live_search.js"

// Around a product list and the forms that narrow it, or a product's choices. Without JavaScript the forms submit
// and the links open as pages; with them each change or choice fills its Turbo frame, so only that part is drawn again.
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
    this.foldIsOpen = Boolean(control.closest("details")?.open)
    if (timing === "now") {
      control.form.requestSubmit()
      return
    }
    this.timer = setTimeout(() => control.form.requestSubmit(), TYPING_DELAY_MS)
  }

  // A link that redraws a frame, such as a variant's value, is found again by its focus key.
  follow(event) {
    const link = event.target.closest("[data-focus-key]")
    if (link) this.focusKey = focusKeyOf(link)
  }

  // After the frame is drawn: the filters still open, back to the control the visitor used, and the new count read out.
  render(event) {
    const fold = this.foldIsOpen ? event.target.querySelector("details") : null
    if (fold) fold.open = true
    const control = controlFor(event.target, this.focusKey ?? null)
    if (control && !control.contains(document.activeElement)) control.focus()
    if (this.hasStatusTarget) {
      this.statusTarget.textContent = this.hasCountTarget ? this.countTarget.textContent.trim() : ""
    }
  }
}
