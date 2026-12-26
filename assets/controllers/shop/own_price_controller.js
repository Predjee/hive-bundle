import { Controller } from "@hotwired/stimulus"
import { questions } from "./own_prices.js"

let waiting = []

// Some visitors pay another price than the page, the same for everybody, says. Without an answer that one stays; the cart is always right.
export default class extends Controller {
  static values = { url: String, key: String }

  connect() {
    waiting.push(this)
    if (waiting.length === 1) setTimeout(ask)
  }

  show(html) {
    const price = new DOMParser().parseFromString(html, "text/html").body.firstElementChild
    if (price && this.element.isConnected) this.element.replaceWith(document.importNode(price, true))
  }
}

async function ask() {
  const asking = waiting
  waiting = []
  for (const address of questions(asking[0].urlValue, asking.map((one) => one.keyValue))) {
    try {
      const response = await fetch(address, { headers: { Accept: "application/json" } })
      const prices = response.ok ? await response.json() : {}
      asking.filter((one) => prices[one.keyValue]).forEach((one) => one.show(prices[one.keyValue]))
    } catch {
      return
    }
  }
}
