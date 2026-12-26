import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { failure, requests, stubFetch } from '../testing'
import PasswordForm from './PasswordForm.vue'

async function submit(values: [string, string, string], ...responses: Response[]) {
  const mock = stubFetch(...responses)
  const wrapper = mount(PasswordForm)
  const inputs = wrapper.findAll('input')
  for (const [index, value] of values.entries()) {
    await inputs[index]!.setValue(value)
  }
  await wrapper.get('form').trigger('submit')
  await flushPromises()
  return { wrapper, mock, left: inputs.map((input) => (input.element as HTMLInputElement).value) }
}

describe('PasswordForm', () => {
  it('F9-6 今のパスワードと新しいパスワードを送り、変えたと伝える', async () => {
    const { wrapper, mock, left } = await submit(['old-pass', 'new-password', 'new-password'], Response.json({ changed: true }))

    expect(requests(mock)).toEqual([['PUT', 'password', { current_password: 'old-pass', new_password: 'new-password' }]])
    expect(wrapper.get('[role="status"]').text()).toBe('パスワードを変えました。')
    expect(left).toEqual(['', '', ''])
    expect(wrapper.findAll('input').every((input) => input.attributes('type') === 'password')).toBe(true)
  })

  it('確認の入力が違えば、送らない', async () => {
    const { wrapper, mock } = await submit(['old-pass', 'new-password', 'new-passwerd'])

    expect(mock).not.toHaveBeenCalled()
    expect(wrapper.get('[role="alert"]').text()).toContain('確認用と違います')
  })

  it('断られたら、理由を出す', async () => {
    const { wrapper } = await submit(['wrong', 'new-password', 'new-password'], failure(403, '今のパスワードが違います。'))

    expect(wrapper.get('[role="alert"]').text()).toBe('今のパスワードが違います。')
    expect(wrapper.find('[role="status"]').exists()).toBe(false)
  })
})
