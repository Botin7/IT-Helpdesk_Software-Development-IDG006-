<template>
  <div>
    <!-- Content Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">{{ t('dashboard.title') }}</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><router-link to="/">{{ t('dashboard.home') }}</router-link></li>
              <li class="breadcrumb-item active">{{ t('sidebar.dashboard') }}</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <section class="content">
      <div class="container-fluid">
        <div v-if="loading" class="text-center py-5">
          <div class="spinner-border text-primary" role="status"></div>
          <p class="mt-2 text-muted">{{ t('dashboard.loading') }}</p>
        </div>

        <template v-else>
          <!-- Top KPI Summary Row -->
          <div class="row">
            <div class="col-12 col-sm-6 col-md-3">
              <div class="info-box">
                <span class="info-box-icon bg-info elevation-1"><i class="fas fa-ticket-alt"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">{{ t('dashboard.totalTickets') }}</span>
                  <span class="info-box-number">{{ dashboard.stats.total }}</span>
                </div>
              </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
              <div class="info-box mb-3">
                <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-exclamation-circle"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">{{ t('dashboard.openTickets') }}</span>
                  <span class="info-box-number">{{ dashboard.stats.open }}</span>
                </div>
              </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
              <div class="info-box mb-3">
                <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-spinner"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">{{ t('dashboard.inProgressPending') }}</span>
                  <span class="info-box-number">{{ dashboard.stats.in_progress + dashboard.stats.pending }}</span>
                </div>
              </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
              <div class="info-box mb-3">
                <span class="info-box-icon bg-success elevation-1"><i class="fas fa-check-circle"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">{{ t('dashboard.resolvedClosed') }}</span>
                  <span class="info-box-number">{{ dashboard.stats.resolved }}</span>
                </div>
              </div>
            </div>
          </div>

            <!-- SLA KPI Cards -->
<div class="row">
  <div class="col-12 col-sm-6 col-md-3">
    <div class="info-box mb-3">
      <span class="info-box-icon bg-success elevation-1">
        <i class="fas fa-check-circle"></i>
      </span>
      <div class="info-box-content">
        <span class="info-box-text">{{ t('dashboard.slaOnTrack') }}</span>
        <span class="info-box-number">{{ sla.on_track }}</span>
        <span class="text-xs text-muted">{{ t('dashboard.slaWithinLimit') }}</span>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-md-3">
    <div class="info-box mb-3">
      <span class="info-box-icon bg-warning elevation-1">
        <i class="fas fa-exclamation-triangle text-white"></i>
      </span>
      <div class="info-box-content">
        <span class="info-box-text">{{ t('dashboard.slaAtRisk') }}</span>
        <span class="info-box-number">{{ sla.at_risk }}</span>
        <span class="text-xs text-muted">{{ t('dashboard.slaFinalQuarter') }}</span>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-md-3">
    <div class="info-box mb-3">
      <span class="info-box-icon bg-danger elevation-1">
        <i class="fas fa-fire"></i>
      </span>
      <div class="info-box-content">
        <span class="info-box-text">{{ t('dashboard.slaBreached') }}</span>
        <span class="info-box-number">{{ sla.breached }}</span>
        <span class="text-xs text-muted">{{ t('dashboard.slaPastDeadline') }}</span>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-md-3">
    <div class="info-box mb-3">
      <span class="info-box-icon bg-info elevation-1">
        <i class="fas fa-shield-alt"></i>
      </span>
      <div class="info-box-content">
        <span class="info-box-text">{{ t('dashboard.slaCompliance') }}</span>
        <span class="info-box-number">{{ sla.compliance_rate }}%</span>
        <div class="progress progress-sm mt-1">
          <div
            class="progress-bar"
            :class="sla.compliance_rate >= 90 ? 'bg-success' : sla.compliance_rate >= 70 ? 'bg-warning' : 'bg-danger'"
            :style="{ width: `${sla.compliance_rate}%` }"
          ></div>
        </div>
      </div>
    </div>
  </div>
