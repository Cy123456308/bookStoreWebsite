// Run with Node 22.6+ from bookstore: node --experimental-strip-types --test scripts/test-text-size.mjs
import test from 'node:test'
import assert from 'node:assert/strict'
import { decodeText, editText, encodeText, sizedLines, textRuns } from '../frontend/src/textSize.ts'

test('legacy text and literal formatting markers survive editing', () => {
  const text = '新刊\n<案内> & お知らせ'
  assert.equal(encodeText(decodeText(text)), text)
  for (const raw of ['[[hg-size:0=500]]abc', '[[hg-size:2=20,1=16]]abc', '[[hg-size:8=24]]abc']) {
    assert.equal(decodeText(raw).text, raw)
  }
  const literal = '[[hg-size:0=20]]abc'
  assert.equal(decodeText(encodeText(editText(decodeText(), literal, literal.length, 0))).text, literal)
})

test('selected sizes survive reload, overlap and reset', () => {
  const original = decodeText('あ📚新刊です')
  original.sizes.fill(18)
  original.sizes.fill(24, 1, 5)
  const saved = encodeText(original)
  assert.deepEqual(decodeText(saved), original)
  assert.deepEqual(textRuns(saved), [
    {text:'あ', size:18}, {text:'📚新刊', size:24}, {text:'です', size:18},
  ])
  original.sizes.fill(0)
  assert.equal(encodeText(original), original.text)
})

test('typing, paste, replacement and deletion keep surrounding sizes', () => {
  const initial = editText(decodeText(), '本本本', 3, 16)
  initial.sizes[1] = 24
  const inserted = editText(initial, '本本本本', 2, 0)
  assert.deepEqual(inserted.sizes, [16, 16, 24, 16])
  const pasted = editText(initial, '本文字列本', 4, 0)
  assert.deepEqual(pasted.sizes, [16, 24, 24, 24, 16])
  assert.deepEqual(editText(pasted, '本本', 1, 0).sizes, [16,16])
})

test('rights list retains formatting across line boundaries', () => {
  const draft = decodeText('出版\r\n代理\n\n翻訳')
  draft.sizes.fill(20, 1, 8)
  assert.deepEqual(sizedLines(encodeText(draft)).map(textRuns), [
    [{text:'出',size:0},{text:'版',size:20}],
    [{text:'代理',size:20}],
    [{text:'翻',size:20},{text:'訳',size:0}],
  ])
})
