import { api } from './client'

export type Difficulty = 'simple' | 'normal'

export const DIFFICULTY_NAMES: Record<Difficulty, string> = { simple: 'シンプル', normal: 'ふつう' }

export interface Question {
  message: string
  ingredient: string
  avoided_ingredient_id: number
}

export interface Ingredient {
  name: string
  quantity: number | null
  unit: string | null
}

interface RecipeBase {
  id: number
  title: string
  has_allergy: boolean
}

/** 案の要約。食材と手順は fetchRecipe() で受け取る。 */
export type RecipeSummary = RecipeBase &
  (
    | { status: 'ok'; minutes: number }
    | { status: 'needs_check'; questions: Question[] }
    | { status: 'ng'; reasons: string[] }
  )

export type Recipe = RecipeSummary & {
  type: 'ai' | 'link'
  difficulty?: Difficulty
  ingredients?: Ingredient[]
  steps?: string[]
}

export async function suggestRecipes(names: string[], difficulty: Difficulty): Promise<RecipeSummary[]> {
  const body = { on_hand_ingredients: names, difficulty }
  return (await api<{ recipes: RecipeSummary[] }>('POST', 'quick_dishes', body)).recipes
}

/** レシピを1件受け取る。サーバーは、そのつど避けたい食材を調べ直す。 */
export async function fetchRecipe(id: number | string): Promise<Recipe> {
  return (await api<{ recipe: Recipe }>('GET', `recipe?id=${encodeURIComponent(id)}`)).recipe
}
