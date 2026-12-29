import { choiceOf, dateOf, isYes } from "./rows.js"

const inputsOf = (row, name) => Array.from(row.querySelectorAll("[name]")).filter((el) => el.name.endsWith(`[${name}]`) || el.name.endsWith(`[${name}][]`))

const labelOf = (input) => input.closest("label")?.textContent ?? ""

const changed = (input) => input.dispatchEvent(new Event("change", { bubbles: true }))

function choose(inputs, text) {
  const [first] = inputs
  const choices = first.tagName === "SELECT"
    ? Array.from(first.options).filter((option) => option.value !== "" && !option.disabled).map((option) => ({ value: option.value, label: option.textContent }))
    : inputs.filter((input) => !input.disabled).map((input) => ({ value: input.value, label: labelOf(input) }))
  const value = choiceOf(text, choices)

  if (value === null) return false
  if (first.tagName === "SELECT") {
    first.value = value
  } else {
    inputs.find((input) => input.value === value).checked = true
  }

  return true
}

// Whether the answer fits: a choice that is not there stays open, for somebody to choose.
export function answer(row, name, text) {
  const inputs = inputsOf(row, name).filter((input) => input.type !== "hidden")
  const [first] = inputs
  if (first === undefined) return true

  let fits = true
  if (first.tagName === "SELECT" || first.type === "radio" || (first.type === "checkbox" && inputs.length > 1)) {
    fits = choose(inputs, text)
  } else if (first.type === "checkbox") {
    first.checked = isYes(text)
  } else {
    first.value = first.type === "date" ? dateOf(text) : text
  }
  changed(first)

  return fits
}

export const isEmpty = (row) => Array.from(row.querySelectorAll("input, select, textarea")).every((el) => (["checkbox", "radio"].includes(el.type) ? !el.checked : el.type === "hidden" || el.value === "" || el.tagName === "SELECT"))
