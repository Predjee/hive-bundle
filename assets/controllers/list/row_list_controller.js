import { Controller } from "@hotwired/stimulus"
import { answer, isEmpty } from "./fill.js"
import { rowsOf } from "./rows.js"

// Fills the rows of the group around it with a list from a spreadsheet or a file. The file stays in the browser.
export default class extends Controller {
  static targets = ["text", "said"]
  static values = { columns: Array, most: Number }

  connect() {
    this.element.hidden = false
  }

  get group() {
    return this.application.getControllerForElementAndIdentifier(this.element.closest("[data-controller~='hive-repeatable']"), "hive-repeatable")
  }

  readFile({ target }) {
    target.files[0]?.text().then((text) => {
      this.textTarget.value = text
      this.take()
      target.value = ""
    })
  }

  // One row per line. What is there already stays; an empty row is filled first.
  take() {
    const { group } = this
    const rows = rowsOf(this.textTarget.value, this.columnsValue)
    const free = group.rowTargets.filter(isEmpty)
    const room = Math.max(0, this.mostValue - group.rowTargets.length + free.length)
    const wrong = rows.slice(0, room).flatMap((answers, index) => {
      if (free.length === 0) group.insertRow()
      const row = free.shift() ?? group.rowTargets.at(-1)

      return Object.entries(answers).filter(([name, text]) => !answer(row, name, text)).map(([, text]) => `${index + 1}: ${text}`)
    })

    this.say(Math.min(rows.length, room), rows.length - room, wrong)
    this.textTarget.value = ""
    group.dispatch("change")
  }

  say(added, left, wrong) {
    const { dataset } = this.saidTarget
    const words = [
      added === 0 ? dataset.none : dataset.added.replace("%count%", String(added)),
      left > 0 && dataset.tooMany.replace("%count%", String(left)).replace("%most%", String(this.mostValue)),
      wrong.length > 0 && `${dataset.unknown} ${wrong.slice(0, 10).join(", ")}${wrong.length > 10 ? "…" : ""}`
    ]

    this.saidTarget.textContent = words.filter(Boolean).join(" ")
  }
}
