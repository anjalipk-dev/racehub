<script setup>
import { ref, onMounted, onBeforeUnmount, computed, watch, nextTick } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import {
  Chart,
  BarController,
  BarElement,
  CategoryScale,
  LinearScale,
  LineController,
  LineElement,
  PointElement,
  Tooltip,
  Legend,
} from 'chart.js'

Chart.register(
  BarController,
  BarElement,
  CategoryScale,
  LinearScale,
  LineController,
  LineElement,
  PointElement,
  Tooltip,
  Legend
)

const router = useRouter()

const registrations = ref([])
const events = ref([])
const loading = ref(true)
const errorMessage = ref('')
const searchQuery = ref('')
const selectedEvent = ref('')
const currentPage = ref(1)
const loggingOut = ref(false)

const registrationsChartCanvas = ref(null)
const trendsChartCanvas = ref(null)
let registrationsChart = null
let trendsChart = null

// Local development uses Laravel's default API address.
// Set VITE_API_BASE_URL in the frontend environment for deployment.
const API_BASE_URL =
  import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api'

const itemsPerPage = 5

const eventNames = computed(() => [
  ...new Set(events.value.map(event => event.name).filter(Boolean)),
])

const upcomingEventsCount = computed(() =>
  events.value.filter(event =>
    String(event.status || '').toLowerCase() === 'upcoming'
  ).length
)

const completedEventsCount = computed(() =>
  events.value.filter(event =>
    String(event.status || '').toLowerCase() === 'completed'
  ).length
)

const filteredRegistrations = computed(() => {
  const query = searchQuery.value.toLowerCase().trim()

  return registrations.value.filter(registration => {
    const matchesSearch =
      String(registration.participant_name || '').toLowerCase().includes(query) ||
      String(registration.email || '').toLowerCase().includes(query) ||
      String(registration.event_name || '').toLowerCase().includes(query)

    const matchesEvent =
      !selectedEvent.value ||
      registration.event_name === selectedEvent.value

    return matchesSearch && matchesEvent
  })
})

const totalPages = computed(() =>
  Math.ceil(filteredRegistrations.value.length / itemsPerPage)
)

const paginatedRegistrations = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage
  return filteredRegistrations.value.slice(start, start + itemsPerPage)
})

const pageNumbers = computed(() =>
  Array.from({ length: totalPages.value }, (_, index) => index + 1)
)

watch([searchQuery, selectedEvent], () => {
  currentPage.value = 1
})

function clearAuthentication() {
  localStorage.removeItem('racehub_token')
  localStorage.removeItem('racehub_user')
}

function destroyCharts() {
  registrationsChart?.destroy()
  trendsChart?.destroy()
  registrationsChart = null
  trendsChart = null
}