</div>



          <!-- Row 1: Ticket Trends & Open Tickets Statistics -->
          <div class="row">
            <!-- Ticket Trends Line Chart -->
            <div class="col-lg-6">
              <div class="card">
                <div class="card-header border-0">
                  <div class="d-flex justify-content-between">
                    <h3 class="card-title">{{ t('dashboard.ticketTrends') }}</h3>
                    <router-link to="/tickets">{{ t('dashboard.viewAllTickets') }}</router-link>
                  </div>
                </div>
                <div class="card-body">
                  <div class="d-flex">
                    <p class="d-flex flex-column">
                      <span class="text-bold text-lg">{{ dashboard.stats.total }}</span>
                      <span>{{ t('dashboard.totalLogged') }}</span>
                    </p>
                    <p class="ml-auto d-flex flex-column text-right">
                      <span class="text-success font-weight-bold">
                        <i class="fas fa-check"></i> {{ resolutionRate }}%
                      </span>
                      <span class="text-muted">{{ t('dashboard.resolutionRate') }}</span>
                    </p>
                  </div>

                  <div class="position-relative mb-4" style="height: 220px;">
                    <Line :data="trendsChartData" :options="chartOptions" />
                  </div>
                </div>
              </div>

              <!-- Recent Tickets Table -->
              <div class="card">
                <div class="card-header border-0">
                  <h3 class="card-title">{{ t('dashboard.recentTickets') }}</h3>
                  <div class="card-tools">
                    <router-link to="/tickets/create" class="btn btn-tool btn-sm text-primary">
                      <i class="fas fa-plus"></i> {{ t('dashboard.newBtn') }}
                    </router-link>
                    <router-link to="/tickets" class="btn btn-tool btn-sm">
                      <i class="fas fa-bars"></i>
                    </router-link>
                  </div>
                </div>
                <div class="card-body table-responsive p-0">
                  <table class="table table-striped table-valign-middle">
                    <thead>
                      <tr>
                        <th>{{ t('tickets.ticketNumber') }}</th>
                        <th>{{ t('tickets.category') }}</th>
                        <th>{{ t('tickets.priority') }}</th>
                        <th>{{ t('tickets.status') }}</th>
                        <th>{{ t('tickets.actions') }}</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-if="!dashboard.recent_tickets.length">
                        <td colspan="5" class="text-center text-muted py-4">{{ t('dashboard.noTickets') }}</td>
                      </tr>
                      <tr v-for="ticket in dashboard.recent_tickets" :key="ticket.id">
                        <td>
                          <router-link :to="`/tickets/${ticket.id}`" class="font-weight-bold">
                            {{ ticket.ticket_number }}
                          </router-link>
                          <div class="text-sm text-truncate" style="max-width: 210px;">
                            {{ ticket.title }}
                          </div>
                        </td>
                        <td>
                          <span
                            class="badge text-white"
                            :style="{ backgroundColor: ticket.category?.color || '#17a2b8' }"
                          >
                            {{ ticket.category?.name }}
                          </span>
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
                        <td>
                          <router-link :to="`/tickets/${ticket.id}`" class="text-muted">
                            <i class="fas fa-search"></i>
                          </router-link>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <!-- Right Column: Open Tickets Statistics & Resolved vs Pending Overview -->
            <div class="col-lg-6">
              <div class="card">
                <div class="card-header border-0">
                  <div class="d-flex justify-content-between">
                    <h3 class="card-title">{{ t('dashboard.openStats') }}</h3>
                    <router-link to="/tickets?status=open">{{ t('dashboard.filterOpen') }}</router-link>
                  </div>
                </div>
                <div class="card-body">
                  <div class="d-flex mb-3">
                    <p class="d-flex flex-column">
                      <span class="text-bold text-lg">{{ activeQueueCount }}</span>
                      <span>{{ t('dashboard.activeUnresolved') }}</span>
                    </p>
                    <p class="ml-auto d-flex flex-column text-right">
                      <span class="text-danger font-weight-bold">
                        {{ dashboard.open_by_priority.urgent }} {{ t('priority.urgent') }}
                      </span>
                      <span class="text-muted">{{ t('dashboard.needsAttention') }}</span>
                    </p>
                  </div>

                  <div class="progress-group">
                    {{ t('dashboard.urgentPriority') }}
                    <span class="float-right"><b>{{ dashboard.open_by_priority.urgent }}</b> / {{ activeQueueCount }}</span>
                    <div class="progress progress-sm">
                      <div class="progress-bar bg-danger" :style="{ width: priorityPercent('urgent') + '%' }"></div>
                    </div>
                  </div>

                  <div class="progress-group">
                    {{ t('dashboard.highPriority') }}
                    <span class="float-right"><b>{{ dashboard.open_by_priority.high }}</b> / {{ activeQueueCount }}</span>
                    <div class="progress progress-sm">
                      <div class="progress-bar bg-warning" :style="{ width: priorityPercent('high') + '%' }"></div>
                    </div>
                  </div>

                  <div class="progress-group">
                    {{ t('dashboard.mediumPriority') }}
                    <span class="float-right"><b>{{ dashboard.open_by_priority.medium }}</b> / {{ activeQueueCount }}</span>
                    <div class="progress progress-sm">
                      <div class="progress-bar bg-primary" :style="{ width: priorityPercent('medium') + '%' }"></div>
                    </div>
                  </div>

                  <div class="progress-group mb-0">
                    {{ t('dashboard.lowPriority') }}
                    <span class="float-right"><b>{{ dashboard.open_by_priority.low }}</b> / {{ activeQueueCount }}</span>
                    <div class="progress progress-sm">
                      <div class="progress-bar bg-info" :style="{ width: priorityPercent('low') + '%' }"></div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="card">
                <div class="card-header border-0">
                  <div class="d-flex justify-content-between">
                    <h3 class="card-title">{{ t('dashboard.categoryOverview') }}</h3>
                  </div>
                </div>
                <div class="card-body">
                  <div class="position-relative mb-4" style="height: 240px;">
                    <Bar :data="categoryChartData" :options="chartOptions" />
                  </div>

                  <div class="d-flex justify-content-between align-items-center border-top pt-3">
                    <p class="text-success text-xl mb-0">
                      <i class="fas fa-check-double"></i>
                    </p>
                    <p class="d-flex flex-column text-right mb-0">
                      <span class="font-weight-bold">
                        {{ dashboard.stats.resolved }} {{ t('status.resolved') }} / {{ activeQueueCount }} {{ t('status.pending') }}
                      </span>
                      <span class="text-muted">{{ t('dashboard.categoryDist') }}</span>
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  BarElement,
  Title,
  Tooltip,
  Legend,
  Filler,
} from 'chart.js'
import { Line, Bar } from 'vue-chartjs'
import api from '../api/axios'
import { useI18n } from '../i18n'
import { statusBadgeClass, priorityBadgeClass, formatLabel } from '../utils/badges'

