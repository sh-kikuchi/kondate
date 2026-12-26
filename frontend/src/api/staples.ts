import { api } from './client'
import type { Question } from './recipes'

export async function fetchStaples(): Promise<string[]> {
  return (await api<{ staples: string[] }>('GET', 'ingredients')).staples
}

/** 常備品に足すか、外す。変えたあとの一覧を返す。 */
export async function saveStaple(name: string, isStaple: boolean): Promise<string[]> {
  return (await api<{ staples: string[] }>('PUT', 'ingredients', { name, is_staple: isStaple })).staples
}

/** アレルギーがあっても使えるか、まだ答えていない常備品の質問を受け取る。 */
export async function fetchStapleQuestions(): Promise<Question[]> {
  return (await api<{ questions: Question[] }>('GET', 'staple_questions')).questions
}
