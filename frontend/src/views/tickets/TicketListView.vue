<template>
  <div>
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1>{{ t('tickets.listTitle') }}</h1>
          </div>
          <div class="col-sm-6 text-right">
            <button
              type="button"
              class="btn btn-success mr-2"
              :disabled="exporting"
              @click="handleExport('csv')"
            >
              <i class="fas fa-file-csv mr-1"></i>
              {{ exporting ? t('tickets.exporting') : t('tickets.exportCsv') }}
            </button>
            <button
              type="button"
              class="btn btn-danger mr-2"
              :disabled="exporting"
              @click="handleExport('pdf')"
            >
              <i class="fas fa-file-pdf mr-1"></i>
              {{ exporting ? t('tickets.exporting') : t('tickets.exportPdf') }}
            </button>
            <router-link to="/tickets/create" class="btn btn-primary">
              <i class="fas fa-plus mr-1"></i> {{ t('tickets.createBtn') }}
            </router-link>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div v-if="errorMessage" class="alert alert-danger py-2">
          {{ errorMessage }}
        </div>

        <!-- Filter Bar -->
        <div class="card card-outline card-primary">
          <div class="card-body">
            <div class="row">
              <div class="col-md-4 mb-2">
                <input
                  v-model="filters.search"
                  type="text"
                  class="form-control"
                  :placeholder="t('tickets.searchPlaceholder')"
                  @keyup.enter="fetchTickets(1)"
                />
              </div>
              <div class="col-md-2 mb-2">
                <select v-model="filters.status" class="form-control" @change="fetchTickets(1)">
                  <option value="">{{ t('tickets.allStatuses') }}</option>
                  <option value="open">{{ t('status.open') }}</option>
                  <option value="in_progress">{{ t('status.in_progress') }}</option>
                  <option value="pending">{{ t('status.pending') }}</option>
                  <option value="resolved">{{ t('status.resolved') }}</option>
                  <option value="closed">{{ t('status.closed') }}</option>
                </select>
              </div>
              <div class="col-md-2 mb-2">
                <select v-model="filters.priority" class="form-control" @change="fetchTickets(1)">
                  <option value="">{{ t('tickets.allPriorities') }}</option>
                  <option value="low">{{ t('priority.low') }}</option>
                  <option value="medium">{{ t('priority.medium') }}</option>
                  <option value="high">{{ t('priority.high') }}</option>
                  <option value="urgent">{{ t('priority.urgent') }}</option>
                </select>
              </div>
              <div class="col-md-2 mb-2">
                <select v-model="filters.category_id" class="form-control" @change="fetchTickets(1)">
                  <option value="">{{ t('tickets.allCategories') }}</option>
                  <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                    {{ cat.name }}
                  </option>
                </select>
              </div>
              <div class="col-md-2 mb-2 d-flex">
                <button class="btn btn-info btn-block mr-1" @click="fetchTickets(1)">
                  <i class="fas fa-search"></i> {{ t('tickets.filter') }}
                </button>
                <button class="btn btn-default" title="Reset" @click="resetFilters">
                  <i class="fas fa-undo"></i>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Tickets Table -->
        <div class="card">
          <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap">
              <thead>
                <tr>
                  <th>{{ t('tickets.ticketNumber') }}</th>
                  <th>{{ t('tickets.subject') }}</th>
                  <th>{{ t('tickets.category') }}</th>
                  <th>{{ t('tickets.requester') }}</th>
                  <th>{{ t('tickets.assignedTo') }}</th>
                  <th>{{ t('tickets.priority') }}</th>
                  <th>{{ t('tickets.status') }}</th>
                  <th>{{ t('tickets.created') }}</th>
                  <th class="text-right">{{ t('tickets.actions') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="loading">
                  <td colspan="9" class="text-center py-4">{{ t('tickets.loading') }}</td>
                </tr>
                <tr v-else-if="!tickets.data.length">
                  <td colspan="9" class="text-center text-muted py-4">{{ t('tickets.noMatch') }}</td>
                </tr>
                <tr v-for="ticket in tickets.data" :key="ticket.id">
                  <td>
                    <router-link :to="`/tickets/${ticket.id}`" class="font-weight-bold">
                      {{ ticket.ticket_number }}
                    </router-link>
                  </td>
                  <td>
                    <router-link :to="`/tickets/${ticket.id}`" class="text-dark">
                      {{ ticket.title }}
                    </router-link>
                  </td>
                  <td>
                    <span
                      class="badge text-white"
                      :style="{ backgroundColor: ticket.category?.color || '#17a2b8' }"
                    >
                      {{ ticket.category?.name }}
                    </span>
                  </td>
                  <td>{{ ticket.requester?.name }}</td>
                  <td>
                    <span v-if="ticket.technician">{{ ticket.technician.name }}</span>
                    <span v-else class="text-muted font-italic">{{ t('tickets.unassigned') }}</span>
                  </td>
                  <td>
                    <span :class="priorityBadgeClass(ticket.priority)">
                      {{ formatLabel(ticket.priority) }}
                    </span>
                  </td>
                  <td>
                    <span :class="statusBadgeClass(ticket.status)">
                      {{ formatLabel(ticket.status) }}
                    </span>
                  </td>
                  <td>{{ formatDate(ticket.created_at) }}</td>
                  <td class="text-right">
                    <router-link :to="`/tickets/${ticket.id}`" class="btn btn-xs btn-info mr-1">
                      <i class="fas fa-eye"></i>
                    </router-link>
                    <router-link :to="`/tickets/${ticket.id}/edit`" class="btn btn-xs btn-warning mr-1">
                      <i class="fas fa-edit"></i>
                    </router-link>
                    <button
                      v-if="isAdmin"
                      class="btn btn-xs btn-danger"
                      @click="deleteTicket(ticket)"
                    >
                      <i class="fas fa-trash"></i>
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div v-if="tickets.last_page > 1" class="card-footer clearfix">
            <span class="text-muted text-sm">
              Showing page {{ tickets.current_page }} of {{ tickets.last_page }} ({{ tickets.total }} total)
            </span>
            <ul class="pagination pagination-sm m-0 float-right">
              <li class="page-item" :class="{ disabled: tickets.current_page === 1 }">
                <a class="page-link" href="#" @click.prevent="fetchTickets(tickets.current_page - 1)">&laquo;</a>
              </li>
              <li
                v-for="page in tickets.last_page"
                :key="page"
                class="page-item"
                :class="{ active: page === tickets.current_page }"
              >
                <a class="page-link" href="#" @click.prevent="fetchTickets(page)">{{ page }}</a>
              </li>
              <li class="page-item" :class="{ disabled: tickets.current_page === tickets.last_page }">
                <a class="page-link" href="#" @click.prevent="fetchTickets(tickets.current_page + 1)">&raquo;</a>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '../../api/axios'
import { useAuth } from '../../stores/auth'
import { useI18n } from '../../i18n'
import { statusBadgeClass, priorityBadgeClass, formatLabel, formatDate } from '../../utils/badges'
import { downloadFile } from '../../utils/download'

const route = useRoute()
const { isAdmin } = useAuth()
const { t, locale } = useI18n()

const loading = ref(false)
const exporting = ref(false)
const errorMessage = ref('')
const categories = ref([])
const tickets = reactive({ data: [], current_page: 1, last_page: 1, total: 0 })

const filters = reactive({
  search: '',
  status: route.query.status || '',
  priority: '',
  category_id: '',
})

async function fetchTickets(page = 1) {
  loading.value = true
  errorMessage.value = ''
  try {
    const { data } = await api.get('/tickets', {
      params: { ...filters, page },
    })
    Object.assign(tickets, data)
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Failed to load tickets.'
  } finally {
    loading.value = false
  }
}

function resetFilters() {
  filters.search = ''
  filters.status = ''
  filters.priority = ''
  filters.category_id = ''
  fetchTickets(1)
}

async function handleExport(type) {
  exporting.value = true
  try {
    await downloadFile(
      `/reports/tickets/${type}`,
      { ...filters, locale: locale.value },
      `tickets-report.${type}`
    )
  } catch (err) {
    alert(err.message || `Failed to export ${type.toUpperCase()} report.`)
  } finally {
    exporting.value = false
  }
}

async function deleteTicket(ticket) {
  if (!confirm(`Delete ${ticket.ticket_number}?`)) return
  try {
    await api.delete(`/tickets/${ticket.id}`)
    fetchTickets(tickets.current_page)
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Failed to delete ticket.'
  }
}

onMounted(async () => {
  try {
    const { data } = await api.get('/categories')
    categories.value = data
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Failed to load categories.'
  }
  await fetchTickets(1)
})
</script>
