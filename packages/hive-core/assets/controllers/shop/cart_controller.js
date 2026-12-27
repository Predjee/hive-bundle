import { Controller } from "@hotwired/stimulus"
import { controlFor, focusKeyOf } from "../catalog/live_search.js"

// Around the cart's Turbo frame: a changed number is sent at once, and the visitor keeps their place when the cart is
// drawn again. Without JavaScript the button sends the numbers.
export default class extends Controller {
  static targets = ["submit"]

  submitTargetConnected(button) {
    button.hidden = true
  }

  change(event) {
    const control = event.target
    if (control.form && control.value !== "" && control.checkValidity()) control.form.requestSubmit()
  }

  // Turbo switches the pressed button off while it sends, which takes the focus away, so the button is noted first.
  send(event) {
    this.focusKey = focusKeyOf(event.submitter ?? document.activeElement)
  }

  // Whoever moved on meanwhile stays where they are.
  remember() {
    const active = document.activeElement
    if (active === null || active === document.body) return

    this.focusKey = this.element.contains(active) ? focusKeyOf(active) : null
  }

  // Back to the control the visitor was on; to the cart itself when that line is gone.
  render() {
    if (this.focusKey === null || this.focusKey === undefined) return

    const control = controlFor(this.element, this.focusKey) ?? this.element
    control.focus()
  }
}
