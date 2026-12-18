<template>
  <li class="nav-item dropdown mr-2">
    <a
      class="nav-link"
      data-toggle="dropdown"
      href="#"
      role="button"
      :title="t('notifications.title')"
      @click="fetchNotifications"
    >
      <i class="far fa-bell"></i>
      <span
        v-if="state.unreadCount > 0"
        class="badge badge-danger navbar-badge"
      >
        {{ state.unreadCount > 99 ? '99+' : state.unreadCount }}
      </span>
    </a>

    <div
      class="dropdown-menu dropdown-menu-lg dropdown-menu-right"
      style="min-width: 320px; max-height: 420px; overflow-y: auto;"
    >
      <span class="dropdown-item dropdown-header d-flex justify-content-between align-items-center">
        <span>
          <strong>{{ state.unreadCount }}</strong> {{ t('notifications.unread') }}
        </span>
        <button
          v-if="state.unreadCount > 0"
          type="button"
          class="btn btn-link btn-xs p-0 text-primary"
          @click.stop="markAllAsRead"
        >
          {{ t('notifications.markAllRead') }}
        </button>
      </span>

      <div class="dropdown-divider"></div>

      <div v-if="!state.items.length" class="dropdown-item text-center text-muted py-3">
        {{ t('notifications.empty') }}
      </div>

      <div v-for="item in state.items" :key="item.id">
        <a
          href="#"
          class="dropdown-item py-2"
          :class="{ 'bg-light font-weight-bold': !item.read_at }"
          style="white-space: normal;"
          @click.prevent="openNotification(item)"
        >
          <div class="d-flex align-items-start">
            <i :class="iconClass(item.data.event)" class="mr-2 mt-1"></i>
            <div class="flex-grow-1" style="min-width: 0;">
              <div class="text-sm">{{ formatMessage(item.data) }}</div>
              <div class="text-xs text-muted text-truncate">
                {{ item.data.ticket_number }} &mdash; {{ item.data.title }}
              </div>
              <div class="text-xs text-muted mt-1">
                <i class="far fa-clock mr-1"></i>{{ timeAgo(item.created_at) }}
              </div>
            </div>
            <span
              v-if="!item.read_at"
              class="badge badge-primary ml-2 align-self-center"
              style="width: 8px; height: 8px; padding: 0; border-radius: 50%;"
            ></span>
          </div>
        </a>
        <div class="dropdown-divider my-0"></div>
      </div>

    </div>
  </li>
</template>

<script setup>
import { onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useNotifications } from '../stores/notifications'
import { useI18n } from '../i18n'

const router = useRouter()
const { t } = useI18n()
const { state, fetchNotifications, markAsRead, markAllAsRead, startPolling, stopPolling } = useNotifications()

function iconClass(event) {
  const map = {
    created: 'fas fa-plus-circle text-primary',
    assigned: 'fas fa-user-check text-info',
    commented: 'fas fa-comment-dots text-success',
    sla_warning: 'fas fa-hourglass-half text-warning',
    sla_overdue: 'fas fa-exclamation-triangle text-danger',
  }
  return map[event] || 'fas fa-bell text-secondary'
}

function formatMessage(data) {
  const actor = data.actor_name || ''
  if (data.event === 'created') {
    return `${t('notifications.eventCreated')} (${actor})`
  }
  if (data.event === 'assigned') {
    return actor ? `${t('notifications.eventAssigned')} (${actor})` : t('notifications.eventAssigned')
  }
  if (data.event === 'commented') {
    const label = data.is_internal
      ? t('notifications.eventInternalNote')
      : t('notifications.eventCommented')
    return actor ? `${label} (${actor})` : label
  }
  if (data.event === 'sla_warning') {
    return t('notifications.eventSlaWarning')
  }
  if (data.event === 'sla_overdue') {
    return t('notifications.eventSlaOverdue')
  }
  return data.title || t('notifications.title')
}

function timeAgo(isoDate) {
  if (!isoDate) return ''
  const diffSec = Math.floor((Date.now() - new Date(isoDate).getTime()) / 1000)
  if (diffSec < 60) return t('notifications.justNow')
  const diffMin = Math.floor(diffSec / 60)
  if (diffMin < 60) return `${diffMin}m`
  const diffHr = Math.floor(diffMin / 60)
  if (diffHr < 24) return `${diffHr}h`
  return `${Math.floor(diffHr / 24)}d`
}

async function openNotification(item) {
  if (!item.read_at) {
    await markAsRead(item.id)
  }
  if (item.data?.url) {
    router.push(item.data.url)
  }
}

onMounted(() => startPolling(15000))
onUnmounted(() => stopPolling())
</script>
