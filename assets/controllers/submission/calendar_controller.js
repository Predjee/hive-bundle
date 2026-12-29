import { Controller } from "@hotwired/stimulus"

/** One month at a time, and the times of the day somebody opened. Without it every month and every time is there. */
export default class extends Controller {
  static targets = ["month", "button", "day", "times"]

  connect() {
    const chosen = this.element.querySelector("input:checked:not([value=''])")
    const ofTimes = this.timesTargets.find((times) => times.contains(chosen))
    const day = this.dayTargets.find((button) => button.dataset.day === ofTimes?.dataset.day)
    this.show(Math.max(0, this.monthTargets.findIndex((month) => month.contains(day ?? chosen))))
    this.openDay(ofTimes?.dataset.day ?? null)
    this.element.classList.add("is-paged")
  }

  back() {
    this.show(this.shown - 1, true)
  }

  on() {
    this.show(this.shown + 1, true)
  }

  show(index, moves = false) {
    this.shown = Math.min(Math.max(index, 0), this.monthTargets.length - 1)
    this.monthTargets.forEach((month, at) => {
      month.hidden = at !== this.shown
      const [back, on] = this.buttonTargets.filter((button) => month.contains(button))
      back.hidden = on.hidden = this.monthTargets.length === 1
      back.disabled = at === 0
      on.disabled = at === this.monthTargets.length - 1
    })
    if (moves) {
      // The button that was pressed is gone with its month.
      this.monthTargets[this.shown].querySelector("[tabindex]").focus()
    }
  }

  open(event) {
    this.openDay(event.currentTarget.dataset.day)
    this.timesTargets.find((times) => !times.hidden)?.scrollIntoView({ block: "nearest" })
  }

  openDay(day) {
    this.dayTargets.forEach((button) => button.setAttribute("aria-pressed", button.dataset.day === day ? "true" : "false"))
    this.timesTargets.forEach((times) => {
      times.hidden = times.dataset.day !== day
    })
  }
}
