<template>
  <div>
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1>
              {{ ticket?.ticket_number || t('ticketDetail.fallbackTitle') }}
              <span v-if="ticket" :class="statusBadgeClass(ticket.status)" class="ml-2 text-sm">
                {{ formatLabel(ticket.status) }}
              </span>
            </h1>
          </div>
          <div class="col-sm-6 text-right">
            <router-link v-if="ticket" :to="`/tickets/${ticket.id}/edit`" class="btn btn-warning mr-2">
              <i class="fas fa-edit mr-1"></i> {{ t('ticketDetail.editTicket') }}
            </router-link>
            <router-link to="/tickets" class="btn btn-default">
              {{ t('ticketDetail.backToList') }}
            </router-link>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div v-if="loading" class="text-center py-5">{{ t('ticketDetail.loading') }}</div>

        <div v-else-if="ticket" class="row">
          <!-- Left Column: Ticket Info + Comments -->
          <div class="col-md-8">
            <div class="card card-primary card-outline">
              <div class="card-header">
                <h3 class="card-title font-weight-bold">{{ ticket.title }}</h3>
              </div>
              <div class="card-body">
                <p style="white-space: pre-line;">{{ ticket.description }}</p>
              </div>
              <div class="card-footer text-muted text-sm">
                {{ t('ticketDetail.submittedBy') }} <strong>{{ ticket.requester?.name }}</strong>
                ({{ ticket.requester?.department || 'General' }})
                {{ t('ticketDetail.on') }} {{ formatDate(ticket.created_at) }}
              </div>
            </div>

            <!-- Ticket Comments Card -->
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-comments mr-1"></i>
                  {{ t('ticketDetail.commentsTitle') }} ({{ ticket.comments?.length || 0 }})
                </h3>
              </div>
              <div class="card-body">
                <form class="mb-4" @submit.prevent="postComment">
                  <div class="form-group">
                    <textarea
                      v-model="commentForm.comment"
                      rows="3"
                      class="form-control"
                      :placeholder="t('ticketDetail.replyPlaceholder')"
                      required
                    ></textarea>
                  </div>

                  <div class="d-flex flex-wrap align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                      <input
                        ref="fileInput"
                        type="file"
                        class="form-control-file form-control-sm mr-3"
                        @change="handleFile"
                      />
                      <div v-if="!isRequester" class="custom-control custom-checkbox text-nowrap">
                        <input
                          id="internalCheck"
                          v-model="commentForm.is_internal"
                          type="checkbox"
                          class="custom-control-input"
                        />
                        <label class="custom-control-label text-warning font-weight-bold" for="internalCheck">
                          {{ t('ticketDetail.internalNoteLabel') }}
                        </label>
                      </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm mt-2 mt-sm-0" :disabled="postingComment">
                      <i class="fas fa-reply mr-1"></i>
                      {{ postingComment ? t('ticketDetail.postingComment') : t('ticketDetail.postComment') }}
                    </button>
                  </div>
                </form>

                <hr />

                <div v-if="!ticket.comments?.length" class="text-muted text-center py-3">
                  {{ t('ticketDetail.noComments') }}
                </div>

                <div
                  v-for="item in ticket.comments"
                  :key="item.id"
                  class="post clearfix"
                  :class="{ 'bg-light p-3 rounded border-left border-warning': item.is_internal }"
                >
                  <div class="user-block">
                    <span class="username ml-0">
                      <a href="#" @click.prevent>{{ item.author?.name }}</a>
                      <span class="badge badge-secondary ml-2">{{ item.author?.role?.display_name }}</span>
                      <span v-if="item.is_internal" class="badge badge-warning ml-1">
                        {{ t('ticketDetail.internalNoteBadge') }}
                      </span>
                    </span>
                    <span class="description ml-0">{{ formatDate(item.created_at) }}</span>
                  </div>
                  <p class="mb-1" style="white-space: pre-line;">{{ item.comment }}</p>
                  <a
                    v-if="item.attachment_path"
                    :href="`${storageBase}/${item.attachment_path}`"
                    target="_blank"
                    class="link-black text-sm"
                  >
                    <i class="fas fa-paperclip mr-1"></i> {{ t('ticketDetail.viewAttachment') }}
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- Right Column: Quick Triage & Ticket History Timeline -->
          <div class="col-md-4">
            <div class="card card-info">
              <div class="card-header">
                <h3 class="card-title">{{ t('ticketDetail.propertiesTitle') }}</h3>
              </div>
              <div class="card-body">
                <dl class="row mb-0">
                  <dt class="col-sm-5">{{ t('tickets.category') }}</dt>
                  <dd class="col-sm-7">
                    <span
                      class="badge text-white"
                      :style="{ backgroundColor: ticket.category?.color || '#17a2b8' }"
                    >
                      {{ ticket.category?.name }}
                    </span>
                  </dd>

                  <dt class="col-sm-5">{{ t('tickets.priority') }}</dt>
                  <dd class="col-sm-7">
                    <span :class="priorityBadgeClass(ticket.priority)">
                      {{ formatLabel(ticket.priority) }}
                    </span>
                  </dd>

                  <dt class="col-sm-5">{{ t('ticketDetail.assignedTech') }}</dt>
                  <dd class="col-sm-7">{{ ticket.technician?.name || t('tickets.unassigned') }}</dd>

                  <dt class="col-sm-5">{{ t('ticketDetail.resolvedAt') }}</dt>
                  <dd class="col-sm-7">{{ formatDate(ticket.resolved_at) }}</dd>
                </dl>

                <template v-if="!isRequester">
                  <hr />
                  <div class="form-group">
                    <label class="text-sm">{{ t('ticketDetail.updateStatus') }}</label>
                    <select v-model="triage.status" class="form-control form-control-sm">
                      <option value="open">{{ t('status.open') }}</option>
                      <option value="in_progress">{{ t('status.in_progress') }}</option>
                      <option value="pending">{{ t('status.pending') }}</option>
                      <option value="resolved">{{ t('status.resolved') }}</option>
                      <option value="closed">{{ t('status.closed') }}</option>
                    </select>
                  </div>

                  <div class="form-group">
                    <label class="text-sm">{{ t('ticketDetail.assignTechnician') }}</label>
                    <select v-model="triage.assigned_to" class="form-control form-control-sm">
                      <option :value="null">{{ t('tickets.unassignedOption') }}</option>
                      <option v-for="tech in technicians" :key="tech.id" :value="tech.id">
                        {{ tech.name }}
                      </option>
                    </select>
                  </div>

                  <button class="btn btn-info btn-sm btn-block" @click="saveTriage">
                    <i class="fas fa-save mr-1"></i> {{ t('ticketDetail.applyQuickUpdate') }}
                  </button>
                </template>
              </div>
            </div>

            <div class="card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-history mr-1"></i> {{ t('ticketDetail.historyTitle') }}
                </h3>
              </div>
              <div class="card-body">
                <div class="timeline timeline-inverse mb-0">
                  <div v-for="hist in ticket.histories" :key="hist.id">
                    <i class="fas fa-clock bg-primary"></i>
                    <div class="timeline-item">
                      <span class="time"><i class="far fa-clock"></i> {{ formatDate(hist.created_at) }}</span>
                      <h3 class="timeline-header border-0 text-sm">
                        {{ hist.description }}
                      </h3>
                    </div>
                  </div>
                  <div>
                    <i class="far fa-flag bg-gray"></i>
                  </div>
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
import { onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '../../api/axios'
import { useAuth } from '../../stores/auth'
import { useI18n } from '../../i18n'
import { statusBadgeClass, priorityBadgeClass, formatLabel, formatDate } from '../../utils/badges'

const route = useRoute()
const { isRequester } = useAuth()
const { t } = useI18n()

const storageBase = `${(import.meta.env.VITE_API_URL || 'http://localhost:8000/api').replace(/\/api\/?$/, '')}/storage`

const loading = ref(true)
const ticket = ref(null)
const technicians = ref([])
const postingComment = ref(false)
const fileInput = ref(null)

const triage = reactive({
  status: 'open',
  assigned_to: null,
})

const commentForm = reactive({
  comment: '',
  is_internal: false,
  attachment: null,
})

function handleFile(event) {
  commentForm.attachment = event.target.files[0] || null
}

async function fetchTicket() {
  loading.value = true
  try {
    const { data } = await api.get(`/tickets/${route.params.id}`)
    ticket.value = data
    triage.status = data.status
    triage.assigned_to = data.assigned_to
  } finally {
    loading.value = false
  }
}

async function saveTriage() {
  await api.put(`/tickets/${route.params.id}`, triage)
  await fetchTicket()
}

async function postComment() {
  postingComment.value = true
  try {
    const formData = new FormData()
    formData.append('comment', commentForm.comment)
    formData.append('is_internal', commentForm.is_internal ? '1' : '0')
    if (commentForm.attachment) {
      formData.append('attachment', commentForm.attachment)
    }

    await api.post(`/tickets/${route.params.id}/comments`, formData)
    commentForm.comment = ''
    commentForm.is_internal = false
    commentForm.attachment = null
    if (fileInput.value) fileInput.value.value = ''
    await fetchTicket()
  } finally {
    postingComment.value = false
  }
}

onMounted(async () => {
  await fetchTicket()
  if (!isRequester.value) {
    const { data } = await api.get('/technicians')
    technicians.value = data
  }
})
</script>
