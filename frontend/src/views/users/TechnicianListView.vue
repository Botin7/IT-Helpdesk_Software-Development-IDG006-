<template>
  <div>
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6"><h1>{{ t('technicians.title') }}</h1></div>
          <div class="col-sm-6 text-right">
            <button
              type="button"
              class="btn btn-outline-danger btn-sm mr-2"
              :disabled="exporting"
              @click="exportPerformance"
            >
              <i class="fas fa-file-pdf mr-1"></i>
              {{ exporting ? t('tickets.exporting') : t('technicians.exportPdf') }}
            </button>
            <router-link to="/users" class="btn btn-outline-primary btn-sm">
              <i class="fas fa-users-cog mr-1"></i> {{ t('technicians.manageStaff') }}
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

        <div v-if="loading" class="text-center py-5">
          <div class="spinner-border text-primary" role="status"></div>
        </div>

        <div v-else class="row">
          <div v-if="!technicians.length" class="col-12">
            <div class="alert alert-info">{{ t('technicians.empty') }}</div>
          </div>

          <div
            v-for="tech in technicians"
            :key="tech.id"
            class="col-12 col-sm-6 col-md-4 d-flex align-items-stretch"
          >
            <div class="card bg-light d-flex flex-fill">
              <div class="card-header text-muted border-bottom-0">
                {{ tech.department || 'IT Support Desk' }}
              </div>
              <div class="card-body pt-0">
                <div class="row">
                  <div class="col-8">
                    <h2 class="lead"><b>{{ tech.name }}</b></h2>
                    <p class="text-muted text-sm mb-2">
                      <b>{{ t('technicians.workload') }}:</b>
                      {{ tech.assigned_tickets_count ?? 0 }} {{ t('technicians.ticketsUnit') }}
                    </p>
                    <ul class="ml-4 mb-0 fa-ul text-muted text-sm">
                      <li><span class="fa-li"><i class="fas fa-envelope"></i></span> {{ tech.email }}</li>
                      <li><span class="fa-li"><i class="fas fa-phone"></i></span> {{ tech.phone || 'N/A' }}</li>
                    </ul>
                  </div>
                  <div class="col-4 text-center">
                    <div
                      class="img-circle bg-primary text-white d-inline-flex align-items-center justify-content-center font-weight-bold"
                      style="width: 60px; height: 60px; font-size: 1.3rem;"
                    >
                      {{ tech.name?.slice(0, 2).toUpperCase() || 'IT' }}
                    </div>
                  </div>
                </div>
              </div>
              <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                  <span :class="tech.is_active ? 'badge badge-success' : 'badge badge-danger'">
                    {{ tech.is_active ? t('technicians.available') : t('common.inactive') }}
                  </span>
                  <router-link to="/tickets" class="btn btn-sm btn-primary">
                    <i class="fas fa-ticket-alt mr-1"></i> {{ t('technicians.viewQueue') }}
                  </router-link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import api from '../../api/axios'
import { useI18n } from '../../i18n'
import { downloadFile } from '../../utils/download'

const { t, locale } = useI18n()
const technicians = ref([])
const loading = ref(true)
const exporting = ref(false)
const errorMessage = ref('')

async function exportPerformance() {
  exporting.value = true
  errorMessage.value = ''
  try {
    await downloadFile(
      '/reports/technicians/pdf',
      { locale: locale.value },
      'technician-performance.pdf'
    )
  } catch (err) {
    errorMessage.value = err.message || 'Failed to export performance PDF.'
  } finally {
    exporting.value = false
  }
}

onMounted(async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const { data } = await api.get('/technicians')
    technicians.value = data
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Failed to load technicians.'
  } finally {
    loading.value = false
  }
})
</script>
