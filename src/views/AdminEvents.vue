
<script setup>
import { ref, onMounted } from 'vue'
import { useRouter, RouterLink } from 'vue-router'

const router = useRouter()

const events = ref([])
const loading = ref(true)
const errorMessage = ref('')
const successMessage = ref('')

const handleUnauthorized = () => {
  localStorage.removeItem('racehub_token')
  localStorage.removeItem('racehub_user')
  router.replace('/admin/login')
}

const fetchEvents = async () => {
  loading.value = true
  errorMessage.value = ''

  try {
    const response = await fetch('http://127.0.0.1:8000/api/events', {
      headers: {
        Accept: 'application/json',
      },
    })

    if (!response.ok) {
      throw new Error('Unable to load events.')
    }

    events.value = await response.json()
  } catch (error) {
    errorMessage.value = error.message
  } finally {
    loading.value = false
  }
}

const deleteEvent = async (id, name) => {
  const confirmed = window.confirm(
    `Are you sure you want to delete "${name}"?`
  )

  if (!confirmed) return

  errorMessage.value = ''
  successMessage.value = ''

  const token = localStorage.getItem('racehub_token')

  if (!token) {
    handleUnauthorized()
    return
  }

  try {
    const response = await fetch(
      `http://127.0.0.1:8000/api/events/${id}`,
      {
        method: 'DELETE',
        headers: {
          Accept: 'application/json',
          Authorization: `Bearer ${token}`,
        },
      }
    )

    if (response.status === 401 || response.status === 403) {
      handleUnauthorized()
      return
    }

    if (!response.ok) {
      throw new Error('Unable to delete this event.')
    }

    events.value = events.value.filter(event => event.id !== id)
    successMessage.value = 'Event deleted successfully.'
  } catch (error) {
    errorMessage.value = error.message
  }
}

const formatDate = (date) => {
  if (!date) return 'Date not available'

  const parsedDate = new Date(date)

  if (Number.isNaN(parsedDate.getTime())) {
    return 'Date not available'
  }

  return parsedDate.toLocaleDateString('en-CA', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    timeZone: 'UTC',
  })
}

onMounted(fetchEvents)
</script>

<template>
  <main class="admin-events">
    <div class="page-header">
      <div>
        <p class="eyebrow">RACEHUB ADMINISTRATION</p>
        <h1>Manage Events</h1>
        <p class="subtitle">View and manage all running events.</p>
      </div>

      <div class="header-actions">
        <RouterLink to="/admin" class="back-button">
          Dashboard
        </RouterLink>

        <RouterLink to="/admin/events/create" class="add-button">
          + Add New Event
        </RouterLink>
      </div>
    </div>

    <div class="summary-card">
      <span>Total Events</span>
      <strong>{{ events.length }}</strong>
    </div>

    <p v-if="successMessage" class="success-message">
      {{ successMessage }}
    </p>

    <p v-if="errorMessage" class="error-message">
      {{ errorMessage }}
    </p>

    <div class="events-panel">
      <div class="panel-header">
        <h2>All Events</h2>
        <span>{{ events.length }} events</span>
      </div>

      <div v-if="loading" class="message">
        Loading events...
      </div>

      <div v-else-if="events.length === 0" class="message">
        No events found. Add your first event.
      </div>

      <div v-else class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Event Name</th>
              <th>Location</th>
              <th>Date</th>
              <th>Distance</th>
              <th>Category</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr v-for="event in events" :key="event.id">
              <td class="event-name">{{ event.name }}</td>
              <td>{{ event.location }}</td>
              <td>{{ formatDate(event.event_date) }}</td>
              <td>{{ event.distance }} km</td>
              <td>{{ event.category }}</td>
              <td>
                <span class="status" :class="event.status">
                  {{ event.status }}
                </span>
              </td>
              <td>
                <div class="actions">
                  <RouterLink
                    :to="`/admin/events/${event.id}/edit`"
                    class="edit-button"
                  >
                    Edit
                  </RouterLink>

                  <button
                    class="delete-button"
                    @click="deleteEvent(event.id, event.name)"
                  >
                    Delete
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</template>

<style scoped>
.admin-events {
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
  color: #718096;
  margin: 0;
}

.header-actions,
.actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

.back-button,
.add-button,
.edit-button,
.delete-button {
  display: inline-block;
  padding: 10px 16px;
  border: 0;
  border-radius: 7px;
  text-decoration: none;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.back-button {
  background: white;
  color: #344054;
  border: 1px solid #dce2ea;
}

.add-button {
  background: #2563eb;
  color: white;
}

.summary-card {
  display: flex;
  flex-direction: column;
  gap: 8px;
  width: 190px;
  padding: 22px;
  margin-bottom: 25px;
  background: white;
  border: 1px solid #e7ebf0;
  border-radius: 10px;
}

.summary-card span {
  color: #718096;
  font-size: 14px;
}

.summary-card strong {
  font-size: 30px;
}

.events-panel {
  overflow: hidden;
  background: white;
  border: 1px solid #e7ebf0;
  border-radius: 10px;
}

.panel-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 24px;
  border-bottom: 1px solid #e7ebf0;
}

.panel-header h2 {
  margin: 0;
  font-size: 18px;
}

.panel-header span {
  color: #718096;
  font-size: 13px;
}

.table-wrapper {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  white-space: nowrap;
}

th,
td {
  padding: 16px 20px;
  border-bottom: 1px solid #edf0f4;
  font-size: 13px;
}

th {
  background: #f9fafb;
  color: #667085;
  font-weight: 600;
}

.event-name {
  color: #202938;
  font-weight: 600;
}

.status {
  display: inline-block;
  padding: 5px 9px;
  border-radius: 20px;
  background: #e8f5ed;
  color: #16834a;
  font-size: 11px;
  text-transform: capitalize;
}

.status.completed {
  background: #eaf0ff;
  color: #315acb;
}

.status.cancelled {
  background: #fff0f0;
  color: #c03939;
}

.edit-button {
  background: #edf3ff;
  color: #2563eb;
}

.delete-button {
  background: #fff0f0;
  color: #d04444;
}

.message {
  padding: 35px;
  color: #718096;
  text-align: center;
}

.success-message {
  color: #16834a;
  margin-bottom: 15px;
}

.error-message {
  color: #d04444;
  margin-bottom: 15px;
}

@media (max-width: 700px) {
  .admin-events {
    padding: 25px 4%;
  }

  .page-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .header-actions {
    flex-wrap: wrap;
  }
}
</style>
