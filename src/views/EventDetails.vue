
<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()

const event = ref(null)
const loading = ref(true)
const errorMessage = ref('')

function formatDate(date) {
  if (!date) return ''

  return new Date(`${date}T00:00:00`).toLocaleDateString('en-CA', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  })
}

function formatDistance(distance) {
  return `${Number(distance)} KM`
}

function formatCategory(category) {
  const categories = {
    marathon: 'Marathon',
    'half-marathon': 'Half Marathon',
    '10k': '10K Run',
    '5k': '5K Run',
    trail: 'Trail Running',
  }

  return categories[category] || category
}

async function fetchEvent() {
  loading.value = true
  errorMessage.value = ''
  event.value = null

  try {
    const response = await fetch(
      `http://127.0.0.1:8000/api/events/${route.params.id}`,
    )

    if (response.status === 404) {
      errorMessage.value = 'Event not found.'
      return
    }

    if (!response.ok) {
      throw new Error('Unable to load event details.')
    }

    event.value = await response.json()
  } catch (error) {
    console.error('Error fetching event:', error)
    errorMessage.value =
      'Unable to load event details. Please check that the Laravel server is running.'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchEvent()
})
</script>

<template>
  <main class="details-page">
    <RouterLink to="/" class="back-link">← Back to events</RouterLink>

    <div v-if="loading" class="message-card">
      <p>Loading event details...</p>
    </div>

    <div v-else-if="errorMessage" class="not-found">
      <h2>{{ errorMessage }}</h2>
      <RouterLink to="/">Return to events</RouterLink>
    </div>

    <div v-else-if="event" class="details-card">
      <div class="details-banner">
        <span>🏃</span>
        <span class="distance">{{ formatDistance(event.distance) }}</span>
      </div>

      <div class="details-content">
        <p class="category">{{ formatCategory(event.category) }}</p>

        <h1>{{ event.name }}</h1>

        <p class="description">
          {{ event.description || 'More event information will be available soon.' }}
        </p>

        <div class="details-info">
          <div>
            <span>EVENT DATE</span>
            <strong>{{ formatDate(event.event_date) }}</strong>
          </div>

          <div>
            <span>LOCATION</span>
            <strong>{{ event.location }}</strong>
          </div>

          <div>
            <span>DISTANCE</span>
            <strong>{{ formatDistance(event.distance) }}</strong>
          </div>
        </div>

        <RouterLink
          :to="`/events/${event.id}/register`"
          class="register-button"
        >
          Register for Event
        </RouterLink>
      </div>
    </div>
  </main>
</template>

<style scoped>
.details-page {
  min-height: 100vh;
  padding: 50px 20px;
  background: #f3f5f8;
}

.back-link {
  display: block;
  max-width: 900px;
  margin: 0 auto 25px;
  color: #14243a;
  text-decoration: none;
  font-weight: 700;
}

.details-card {
  max-width: 900px;
  margin: auto;
  background: white;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 10px 30px rgba(20, 36, 58, 0.08);
}

.details-banner {
  min-height: 220px;
  background: linear-gradient(135deg, #14243a, #315579);
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 40px;
}

.details-banner > span:first-child {
  font-size: 85px;
}

.distance {
  background: #ff6b35;
  color: white;
  padding: 12px 18px;
  border-radius: 25px;
  font-weight: 800;
}

.details-content {
  padding: 40px;
}

.category {
  color: #ff6b35;
  font-weight: 800;
  margin-bottom: 12px;
  text-transform: uppercase;
}

.details-content h1 {
  font-size: 34px;
  margin-bottom: 18px;
  color: #14243a;
}

.description {
  color: #718096;
  line-height: 1.8;
  margin-bottom: 30px;
}

.details-info {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  padding: 25px 0;
  border-top: 1px solid #e5e9ef;
  border-bottom: 1px solid #e5e9ef;
}

.details-info div {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.details-info span {
  font-size: 11px;
  color: #718096;
  font-weight: 700;
}

.details-info strong {
  color: #14243a;
}

.register-button {
  display: inline-block;
  margin-top: 28px;
  padding: 14px 28px;
  background: #ff6b35;
  color: white;
  text-decoration: none;
  font-size: 16px;
  font-weight: 600;
  border-radius: 6px;
  text-align: center;
  transition: background-color 0.3s ease;
}

.register-button:hover {
  background-color: #e85a28;
}

.message-card,
.not-found {
  max-width: 900px;
  margin: auto;
  padding: 60px;
  background: white;
  border-radius: 14px;
  text-align: center;
  color: #718096;
}

.not-found h2 {
  color: #14243a;
  margin-bottom: 15px;
}

.not-found a {
  color: #ff6b35;
  text-decoration: none;
  font-weight: 700;
}

@media (max-width: 600px) {
  .details-content {
    padding: 25px;
  }

  .details-content h1 {
    font-size: 27px;
  }

  .details-info {
    grid-template-columns: 1fr;
  }
}
</style>
