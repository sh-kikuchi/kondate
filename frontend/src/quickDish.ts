import { reactive } from 'vue'
import type { Difficulty, RecipeSummary } from './api/recipes'

interface QuickDishState {
  names: string[]
  difficulty: Difficulty
  recipes: RecipeSummary[]
}

const empty = (): QuickDishState => ({ names: [], difficulty: 'simple', recipes: [] })

/** とっさの一品の入力と案。詳細の画面から戻っても残るように、画面の外に置く。 */
export const quickDish = reactive<QuickDishState>(empty())

export function resetQuickDish() {
  Object.assign(quickDish, empty())
}
