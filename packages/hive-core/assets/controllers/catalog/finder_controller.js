import { Controller } from "@hotwired/stimulus"
import { browserStorage, remember, remembered } from "./fit_memory.js"

// On a finder's Turbo frame. An answer asks the next question at once; the one found is remembered in the browser, so a finder
// elsewhere starts with it.
export default class extends Controller {
  static targets = ["submit"]
  static values = { code: String, url: String }

  connect() {
    const found = this.element.querySelector("[data-fit-item]")?.dataset.fitItem
    if (found) {
      remember(browserStorage(), this.codeValue, found)
      return
    }
    const item = remembered(browserStorage(), this.codeValue)
    if (item === null || this.element.dataset.fitAsked) return
    // Once: a remembered one that is gone from the catalogue gives the questions again.
    this.element.dataset.fitAsked = "true"
    this.element.src = `${this.urlValue}${this.urlValue.includes("?") ? "&" : "?"}item=${encodeURIComponent(item)}`
    this.element.addEventListener("turbo:frame-load", () => this.settle(), { once: true })
  }

  submitTargetConnected(button) {
    button.hidden = true
  }

  answer(event) {
    if (event.target.tagName !== "SELECT") return
    event.stopPropagation()
    this.focusName = event.target.name
    this.element.addEventListener("turbo:frame-load", () => this.settle(), { once: true })
    event.target.form.requestSubmit()
  }

  forget() {
    remember(browserStorage(), this.codeValue, null)
  }

  // The frame stays while its content is drawn again, so this controller does too.
  settle() {
    const found = this.element.querySelector("[data-fit-item]")?.dataset.fitItem ?? null
    remember(browserStorage(), this.codeValue, found)
    if (!this.focusName) return
    // To the question after the one answered, else to what was found.
    const fields = Array.from(this.element.querySelectorAll("select"))
    const next = fields[fields.findIndex((field) => field.name === this.focusName) + 1] ?? this.element.querySelector("[data-fit-item] a")
    next?.focus()
    this.focusName = null
  }
}
