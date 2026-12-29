import { Controller } from "@hotwired/stimulus"
import { stepped } from "./count.js"

/** How many of one ticket: buttons beside the number, for a thumb on a phone. */
export default class extends Controller {
  static targets = ["number", "button"]

  connect() {
    this.buttonTargets.forEach((button) => {
      button.hidden = false
    })
    this.element.classList.add("has-buttons")
    this.mark()
  }

  less() {
    this.step(-1)
  }

  more() {
    this.step(1)
  }

  step(by) {
    this.numberTarget.value = stepped(this.numberTarget, by)
    // Others listen to the number, such as the rules of the form.
    this.numberTarget.dispatchEvent(new Event("change", { bubbles: true }))
  }

  changed() {
    this.mark()
    // What a group of rows says when it changes, so the overview of what it costs follows.
    this.dispatch("change", { prefix: "hive-repeatable" })
  }

  mark() {
    const count = Number(this.numberTarget.value) || 0
    this.element.closest("[data-offer]")?.classList.toggle("is-chosen", count > 0)
    const [less, more] = this.buttonTargets
    less.disabled = count <= Number(this.numberTarget.min)
    more.disabled = this.numberTarget.max !== "" && count >= Number(this.numberTarget.max)
  }
}
