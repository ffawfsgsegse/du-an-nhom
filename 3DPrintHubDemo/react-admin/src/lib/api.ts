import axios from 'axios'

/** Transport for replacing the local mock store with REST-backed actions. */
export const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api',
  timeout: 10_000,
  headers: { Accept: 'application/json' },
})
