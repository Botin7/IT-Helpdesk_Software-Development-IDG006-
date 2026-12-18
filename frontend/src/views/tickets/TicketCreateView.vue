<template>
  <div>
    <section class="content-header">
      <div class="container-fluid">
        <h1>{{ t('tickets.createTitle') }}</h1>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-md-8">
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">{{ t('tickets.newRequestCard') }}</h3>
              </div>

              <form @submit.prevent="submitTicket">
                <div class="card-body">
                  <div v-if="error" class="alert alert-danger">{{ error }}</div>

                  <div class="form-group">
                    <label>{{ t('tickets.subjectLabel') }} <span class="text-danger">*</span></label>
                    <input
                      v-model="form.title"
                      type="text"
                      class="form-control"
                      :placeholder="t('tickets.subjectPlaceholder')"
                      required
                    />
                  </div>

                  <div class="row">
                    <div class="col-md-6 form-group">
                      <label>{{ t('tickets.category') }} <span class="text-danger">*</span></label>
                      <select v-model="form.category_id" class="form-control" required>
                        <option value="" disabled>{{ t('tickets.selectCategory') }}</option>
                        <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                          {{ cat.name }}
                        </option>
                      </select>
                    </div>

                    <div class="col-md-6 form-group">
                      <label>{{ t('tickets.priority') }} <span class="text-danger">*</span></label>
                      <select v-model="form.priority" class="form-control" required>
                        <option value="low">{{ t('priority.low') }}</option>
                        <option value="medium">{{ t('priority.medium') }}</option>
                        <option value="high">{{ t('priority.high') }}</option>
                        <option value="urgent">{{ t('priority.urgent') }}</option>
                      </select>
                    </div>
                  </div>

                  <div v-if="!isRequester" class="form-group">
                    <label>{{ t('tickets.assignTechOptional') }}</label>
                    <select v-model="form.assigned_to" class="form-control">
                      <option :value="null">{{ t('tickets.unassignedOption') }}</option>
                      <option v-for="tech in technicians" :key="tech.id" :value="tech.id">
                        {{ tech.name }} ({{ tech.department || 'IT Support' }})
                      </option>
                    </select>
                  </div>

                  <div class="form-group">
                    <label>{{ t('tickets.detailedDescription') }} <span class="text-danger">*</span></label>
                    <textarea
                      v-model="form.description"
                      rows="5"
                      class="form-control"
                      :placeholder="t('tickets.descriptionPlaceholder')"
                      required
                    ></textarea>
                  </div>
                </div>

                <div class="card-footer">
                  <button type="submit" class="btn btn-primary" :disabled="submitting">
                    <i class="fas fa-paper-plane mr-1"></i>
                    {{ submitting ? t('tickets.submittingBtn') : t('tickets.submitBtn') }}
                  </button>
                  <router-link to="/tickets" class="btn btn-default ml-2">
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
import { useRouter } from 'vue-router'
import api from '../../api/axios'
import { useAuth } from '../../stores/auth'
import { useI18n } from '../../i18n'

const router = useRouter()
const { isRequester } = useAuth()
const { t } = useI18n()

const categories = ref([])
const technicians = ref([])
const submitting = ref(false)
const error = ref('')

const form = reactive({
  title: '',
  category_id: '',
  priority: 'medium',
  assigned_to: null,
  description: '',
})

async function submitTicket() {
  submitting.value = true
  error.value = ''
  try {
    const { data } = await api.post('/tickets', form)
    router.push(`/tickets/${data.id}`)
  } catch (err) {
    error.value = err.response?.data?.message || 'Failed to create ticket.'
  } finally {
    submitting.value = false
  }
}

onMounted(async () => {
  const [catRes, techRes] = await Promise.all([
    api.get('/categories'),
    !isRequester.value ? api.get('/technicians') : Promise.resolve({ data: [] }),
  ])
  categories.value = catRes.data.filter((c) => c.is_active)
  technicians.value = techRes.data
})
</script>