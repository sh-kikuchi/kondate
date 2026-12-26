import { api } from './client'

export interface User {
  display_name: string
}

export interface ApiStatus {
  ai_available: boolean
  ai_unavailable_reason: string | null
  user: User | null
}

export function fetchStatus(): Promise<ApiStatus> {
  return api('GET', 'status')
}
