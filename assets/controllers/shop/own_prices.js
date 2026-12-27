export const MOST_AT_ONCE = 60

export function questions(url, keys) {
  const parts = [...new Set(keys)].map((key) => `of[]=${encodeURIComponent(key)}`)
  const all = []
  while (parts.length > 0) all.push(`${url}?${parts.splice(0, MOST_AT_ONCE).join("&")}`)

  return all
}