function renderCharts() {
  destroyCharts()

  if (registrationsChartCanvas.value) {
    const eventLabels = eventNames.value
    const registrationCounts = eventLabels.map(eventName =>
      registrations.value.filter(
        registration => registration.event_name === eventName
      ).length
    )

    registrationsChart = new Chart(registrationsChartCanvas.value, {
      type: 'bar',
      data: {
        labels: eventLabels,
        datasets: [{
          label: 'Registrations',
          data: registrationCounts,
          backgroundColor: '#3b82f6',
          borderRadius: 6,
          maxBarThickness: 48,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: { enabled: true },
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { precision: 0 },
            grid: { color: '#eef2f7' },
          },
          x: {
            grid: { display: false },
          },
        },
      },
    })
  }

  if (trendsChartCanvas.value) {
    const monthlyTotals = new Map()

    registrations.value.forEach(registration => {
      if (!registration.created_at) return

      const date = new Date(registration.created_at)
      if (Number.isNaN(date.getTime())) return

      const monthKey = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`
      monthlyTotals.set(monthKey, (monthlyTotals.get(monthKey) || 0) + 1)
    })

    const sortedMonths = [...monthlyTotals.keys()].sort()
    const trendLabels = sortedMonths.map(monthKey => {
      const [year, month] = monthKey.split('-').map(Number)
      return new Date(year, month - 1, 1).toLocaleDateString('en-CA', {
        month: 'short',
        year: 'numeric',
      })
    })
    const trendValues = sortedMonths.map(monthKey => monthlyTotals.get(monthKey))

    trendsChart = new Chart(trendsChartCanvas.value, {
      type: 'line',
      data: {
        labels: trendLabels,
        datasets: [{
          label: 'Registrations',
          data: trendValues,
          borderColor: '#2563eb',
          backgroundColor: 'rgba(37, 99, 235, 0.12)',
          pointBackgroundColor: '#2563eb',
          pointRadius: 4,
          pointHoverRadius: 6,
          borderWidth: 2,
          tension: 0.3,
          fill: true,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: { enabled: true },
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { precision: 0 },
            grid: { color: '#eef2f7' },
          },
          x: {
            grid: { display: false },
          },
        },
      },
    })
  }
}

async function fetchRegistrations() {
  loading.value = true
  errorMessage.value = ''

  const token = localStorage.getItem('racehub_token')

  if (!token) {
    loading.value = false
    router.replace('/admin/login')
    return
  }

  try {
    const [registrationResponse, eventResponse] = await Promise.all([
      fetch(`${API_BASE_URL}/registrations`, {
        headers: {
          Accept: 'application/json',
          Authorization: `Bearer ${token}`,
        },
      }),
      fetch(`${API_BASE_URL}/events`, {
        headers: { Accept: 'application/json' },
      }),
    ])

    if (
      registrationResponse.status === 401 ||
      registrationResponse.status === 403
    ) {
      clearAuthentication()
      router.replace('/admin/login')
      return
    }

    if (!registrationResponse.ok) {
      throw new Error('Unable to load registrations.')
    }

    if (!eventResponse.ok) {
      throw new Error('Unable to load events.')
    }

    const registrationData = await registrationResponse.json()
    const eventData = await eventResponse.json()

    registrations.value = Array.isArray(registrationData)
      ? registrationData
      : Array.isArray(registrationData.data)
        ? registrationData.data
        : []

    events.value = Array.isArray(eventData)
      ? eventData
      : Array.isArray(eventData.data)
        ? eventData.data
        : []

loading.value = false

await nextTick()
renderCharts()
  } catch (error) {
    console.error('Failed to load dashboard data:', error)
    errorMessage.value = 'Could not load dashboard data. Please try again.'
  } finally {
    loading.value = false
  }
}

async function logout() {
  const token = localStorage.getItem('racehub_token')
  loggingOut.value = true

  try {
    if (token) {
      await fetch(`${API_BASE_URL}/logout`, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          Authorization: `Bearer ${token}`,
        },
      })
    }
  } catch (error) {
    console.error('Logout request failed:', error)
  } finally {
    clearAuthentication()
    loggingOut.value = false
    router.replace('/admin/login')
  }
}

function goToPage(page) {
  if (page >= 1 && page <= totalPages.value) {
    currentPage.value = page
  }
}

onMounted(fetchRegistrations)
onBeforeUnmount(destroyCharts)
</script>

<template>
  <div class="admin-dashboard">
    <div class="dashboard-header">
      <div>
        <p class="eyebrow">RACEHUB MANAGEMENT</p>
        <h1>Admin Dashboard</h1>
        <p class="subtitle">
          Manage and monitor your running events and registrations.
        </p>
      </div>

      <div class="header-actions">
        <button
          class="refresh-button"
          @click="fetchRegistrations"
          :disabled="loading"
        >
          ↻ Refresh
        </button>

        <button
          class="logout-button"
          @click="logout"
          :disabled="loggingOut"
        >
          {{ loggingOut ? 'Logging out...' : 'Logout' }}
        </button>
      </div>
    </div>

    <div class="admin-navigation">
      <div>
        <h2>Management</h2>
        <p>Manage your events and participant registrations.</p>
      </div>

      <div class="navigation-actions">
        <RouterLink to="/admin/events" class="manage-button">
          🏁 Manage Events
        </RouterLink>

        <RouterLink to="/admin/events/create" class="add-button">
          + Add New Event
        </RouterLink>
      </div>
    </div>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon">👥</div>
        <p>Total Registrations</p>
        <h2>{{ registrations.length }}</h2>
        <span>All registered participants</span>
      </div>

      <div class="stat-card">
        <div class="stat-icon">🏁</div>
        <p>Total Events</p>
        <h2>{{ events.length }}</h2>
        <span>All events in RaceHub</span>
      </div>

      <div class="stat-card">
        <div class="stat-icon">📅</div>
        <p>Upcoming Events</p>
        <h2>{{ upcomingEventsCount }}</h2>
        <span>Events marked as upcoming</span>
      </div>

      <div class="stat-card">
        <div class="stat-icon">✓</div>
        <p>Completed Events</p>
        <h2>{{ completedEventsCount }}</h2>
        <span>Events marked as completed</span>
      </div>
    </div>

    <div v-if="!loading && !errorMessage" class="charts-grid">
      <section class="chart-card">
        <div class="chart-heading">
          <div>
            <h2>Registrations by Event</h2>
            <p>Participant registrations for each event.</p>
          </div>
        </div>
        <div v-if="events.length === 0" class="chart-empty">
          No events available to display.
        </div>
        <div v-else class="chart-container">
          <canvas ref="registrationsChartCanvas"></canvas>
        </div>
      </section>

      <section class="chart-card">
        <div class="chart-heading">
          <div>
            <h2>Registration Trends</h2>
            <p>Monthly registrations based on registration dates.</p>
          </div>
        </div>
        <div
          v-if="registrations.every(registration => !registration.created_at)"
          class="chart-empty"
        >
          Registration date information is not available yet.
        </div>
        <div v-else class="chart-container">
          <canvas ref="trendsChartCanvas"></canvas>
        </div>
      </section>
    </div>

    <div class="registrations-section">
      <div class="section-header">
        <div>
          <h2>Event Registrations</h2>
          <p>View and manage participant information.</p>
        </div>

        <span class="result-count">
          {{ filteredRegistrations.length }} results
        </span>
      </div>

      <div class="filter-toolbar">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search by name, email or event..."
        />

        <select v-model="selectedEvent">
          <option value="">All Events</option>
          <option
            v-for="event in eventNames"
            :key="event"
            :value="event"
          >
            {{ event }}
          </option>
        </select>
      </div>

      <div v-if="loading" class="message">
        Loading registrations...
      </div>

      <div v-else-if="errorMessage" class="message error-message">
        {{ errorMessage }}
      </div>

      <template v-else>
        <div class="table-container">
          <table>
            <thead>
              <tr>
                <th>Participant</th>
                <th>Email Address</th>
                <th>Event</th>
                <th>Category</th>
                <th>Reference</th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="registration in paginatedRegistrations"
                :key="registration.id"
              >
                <td class="participant-name">
                  {{ registration.participant_name }}
                </td>
                <td>{{ registration.email }}</td>
                <td>{{ registration.event_name }}</td>
                <td>
                  <span class="category-badge">
                    {{ registration.running_category }}
                  </span>
                </td>
                <td class="reference">
                  {{ registration.registration_reference }}
                </td>
              </tr>

              <tr v-if="filteredRegistrations.length === 0">
                <td colspan="5" class="empty-message">
                  No registrations found.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="totalPages > 0" class="pagination">
          <p class="pagination-info">
            Showing
            {{ (currentPage - 1) * itemsPerPage + 1 }}
            to
            {{ Math.min(currentPage * itemsPerPage, filteredRegistrations.length) }}
            of
            {{ filteredRegistrations.length }} registrations
          </p>

          <div class="pagination-buttons">
            <button
              class="page-button"
              :disabled="currentPage === 1"
              @click="goToPage(currentPage - 1)"
            >
              Previous
            </button>

            <button
              v-for="page in pageNumbers"
              :key="page"
              class="page-button"
              :class="{ active: currentPage === page }"
              @click="goToPage(page)"
            >
              {{ page }}
            </button>

            <button
              class="page-button"
              :disabled="currentPage === totalPages"
              @click="goToPage(currentPage + 1)"
            >
              Next
            </button>
          </div>
        </div>
      </template>
    </div>
  </div>
</template>

<style scoped>
.admin-dashboard {
  max-width: 1200px;
  margin: 40px auto;
  padding: 30px;
  color: #1e293b;
}

.dashboard-header,
.admin-navigation,
.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
}

.dashboard-header {
  margin-bottom: 30px;
}

.header-actions,
.navigation-actions,
.pagination-buttons {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.eyebrow {
  color: #2563eb;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 1.5px;
  margin-bottom: 10px;
}

.dashboard-header h1 {
  font-size: 30px;
  margin: 0 0 8px;
}

.subtitle {
  color: #64748b;
  margin: 0;
  font-size: 15px;
}

.refresh-button,
.logout-button,
.manage-button,
.add-button {
  padding: 11px 18px;
  border: none;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}

.refresh-button {
  background: #2563eb;
  color: white;
}

.logout-button {
  background: #fee2e2;
  color: #b91c1c;
}

.refresh-button:disabled,
.logout-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.admin-navigation {
  padding: 22px 24px;
  margin-bottom: 30px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
}

.admin-navigation h2 {
  margin: 0 0 6px;
  font-size: 18px;
}

.admin-navigation p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
}

.manage-button {
  background: #eff6ff;
  color: #2563eb;
}

.add-button {
  background: #2563eb;
  color: white;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 18px;
  margin-bottom: 28px;
}

.stat-card,
.chart-card,
.registrations-section {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}

.stat-card {
  padding: 22px;
}

.stat-icon {
  font-size: 23px;
  margin-bottom: 13px;
}

.stat-card p {
  color: #64748b;
  margin: 0 0 10px;
  font-size: 13px;
}

.stat-card h2 {
  font-size: 30px;
  margin: 0 0 7px;
  color: #2563eb;
}

.stat-card span {
  color: #94a3b8;
  font-size: 12px;
}

.charts-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

.chart-card {
  min-width: 0;
  padding: 22px;
}

.chart-heading {
  margin-bottom: 18px;
}

.chart-heading h2 {
  margin: 0 0 6px;
  font-size: 17px;
}

.chart-heading p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
}

.chart-container {
  position: relative;
  height: 280px;
  width: 100%;
}

.chart-empty {
  min-height: 280px;
  display: flex;
  justify-content: center;
  align-items: center;
  text-align: center;
  color: #94a3b8;
  font-size: 13px;
}

.registrations-section {
  padding: 25px;
}

.section-header {
  margin-bottom: 22px;
}

.section-header h2 {
  font-size: 20px;
  margin: 0 0 6px;
}

.section-header p {
  color: #64748b;
  font-size: 13px;
  margin: 0;
}

.result-count {
  background: #eff6ff;
  color: #2563eb;
  padding: 7px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.filter-toolbar {
  display: flex;
  gap: 15px;
  margin-bottom: 22px;
}

.filter-toolbar input,
.filter-toolbar select {
  padding: 12px 15px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 14px;
  background: #ffffff;
  color: #334155;
  outline: none;
}

.filter-toolbar input {
  flex: 1;
  min-width: 0;
}

.filter-toolbar input:focus,
.filter-toolbar select:focus {
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.filter-toolbar select {
  min-width: 220px;
}

.table-container {
  width: 100%;
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  white-space: nowrap;
}

thead {
  background: #f8fafc;
}

th {
  padding: 15px;
  color: #64748b;
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  border-bottom: 1px solid #e2e8f0;
}

td {
  padding: 17px 15px;
  font-size: 13px;
  border-bottom: 1px solid #f1f5f9;
  color: #475569;
}

tbody tr:hover {
  background: #f8fafc;
}

tbody tr:last-child td {
  border-bottom: none;
}

.participant-name {
  color: #1e293b;
  font-weight: 600;
}

.category-badge {
  display: inline-block;
  background: #eff6ff;
  color: #2563eb;
  padding: 6px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
}

.reference {
  color: #64748b;
  font-size: 12px;
}

.empty-message {
  text-align: center;
  padding: 35px;
  color: #94a3b8;
}

.message {
  padding: 30px;
  text-align: center;
  color: #64748b;
}

.error-message {
  color: #dc2626;
}

.pagination {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 15px;
  margin-top: 22px;
  padding-top: 18px;
  border-top: 1px solid #e2e8f0;
}

.pagination-info {
  color: #64748b;
  font-size: 13px;
  margin: 0;
}

.page-button {
  padding: 8px 12px;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  background: #ffffff;
  color: #475569;
  font-size: 13px;
  cursor: pointer;
}

.page-button:hover:not(:disabled) {
  border-color: #2563eb;
  color: #2563eb;
}

.page-button.active {
  background: #2563eb;
  border-color: #2563eb;
  color: #ffffff;
}

.page-button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

@media (max-width: 950px) {
  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .charts-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 700px) {
  .admin-dashboard {
    padding: 20px 15px;
    margin: 20px auto;
  }

  .dashboard-header,
  .admin-navigation,
  .section-header,
  .pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .dashboard-header h1 {
    font-size: 24px;
  }

  .stats-grid {
    grid-template-columns: 1fr;
  }

  .filter-toolbar {
    flex-direction: column;
  }

  .filter-toolbar select {
    width: 100%;
  }

  .registrations-section {
    padding: 18px 12px;
  }

  .chart-card {
    padding: 18px 14px;
  }
}
</style>
