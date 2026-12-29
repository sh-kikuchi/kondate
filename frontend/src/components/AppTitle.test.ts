import { existsSync, readFileSync } from 'node:fs'
import { mount } from '@vue/test-utils'
import { afterEach, expect, test, vi } from 'vitest'
import config from '../../vite.config'
import AppTitle from './AppTitle.vue'

afterEach(() => vi.unstubAllEnvs())

test('名前の横に、アイコンを出す', () => {
  const title = mount(AppTitle)
  expect(title.get('h1').text()).toBe('kondate')
  // 名前と同じ意味の絵なので、読み上げの対象から外す
  expect(title.get('img').attributes()).toMatchObject({ src: '/favicon.svg', alt: '' })
})

test.each([
  ['icon', '/favicon.svg'],
  ['apple-touch-icon', '/apple-touch-icon.png'],
])('index.html の %s は、実際にある画像を指す', (rel, href) => {
  const page = new DOMParser().parseFromString(readFileSync('index.html', 'utf8'), 'text/html')
  expect(page.querySelector(`link[rel="${rel}"]`)?.getAttribute('href')).toBe(href)
  expect(existsSync(`public${href}`)).toBe(true)
})

test('どのフォルダに置いても、アイコンを読める', () => {
  expect(config).toMatchObject({ base: './' })

  vi.stubEnv('BASE_URL', './')
  expect(mount(AppTitle).get('img').attributes('src')).toBe('./favicon.svg')
})
