
<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'

const route = useRoute()
const router = useRouter()

const isEditMode = computed(() => Boolean(route.params.id))

const loading = ref(false)
const submitting = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

const form = ref({
  name: '',
  location: '',
  event_date: '',
  distance: '',
  category: 'marathon',
  description: '',
  status: 'upcoming',
})

const handleUnauthorized = () => {
  localStorage.removeItem('racehub_token')
  localStorage.removeItem('racehub_user')
  router.replace('/admin/login')
}

const fetchEvent = async () => {
  if (!isEditMode.value) return

  loading.value = true
  errorMessage.value = ''

  try {
    const response = await fetch(
      `http://127.0.0.1:8000/api/events/${route.params.id}`,
      {
        headers: {
          Accept: 'application/json',
        },
      }
    )

    if (!response.ok) {
      throw new Error('Event could not be found.')
    }

    const event = await response.json()

    form.value = {
      name: event.name ?? '',
      location: event.location ?? '',
      event_date: event.event_date?.substring(0, 10) ?? '',
      distance: event.distance ?? '',
      category: event.category ?? 'marathon',
      description: event.description ?? '',
      status: event.status ?? 'upcoming',
    }
  } catch (error) {
    errorMessage.value = error.message
  } finally {
    loading.value = false
  }
}

const submitForm = async () => {
  errorMessage.value = ''
  successMessage.value = ''

  if (
    !form.value.name.trim() ||
    !form.value.location.trim() ||
    !form.value.event_date ||
    !form.value.distance ||
    Number(form.value.distance) <= 0
  ) {
    errorMessage.value = 'Please complete all required fields with valid values.'
    return
  }

  const token = localStorage.getItem('racehub_token')

  if (!token) {
    handleUnauthorized()
    return
  }

  submitting.value = true

  try {
    const url = isEditMode.value
      ? `http://127.0.0.1:8000/api/events/${route.params.id}`
      : 'http://127.0.0.1:8000/api/events'

    const response = await fetch(url, {
      method: isEditMode.value ? 'PUT' : 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        Authorization: `Bearer ${token}`,
      },
      body: JSON.stringify({
        ...form.value,
        distance: Number(form.value.distance),
      }),
    })

    if (response.status === 401 || response.status === 403) {
      handleUnauthorized()
      return
    }

    const result = await response.json()

    if (!response.ok) {
      const validationErrors = result.errors
        ? Object.values(result.errors).flat().join(' ')
        : result.message

      throw new Error(validationErrors || 'Unable to save the event.')
    }

    successMessage.value = isEditMode.value
      ? 'Event updated successfully!'
      : 'Event created successfully!'

    setTimeout(() => {
      router.push('/admin/events')
    }, 1000)
  } catch (error) {
    errorMessage.value = error.message
  } finally {
    submitting.value = false
  }
}

onMounted(fetchEvent)
</script>

