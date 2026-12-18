<template>
  <div>
    <section class="content-header">
      <div class="container-fluid">
        <h1>{{ t('ticketEdit.title') }} {{ form.ticket_number }}</h1>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-md-8">
            <div class="card card-warning">
              <div class="card-header">
                <h3 class="card-title">{{ t('ticketEdit.cardTitle') }}</h3>
              </div>

              <form @submit.prevent="updateTicket">
                <div class="card-body">
                  <div v-if="error" class="alert alert-danger">{{ error }}</div>

                  <div class="form-group">
                    <label>{{ t('ticketEdit.subject') }}</label>
                    <input v-model="form.title" type="text" class="form-control" required />
                  </div>

                  <div class="row">
                    <div class="col-md-6 form-group">
                      <label>{{ t('ticketEdit.category') }}</label>
                      <select v-model="form.category_id" class="form-control" required>
                        <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                          {{ cat.name }}
                        </option>
                      </select>
                    </div>

                    <div class="col-md-6 form-group">
                      <label>{{ t('ticketEdit.priority') }}</label>
                      <select v-model="form.priority" class="form-control" required>
                        <option value="low">{{ t('priority.low') }}</option>
                        <option value="medium">{{ t('priority.medium') }}</option>
                        <option value="high">{{ t('priority.high') }}</option>
                        <option value="urgent">{{ t('priority.urgent') }}</option>
                      </select>
                    </div>
                  </div>

                  <div v-if="!isRequester" class="row">
                    <div class="col-md-6 form-group">
                      <label>{{ t('ticketEdit.status') }}</label>
                      <select v-model="form.status" class="form-control">
                        <option value="open">{{ t('status.open') }}</option>
                        <option value="in_progress">{{ t('status.in_progress') }}</option>
                        <option value="pending">{{ t('status.pending') }}</option>
                        <option value="resolved">{{ t('status.resolved') }}</option>
                        <option value="closed">{{ t('status.closed') }}</option>
                      </select>
                    </div>

                    <div class="col-md-6 form-group">
                      <label>{{ t('ticketEdit.assignedTech') }}</label>
                      <select v-model="form.assigned_to" class="form-control">
                        <option :value="null">{{ t('tickets.unassignedOption') }}</option>
                        <option v-for="tech in technicians" :key="tech.id" :value="tech.id">
                          {{ tech.name }}
                        </option>
                      </select>
                    </div>
                  </div>

                  <div class="form-group">
                    <label>{{ t('ticketEdit.description') }}</label>
                    <textarea v-model="form.description" rows="5" class="form-control" required></textarea>
                  </div>
                </div>

                <div class="card-footer">
                  <button type="submit" class="btn btn-warning" :disabled="saving">
                    <i class="fas fa-save mr-1"></i>
                    {{ saving ? t('ticketEdit.saving') : t('ticketEdit.saveChanges') }}
                  </button>
                  <router-link :to="`/tickets/${route.params.id}`" class="btn btn-default ml-2">
                    {{ t('common.cancel') }}
                  </router-link>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../../api/axios'
import { useAuth } from '../../stores/auth'
import { useI18n } from '../../i18n'

const route = useRoute()
const router = useRouter()
const { isRequester } = useAuth()
const { t } = useI18n()

const categories = ref([])
const technicians = ref([])
const saving = ref(false)
const error = ref('')

const form = reactive({
  ticket_number: '',
  title: '',
  category_id: '',
  priority: 'medium',
  status: 'open',
  assigned_to: null,
  description: '',
})

async function updateTicket() {
  saving.value = true
  error.value = ''
  try {
    await api.put(`/tickets/${route.params.id}`, form)
    router.push(`/tickets/${route.params.id}`)
  } catch (err) {
    error.value = err.response?.data?.message || t('ticketEdit.updateError')
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  const [ticketRes, catRes, techRes] = await Promise.all([
    api.get(`/tickets/${route.params.id}`),
    api.get('/categories'),
    !isRequester.value ? api.get('/technicians') : Promise.resolve({ data: [] }),
  ])

  Object.assign(form, ticketRes.data)
  categories.value = catRes.data
  technicians.value = techRes.data
})
</script>
