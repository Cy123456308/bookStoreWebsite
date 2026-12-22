export const fontSizes = [12, 14, 16, 18, 20, 22, 24, 28, 32, 36]

// Offsets use UTF-16, like textarea.selectionStart. Only styled fields need a
// header. Store changes in size, never HTML, in the existing text column.
const header = /^\[\[hg-size:([\d=,]+)\]\]/
export interface SizedText { text: string; sizes: number[] }

export function decodeText(value = ''): SizedText {
  const raw = (value || '').replace(/\r\n?/g, '\n')
  const match = header.exec(raw)
  if (match) {
    const text = raw.slice(match[0].length)
    const sizes = new Array<number>(text.length).fill(0)
    let end = text.length
    for (const token of match[1].split(',').reverse()) {
      const [start, size] = token.split('=').map(Number)
      if (!/^\d+=\d+$/.test(token) || start >= end || (size !== 0 && !fontSizes.includes(size))) {
        return { text: raw, sizes: new Array(raw.length).fill(0) }
      }
      sizes.fill(size, start, end)
      end = start
    }
    return { text, sizes }
  }
  return { text: raw, sizes: new Array(raw.length).fill(0) }
}

export function encodeText({ text, sizes }: SizedText): string {
  const changes: string[] = []
  for (let i = 0; i < text.length; i++) {
    if (sizes[i] !== (sizes[i - 1] ?? 0)) changes.push(i + '=' + sizes[i])
  }
  if (!changes.length && header.test(text)) changes.push('0=0')
  return changes.length ? '[[hg-size:' + changes.join(',') + ']]' + text : text
}

export function textRuns(value: string) {
  const { text, sizes } = decodeText(value)
  const runs = []
  for (let i = 0; i < text.length;) {
    const start = i++
    while (i < text.length && sizes[i] === sizes[start]) i++
    runs.push({ text: text.slice(start, i), size: sizes[start] })
  }
  return runs
}

export function sizedLines(value: string) {
  const { text, sizes } = decodeText(value)
  let offset = 0
  return text.split('\n').map(line => {
    const start = offset
    offset += line.length + 1
    return encodeText({ text: line, sizes: sizes.slice(start, offset - 1) })
  }).filter(Boolean)
}

// Anchor the diff at the caret so repeated characters, paste and IME
// replacement preserve the sizes of untouched characters.
export function editText(old: SizedText, text: string, caret: number, emptySize: number): SizedText {
  let start = 0
  const prefixLimit = caret - Math.max(0, text.length - old.text.length)
  while (start < prefixLimit && start < old.text.length && old.text[start] === text[start]) start++
  let end = old.text.length
  let nextEnd = text.length
  while (nextEnd > caret && end > start && old.text[end - 1] === text[nextEnd - 1]) {
    end--
    nextEnd--
  }
  const size = (end > start ? old.sizes[start] : old.sizes[start - 1]) ?? old.sizes[start] ?? emptySize
  const inserted = new Array<number>(nextEnd - start).fill(size)
  return { text, sizes: old.sizes.slice(0, start).concat(inserted, old.sizes.slice(end)) }
}
