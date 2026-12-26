import { globSync, readFileSync } from 'node:fs'
import { expect, test } from 'vitest'

const css = readFileSync('src/theme.css', 'utf8')

/** theme.css に書いた色を、名前から取り出す。 */
function color(name: string): string {
  const found = css.match(new RegExp(`--${name}: (#[0-9a-f]{6});`))?.[1]
  if (!found) {
    throw new Error(`${name} の色がありません`)
  }
  return found
}

/** 色の明るさ（WCAGの相対輝度）を返す。 */
function luminance(hex: string): number {
  const [r = 0, g = 0, b = 0] = [1, 3, 5]
    .map((start) => parseInt(hex.slice(start, start + 2), 16) / 255)
    .map((value) => (value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4))
  return 0.2126 * r + 0.7152 * g + 0.0722 * b
}

function contrast(one: string, other: string): number {
  const [dark = 0, light = 0] = [luminance(one), luminance(other)].sort((a, b) => a - b)
  return (light + 0.05) / (dark + 0.05)
}

test.each([
  ['ink', 'paper'],
  ['ink', 'card'],
  ['ink', 'main-soft'],
  ['main', 'paper'],
  ['main', 'card'],
  ['on-main', 'main'],
  ['on-notice', 'notice'],
  ['error', 'paper'],
  ['error', 'card'],
  ['on-disabled', 'disabled'],
])('文字の色 %s は、背景 %s の上で読める', (text, background) => {
  expect(contrast(color(text), color(background))).toBeGreaterThanOrEqual(4.5)
})

test('入力欄の枠は、背景と見分けられる', () => {
  expect(contrast(color('field-line'), color('paper'))).toBeGreaterThanOrEqual(3)
})

test('画面のコードに、色を直接書かない', () => {
  const files = globSync('src/**/*.vue')
  expect(files.length).toBeGreaterThan(0)
  expect(files.filter((file) => /#[0-9a-f]{3,8}\b/i.test(readFileSync(file, 'utf8').split('<style')[1] ?? ''))).toEqual([])
})
