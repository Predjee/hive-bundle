import { Controller } from "@hotwired/stimulus"
import { unitsIn } from "./cart_units.js"

// The link to the cart in the site's header. The page may come from a cache, so the number is read from the visitor's
// own cookie, again whenever part of the page is drawn anew.
export default class extends Controller {
  static targets = ["count"]
  static values = { cookie: String, label: String }

  connect() {
    this.show()
  }

  show() {
    const units = unitsIn(document.cookie, this.cookieValue)
    this.countTarget.textContent = String(units)
    this.countTarget.hidden = units === 0
    if (units === 0) {
      this.element.removeAttribute("aria-label")
    } else {
      this.element.setAttribute("aria-label", this.labelValue.replace("{count}", String(units)))
    }
  }
}
