export interface ApiStatus {
  ai_available: boolean
  ai_unavailable_reason: string | null
  csrf_token: string
}

export async function fetchStatus(): Promise<ApiStatus> {
  const response = await fetch('/api/status')
  if (!response.ok) {
    throw new Error(`api/status: ${response.status}`)
  }
  return response.json()
}
