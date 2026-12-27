import { Controller } from "@hotwired/stimulus"
import { browserStorage, narrowed, remember, remembered } from "./fit_memory.js"

// Above a product list. Remembers what the list is narrowed to, and on a category narrows it to the one remembered; *Show
// everything* stays in the address, so the visitor can leave it.
export default class extends Controller {
  static values = { code: String, follows: Boolean }

  connect() {
    const chosen = this.element.querySelector(":scope > [data-fit-item]")?.dataset.fitItem
    const storage = browserStorage()
    if (chosen) {
      remember(storage, this.codeValue, chosen)
      return
    }
    const address = this.followsValue ? narrowed(window.location.href, this.codeValue, remembered(storage, this.codeValue)) : null
    const frame = this.element.closest("turbo-frame")
    if (address !== null && frame) frame.src = address
  }
}
