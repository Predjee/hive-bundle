import { Controller } from "@hotwired/stimulus"
import { browserStorage, remembered } from "../catalog/fit_memory.js"

// On a line of the cart. Says so when it does not fit the car, printer or other thing the visitor chose before; it stays silent when
// it fits, when nothing was chosen and when the question fails.
export default class extends Controller {
  static values = { code: String, url: String }

  async connect() {
    const item = remembered(browserStorage(), this.codeValue)
    if (item === null) return
    try {
      const answer = await fetch(`${this.urlValue}&item=${encodeURIComponent(item)}`, { headers: { Accept: "text/html" } })
      if (!answer.ok) return
      const page = new DOMParser().parseFromString(await answer.text(), "text/html")
      this.element.textContent = page.querySelector("[data-fits='no'] [data-fit-text]")?.textContent.trim() ?? ""
    } catch {
      // Without an answer the cart works as before.
    }
  }
}
