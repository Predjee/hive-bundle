// Prices never depend on uploads, so files are not sent with every preview.
export function withoutFiles(data, fileInputNames) {
  fileInputNames.forEach((name) => data.delete(name))

  return data
}

const TYPING_PAUSE_MS = 250
const TYPED_INPUT_TYPES = new Set(["text", "number", "email", "tel", "search", "url"])

// Typing fires an input event per key, so only that waits for a pause; a click or a pick refreshes at once.
export function previewDelay(event) {
  const field = event?.target
  if (event?.type !== "input" || !field) return 0

  return field.tagName === "TEXTAREA" || TYPED_INPUT_TYPES.has(field.type) ? TYPING_PAUSE_MS : 0
}

// What the visitor answered before the script was there, or what the browser filled in again on the way back.
export function changedSinceRender(fields) {
  return Array.from(fields).some((field) => {
    if (field.tagName === "SELECT") {
      return Array.from(field.options).some((option) => option.selected !== option.defaultSelected && (option.defaultSelected || field.selectedIndex > 0 || field.multiple))
    }
    if (field.type === "checkbox" || field.type === "radio") return field.checked !== field.defaultChecked
    if (["file", "hidden", "submit", "button"].includes(field.type)) return false

    return field.defaultValue !== undefined && field.value !== field.defaultValue
  })
}
