import { useI18n } from '../i18n'

export function statusBadgeClass(status) {
  const map = {
    open: 'badge badge-danger',
    in_progress: 'badge badge-primary',
    pending: 'badge badge-warning',
    resolved: 'badge badge-success',
    closed: 'badge badge-secondary',
  }
  return map[status] || 'badge badge-light'
}

export function priorityBadgeClass(priority) {
  const map = {
    low: 'badge badge-info',
    medium: 'badge badge-secondary',
    high: 'badge badge-warning',
    urgent: 'badge badge-danger',
  }
  return map[priority] || 'badge badge-light'
}

export function formatLabel(value) {
  if (!value) return ''
  const { t } = useI18n()

  const statusKey = `status.${value}`
  if (t(statusKey) !== statusKey) return t(statusKey)

  const priorityKey = `priority.${value}`
  if (t(priorityKey) !== priorityKey) return t(priorityKey)

  return value.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase())
}

export function formatDate(dateStr) {
  if (!dateStr) return '—'
  return new Date(dateStr).toLocaleString(undefined, {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}