import { Controller } from "@hotwired/stimulus"
import { fieldsFor } from "./own_texts.js"

// On a product the customer writes a text for: as many fields as units. What was written comes back when the number goes
// up again.
export default class extends Controller {
  static targets = ["units", "field", "number", "same"]
  static values = { most: Number }

  connect() {
    this.show()
  }

  show() {
    const fields = fieldsFor(this.unitsTarget.value, this.mostValue)
    if (fields === null) return

    while (this.fieldTargets.length < fields) this.add()
    this.fieldTargets.forEach((field, index) => {
      field.hidden = index >= fields
      field.querySelector("input").disabled = field.hidden
    })
    this.numberTargets.forEach((number, index) => { number.textContent = fields > 1 ? String(index + 1) : "" })
    this.sameTarget.hidden = Number(this.unitsTarget.value) <= this.mostValue
  }

  add() {
    const fields = this.fieldTargets
    const field = fields[0].cloneNode(true)
    const input = field.querySelector("input")
    input.value = ""
    input.dataset.focusKey = `text-${fields.length + 1}`
    fields[fields.length - 1].after(field)
  }
}
