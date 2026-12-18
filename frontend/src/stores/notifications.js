import { reactive, ref } from 'vue'
import api from '../api/axios'

const state = reactive({
  items: [],
  unreadCount: 0,
})

let pollTimer = null
const loading = ref(false)

export function useNotifications() {
  async function fetchNotifications() {
    if (!localStorage.getItem('token') || document.hidden) return
    loading.value = true
    try {
      const { data } = await api.get('/notifications')
      state.items = data.notifications || []
      state.unreadCount = data.unread_count || 0
    } catch {
      // Ignore transient network errors during background polling
    } finally {
      loading.value = false
    }
  }

  async function markAsRead(id) {
    const item = state.items.find((n) => n.id === id)
    if (item && !item.read_at) {
      item.read_at = new Date().toISOString()
      state.unreadCount = Math.max(0, state.unreadCount - 1)
    }
    const { data } = await api.post(`/notifications/${id}/read`)
    state.unreadCount = data.unread_count
  }

  async function markAllAsRead() {
    const now = new Date().toISOString()
    state.items.forEach((n) => {
      if (!n.read_at) n.read_at = now
    })
    state.unreadCount = 0
    await api.post('/notifications/read-all')
  }

  function startPolling(intervalMs = 15000) {
    stopPolling()
    fetchNotifications()
    pollTimer = setInterval(fetchNotifications, intervalMs)
    document.addEventListener('visibilitychange', handleVisibility)
  }

  function stopPolling() {
    if (pollTimer) {
      clearInterval(pollTimer)
      pollTimer = null
    }
    document.removeEventListener('visibilitychange', handleVisibility)
  }

  function handleVisibility() {
    if (!document.hidden) fetchNotifications()
  }

  return {
    state,
    loading,
    fetchNotifications,
    markAsRead,
    markAllAsRead,
    startPolling,
    stopPolling,
  }
}
