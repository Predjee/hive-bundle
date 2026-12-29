// A list out of a spreadsheet or a file, as rows of answers. No DOM, so node tests cover it.

const plain = (text) => String(text ?? "").normalize("NFD").replace(/\p{M}/gu, "").trim().toLowerCase()

const SEPARATORS = ["\t", ";", ","]

// A spreadsheet copies tabs. A file has what the most lines agree on.
function separatorOf(text) {
  const [line] = text.split("\n")

  return SEPARATORS.reduce((best, one) => (line.split(one).length > line.split(best).length ? one : best), "\t")
}

// Cells, also those between quotes with a separator or a new line in them.
export function cellsOf(text) {
  const clean = text.replace(/^\uFEFF/, "").replace(/\r\n?/g, "\n").replace(/\n+$/, "")
  const separator = separatorOf(clean)
  const lines = [[""]]
  let quoted = false

  for (let at = 0; at < clean.length; at += 1) {
    const sign = clean[at]
    const cells = lines[lines.length - 1]
    const last = cells.length - 1

    if (quoted && sign === '"' && clean[at + 1] === '"') {
      cells[last] += sign
      at += 1
    } else if (sign === '"' && (quoted || cells[last] === "")) {
      quoted = !quoted
    } else if (!quoted && sign === separator) {
      cells.push("")
    } else if (!quoted && sign === "\n") {
      lines.push([""])
    } else {
      cells[last] += sign
    }
  }

  return lines.map((cells) => cells.map((cell) => cell.trim())).filter((cells) => cells.some(Boolean))
}

// By the names in the first line when it has any, else in the order of the questions.
export function rowsOf(text, columns) {
  const lines = cellsOf(text)
  const named = (lines[0] ?? []).map((cell) => columns.find((column) => [column.label, column.name].some((name) => plain(name) === plain(cell)))?.name ?? null)
  const hasNames = named.some(Boolean)
  const order = hasNames ? named : columns.map((column) => column.name)

  return lines.slice(hasNames ? 1 : 0).map((cells) => Object.fromEntries(order.map((name, index) => [name, cells[index] ?? ""]).filter(([name, value]) => name !== null && value !== "")))
}

// `5 km` for the choice "5 km – € 7.50": what it is called, how it is stored or how it starts.
export function choiceOf(text, choices) {
  const wanted = plain(text)

  return (choices.find((choice) => plain(choice.label) === wanted || plain(choice.value) === wanted) ?? choices.find((choice) => plain(choice.label).startsWith(wanted)))?.value ?? null
}

// `2-5-2015` as a date field stores it: the day first, as nobody writes the month first who copies from here.
export function dateOf(text) {
  const [, day, month, year] = text.match(/^(\d{1,2})[-/. ](\d{1,2})[-/. ](\d{4})$/) ?? []

  return year === undefined ? text : `${year}-${month.padStart(2, "0")}-${day.padStart(2, "0")}`
}

export const isYes = (text) => ["x", "1", "ja", "yes", "y", "j", "true", "oui", "si"].includes(plain(text))
