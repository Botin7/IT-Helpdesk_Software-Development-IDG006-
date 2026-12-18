import { computed, reactive } from 'vue'
import api from '../api/axios'

const state = reactive({
  user: JSON.parse(localStorage.getItem('user') || 'null'),
  token: localStorage.getItem('token') || null,
})

export function useAuth() {
  const isAuthenticated = computed(() => Boolean(state.token && state.user))
  const roleName = computed(() => state.user?.role?.name || '')
  const isAdmin = computed(() => roleName.value === 'admin')
  const isTechnician = computed(() => roleName.value === 'technician')
  const isRequester = computed(() => roleName.value === 'requester')

  function setSession(token, user) {
    state.token = token
    state.user = user
    localStorage.setItem('token', token)
    localStorage.setItem('user', JSON.stringify(user))
  }

  function updateUser(user) {
    state.user = user
    localStorage.setItem('user', JSON.stringify(user))
  }

  function clearSession() {
    state.token = null
    state.user = null
    localStorage.removeItem('token')
    localStorage.removeItem('user')
  }

  async function login(credentials) {
    const { data } = await api.post('/login', credentials)
    setSession(data.token, data.user)
    return data.user
  }

  async function fetchMe() {
    if (!state.token) return null
    const { data } = await api.get('/me')
    updateUser(data)
    return data
  }

  async function logout() {
    try {
      await api.post('/logout')
    } finally {
      clearSession()
    }
  }

  return {
    state,
    isAuthenticated,
    roleName,
    isAdmin,
    isTechnician,
    isRequester,
    login,
    fetchMe,
    logout,
    updateUser,
    clearSession,
  }
}