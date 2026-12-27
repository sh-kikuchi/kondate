import { api } from './client'
import type { Verdict } from './recipes'

export type Kind = 'allergy' | 'dislike'

export const KIND_NAMES: Record<Kind, string> = { allergy: 'アレルギー', dislike: '好き嫌い' }

export interface AvoidedWord {
  id: number
  word: string
  verdict: Verdict
}

export interface AvoidedIngredient {
  id: number
  name: string
  kind: Kind
  words: AvoidedWord[]
}

export async function fetchAvoidedIngredients(): Promise<AvoidedIngredient[]> {
  return (await api<{ avoided_ingredients: AvoidedIngredient[] }>('GET', 'avoided_ingredients')).avoided_ingredients
}

export const addAvoidedIngredient = (name: string, kind: Kind) => api('POST', 'avoided_ingredients', { name, kind })

export const removeAvoidedIngredient = (id: number) => api('DELETE', 'avoided_ingredients', { id })

export const addNgWords = (id: number, words: string[]) =>
  api('PUT', 'avoided_words', {
    avoided_ingredient_id: id,
    words: words.map((word) => ({ word, verdict: 'ng' })),
  })

/** 避ける言葉の案をAIに出してもらう。登録はされない。 */
export async function suggestWords(id: number): Promise<string[]> {
  return (await api<{ words: string[] }>('POST', 'avoided_words/suggest', { id })).words
}

export const removeWord = (id: number) => api('DELETE', 'avoided_words', { id })