<template>
  <main class="event-form-page">
    <div class="page-header">
      <div>
        <p class="eyebrow">RACEHUB ADMINISTRATION</p>
        <h1>{{ isEditMode ? 'Edit Event' : 'Add New Event' }}</h1>
        <p class="subtitle">
          {{ isEditMode ? 'Update the event information.' : 'Enter the details for a new running event.' }}
        </p>
      </div>

      <RouterLink to="/admin/events" class="back-button">
        Back to Events
      </RouterLink>
    </div>

    <div class="form-panel">
      <div v-if="loading" class="message">
        Loading event details...
      </div>

      <div v-else-if="errorMessage && isEditMode && !form.name" class="error-message">
        {{ errorMessage }}
      </div>

      <form v-else @submit.prevent="submitForm">
        <div class="form-grid">
          <div class="field full-width">
            <label for="name">Event Name *</label>
            <input
              id="name"
              v-model="form.name"
              type="text"
              placeholder="e.g. London Spring Marathon"
              required
            />
          </div>

          <div class="field">
            <label for="location">Location *</label>
            <input
              id="location"
              v-model="form.location"
              type="text"
              placeholder="e.g. London, Ontario"
              required
            />
          </div>

          <div class="field">
            <label for="event_date">Event Date *</label>
            <input
              id="event_date"
              v-model="form.event_date"
              type="date"
              required
            />
          </div>

          <div class="field">
            <label for="distance">Distance (km) *</label>
            <input
              id="distance"
              v-model="form.distance"
              type="number"
              min="0.1"
              step="0.01"
              placeholder="e.g. 42.2"
              required
            />
          </div>

          <div class="field">
            <label for="category">Category *</label>
            <select id="category" v-model="form.category" required>
              <option value="marathon">Marathon</option>
              <option value="half-marathon">Half Marathon</option>
              <option value="5k">5K</option>
              <option value="10k">10K</option>
              <option value="trail">Trail Running</option>
            </select>
          </div>

          <div class="field full-width">
            <label for="description">Description</label>
            <textarea
              id="description"
              v-model="form.description"
              rows="5"
              placeholder="Enter event details..."
            ></textarea>
          </div>

          <div class="field">
            <label for="status">Status</label>
            <select id="status" v-model="form.status">
              <option value="upcoming">Upcoming</option>
              <option value="completed">Completed</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>
        </div>

        <p v-if="errorMessage" class="error-message">
          {{ errorMessage }}
        </p>

        <p v-if="successMessage" class="success-message">
          {{ successMessage }}
        </p>

        <div class="form-actions">
          <RouterLink to="/admin/events" class="cancel-button">
            Cancel
          </RouterLink>

          <button type="submit" class="submit-button" :disabled="submitting">
            {{
              submitting
                ? 'Saving...'
                : isEditMode
                  ? 'Update Event'
                  : 'Create Event'
            }}
          </button>
        </div>
      </form>
    </div>
  </main>
</template>

<style scoped>
.event-form-page {
  min-height: 100vh;
  padding: 45px 6%;
  background: #f5f7fb;
  color: #202938;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  margin-bottom: 30px;
}

.eyebrow {
  color: #2563eb;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 1.5px;
}

h1 {
  margin: 8px 0;
  font-size: 32px;
}

.subtitle {
  margin: 0;
  color: #718096;
}

.back-button,
.cancel-button,
.submit-button {
  display: inline-block;
  padding: 11px 18px;
  border: 0;
  border-radius: 7px;
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}

.back-button,
.cancel-button {
  color: #344054;
  background: white;
  border: 1px solid #dce2ea;
}

.form-panel {
  max-width: 850px;
  padding: 30px;
  background: white;
  border: 1px solid #e7ebf0;
  border-radius: 10px;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 22px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.full-width {
  grid-column: 1 / -1;
}

.field label {
  color: #344054;
  font-size: 13px;
  font-weight: 600;
}

.field input,
.field select,
.field textarea {
  width: 100%;
  box-sizing: border-box;
  padding: 12px 13px;
  border: 1px solid #dce2ea;
  border-radius: 7px;
  background: white;
  color: #202938;
  font: inherit;
  font-size: 14px;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
  outline: none;
  border-color: #2563eb;
}

.field textarea {
  resize: vertical;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 28px;
  padding-top: 22px;
  border-top: 1px solid #edf0f4;
}

.submit-button {
  color: white;
  background: #2563eb;
}

.submit-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.error-message {
  margin-top: 18px;
  color: #d04444;
  font-size: 14px;
}

.success-message {
  margin-top: 18px;
  color: #16834a;
  font-size: 14px;
}

.message {
  padding: 30px;
  color: #718096;
  text-align: center;
}

@media (max-width: 650px) {
  .event-form-page {
    padding: 25px 4%;
  }

  .page-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .form-panel {
    padding: 20px;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .full-width {
    grid-column: auto;
  }
}
</style>
