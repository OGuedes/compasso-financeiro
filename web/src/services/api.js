import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1',
  timeout: 10000,
  headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('compasso_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const fields = error.response?.data?.error?.fields
    const fieldMessage = fields ? Object.values(fields).flat()[0] : null
    error.userMessage = fieldMessage || error.response?.data?.error?.message || 'Não foi possível falar com o servidor. Tente novamente.'
    return Promise.reject(error)
  },
)

export default api