ChartJS.register(
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  BarElement,
  Title,
  Tooltip,
  Legend,
  Filler
)

const { t } = useI18n()
const loading = ref(true)
const dashboard = reactive({
  stats: { total: 0, open: 0, in_progress: 0, pending: 0, resolved: 0 },
  open_by_priority: { low: 0, medium: 0, high: 0, urgent: 0 },
  trends: { labels: [], created: [], resolved: [] },
  category_overview: { labels: [], resolved: [], pending: [] },
  recent_tickets: [],
})

const activeQueueCount = computed(
  () => dashboard.stats.open + dashboard.stats.in_progress + dashboard.stats.pending
)

const resolutionRate = computed(() => {
  if (!dashboard.stats.total) return 0
  return Math.round((dashboard.stats.resolved / dashboard.stats.total) * 100)
})

function priorityPercent(level) {
  if (!activeQueueCount.value) return 0
  return Math.round((dashboard.open_by_priority[level] / activeQueueCount.value) * 100)
}

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { position: 'bottom' },
  },
  scales: {
    y: {
      beginAtZero: true,
      ticks: { precision: 0 },
    },
  },
}

const trendsChartData = computed(() => ({
  labels: dashboard.trends.labels,
  datasets: [
    {
      label: t('dashboard.totalTickets'),
      borderColor: '#007bff',
      backgroundColor: 'rgba(0, 123, 255, 0.1)',
      data: dashboard.trends.created,
      tension: 0.3,
      fill: true,
    },
    {
      label: t('status.resolved'),
      borderColor: '#28a745',
      backgroundColor: 'rgba(40, 167, 69, 0.1)',
      data: dashboard.trends.resolved,
      tension: 0.3,
      fill: true,
    },
  ],
}))

const sla = computed(() => dashboard.value?.sla ?? {
  active_total: 0,
  on_track: 0,
  at_risk: 0,
  breached: 0,
  compliance_rate: 100,
  watch_list: [],
});

const slaPercent = computed(() => {
  const total = sla.value.active_total;
  if (!total) {
    return { onTrack: 0, atRisk: 0, breached: 0 };
  }
  return {
    onTrack: Math.round((sla.value.on_track / total) * 100),
    atRisk: Math.round((sla.value.at_risk / total) * 100),
    breached: Math.round((sla.value.breached / total) * 100),
  };
});

function formatSlaDuration(minutes) {
  const abs = Math.abs(Math.round(minutes));
  const hrs = Math.floor(abs / 60);
  const mins = abs % 60;
  const duration = hrs > 0 ? `${hrs}h ${mins}m` : `${mins}m`;
  return minutes <= 0
    ? `${t('dashboard.slaOverdue')} ${duration}`
    : `${duration} ${t('dashboard.slaRemaining')}`;
}


const categoryChartData = computed(() => ({
  labels: dashboard.category_overview.labels,
  datasets: [
    {
      label: t('status.resolved'),
      backgroundColor: '#007bff',
      data: dashboard.category_overview.resolved,
    },
    {
      label: t('status.pending'),
      backgroundColor: '#ced4da',
      data: dashboard.category_overview.pending,
    },
  ],
}))

onMounted(async () => {
  try {
    const { data } = await api.get('/dashboard')
    Object.assign(dashboard, data)
  } finally {
    loading.value = false
  }
})


</script>