<script setup>
import { ref, computed, onMounted } from 'vue'

const searchQuery = ref('')
const selectedCategory = ref('')
const events = ref([])
const loading = ref(true)
const errorMessage = ref('')

const filteredEvents = computed(() => {
  return events.value.filter((event) => {
    const query = searchQuery.value.toLowerCase().trim()

    const matchesSearch =
      event.name.toLowerCase().includes(query) ||
      event.location.toLowerCase().includes(query)

    const matchesCategory =
      !selectedCategory.value ||
      event.category === selectedCategory.value

    return matchesSearch && matchesCategory
  })
})

function formatDate(date) {
  if (!date) return ''

  const parsedDate = new Date(`${date}T00:00:00`)

  return parsedDate.toLocaleDateString('en-CA', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  })
}

function formatDistance(distance) {
  return `${Number(distance)} KM`
}

function getEventIcon(category) {
  const icons = {
    marathon: '🏃',
    'half-marathon': '🌆',
    '10k': '🏅',
    '5k': '🏃',
    trail: '🌲',
  }

  return icons[category] || '🏃'
}

function getEventColor(category) {
  const colors = {
    marathon: 'orange',
    'half-marathon': 'blue',
    '10k': 'green',
    '5k': 'orange',
    trail: 'green',
  }

  return colors[category] || 'orange'
}

async function fetchEvents() {
  loading.value = true
  errorMessage.value = ''

  try {
    const response = await fetch('http://127.0.0.1:8000/api/events')

    if (!response.ok) {
      throw new Error('Unable to load events.')
    }

    events.value = await response.json()
  } catch (error) {
    console.error('Error fetching events:', error)
    errorMessage.value =
      'Unable to load events. Please check that the Laravel server is running.'
  } finally {
    loading.value = false
  }
}

function searchEvents() {
  console.log('Matching events:', filteredEvents.value)
}

onMounted(() => {
  fetchEvents()
})
</script>

<template>
  <div class="app">
    <header class="site-header">
      <a href="/" class="logo">Race<span>Hub</span></a>

      <nav>
        <a href="#">Discover Events</a>
        <a href="#">How It Works</a>
        <a href="#">About</a>
      </nav>

      <a href="#" class="header-button">Find Your Race</a>
    </header>

    <main>
      <template v-if="$route.path === '/'">
        <section class="hero">
          <p class="eyebrow">YOUR NEXT CHALLENGE STARTS HERE</p>

          <h1>
            Find Your Race.<br />
            <span>Own Your Moment.</span>
          </h1>

          <p class="hero-description">
            Discover running events, explore new challenges,
            and take the first step towards your next finish line.
          </p>

          <div class="hero-actions">
            <a href="#" class="primary-button">Explore Events →</a>
            <a href="#" class="secondary-button">Learn More</a>
          </div>
        </section>

        <section class="event-search">
          <div class="search-heading">
            <p class="eyebrow">START YOUR JOURNEY</p>
            <h2>Find your next event</h2>
            <p>Discover races and challenges happening near you.</p>
          </div>

          <div class="search-form">
            <input
              type="text"
              v-model="searchQuery"
              placeholder="Search event or location"
            />

            <select v-model="selectedCategory">
              <option value="">All event types</option>
              <option value="marathon">Marathon</option>
              <option value="half-marathon">Half Marathon</option>
              <option value="5k">5K Run</option>
              <option value="10k">10K Run</option>
              <option value="trail">Trail Running</option>
            </select>

            <button type="button" @click="searchEvents">
              Search Events →
            </button>
          </div>
        </section>

        <section class="events-section">
          <div class="events-heading">
            <div>
              <p class="eyebrow">EXPLORE AND DISCOVER</p>
              <h2>Upcoming events</h2>
              <p>Find an event and make your next achievement happen.</p>
            </div>

            <span class="event-count">
              {{ filteredEvents.length }} Events
            </span>
          </div>

          <div v-if="loading" class="no-events">
            <p>Loading events...</p>
          </div>

          <div v-else-if="errorMessage" class="no-events">
            <h3>Something went wrong</h3>
            <p>{{ errorMessage }}</p>
            <button class="event-button retry-button" @click="fetchEvents">
              Try Again
            </button>
          </div>

          <div v-else-if="filteredEvents.length" class="events-grid">
            <article
              v-for="event in filteredEvents"
              :key="event.id"
              class="event-card"
            >
              <div class="event-visual" :class="getEventColor(event.category)">
                <span class="event-icon">
                  {{ getEventIcon(event.category) }}
                </span>
                <span class="event-distance">
                  {{ formatDistance(event.distance) }}
                </span>
              </div>

              <div class="event-content">
                <p class="event-date">{{ formatDate(event.event_date) }}</p>
                <h3>{{ event.name }}</h3>
                <p class="event-location">📍 {{ event.location }}</p>

                <RouterLink
                  :to="`/events/${event.id}`"
                  class="event-button"
                >
                  View Details →
                </RouterLink>
              </div>
            </article>
          </div>

          <div v-else class="no-events">
            <h3>No events found</h3>
            <p>Try another event name, location or category.</p>
          </div>
        </section>
      </template>

      <RouterView v-else />
    </main>
  </div>
</template>

<style>
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: Arial, sans-serif;
  background: #f3f5f8;
  color: #14243a;
}

.site-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 24px 8%;
  background: white;
}

.logo {
  font-size: 26px;
  font-weight: 800;
  color: #14243a;
  text-decoration: none;
}

.logo span,
.hero h1 span {
  color: #ff6b35;
}

nav {
  display: flex;
  gap: 32px;
}

nav a {
  text-decoration: none;
  color: #14243a;
  font-size: 14px;
  font-weight: 600;
}

.header-button,
.primary-button {
  background: #ff6b35;
  color: white;
  text-decoration: none;
  padding: 13px 22px;
  border-radius: 6px;
  font-weight: 700;
}

.hero {
  text-align: center;
  padding: 110px 20px 130px;
  background: #14243a;
  color: white;
}

.eyebrow {
  color: #ff9a70;
  font-size: 13px;
  font-weight: 700;
  letter-spacing: 2px;
  margin-bottom: 24px;
}

.hero h1 {
  font-size: clamp(42px, 6vw, 72px);
  line-height: 1.15;
  margin-bottom: 24px;
}

.hero-description {
  max-width: 600px;
  margin: 0 auto 34px;
  color: #d4dce7;
  font-size: 17px;
  line-height: 1.7;
}

.hero-actions {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 16px;
}

.secondary-button {
  color: white;
  text-decoration: none;
  padding: 13px 22px;
  border: 1px solid #718096;
  border-radius: 6px;
}

@media (max-width: 650px) {
  .site-header {
    flex-wrap: wrap;
    gap: 18px;
  }

  nav {
    order: 3;
    width: 100%;
    justify-content: center;
    gap: 16px;
  }

  .header-button {
    padding: 10px 14px;
    font-size: 13px;
  }

  .hero {
    padding: 85px 20px;
  }

  .hero-actions {
    flex-direction: column;
  }
}

.event-search {
  max-width: 1050px;
  margin: -45px auto 70px;
  padding: 35px;
  background: white;
  border-radius: 12px;
  box-shadow: 0 12px 35px rgba(20, 36, 58, 0.10);
  position: relative;
}

.search-heading {
  margin-bottom: 24px;
}

.search-heading .eyebrow {
  color: #ff6b35;
  margin-bottom: 10px;
}

.search-heading h2 {
  font-size: 28px;
  margin-bottom: 8px;
}

.search-heading p:last-child {
  color: #718096;
}

.search-form {
  display: grid;
  grid-template-columns: 2fr 1fr auto;
  gap: 12px;
}

.search-form input,
.search-form select {
  width: 100%;
  padding: 15px;
  border: 1px solid #dce2e9;
  border-radius: 6px;
  font-size: 14px;
  background: white;
}

.search-form button {
  padding: 15px 22px;
  border: none;
  border-radius: 6px;
  background: #ff6b35;
  color: white;
  font-weight: 700;
  cursor: pointer;
}

@media (max-width: 650px) {
  .event-search {
    margin: -35px 16px 50px;
    padding: 24px;
  }

  .search-form {
    grid-template-columns: 1fr;
  }
}

.events-section {
  max-width: 1100px;
  margin: 0 auto;
  padding: 20px 20px 90px;
}

.events-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
}

.events-heading .eyebrow {
  color: #ff6b35;
  margin-bottom: 10px;
}

.events-heading h2 {
  font-size: 32px;
  margin-bottom: 10px;
}

.events-heading p:last-child {
  color: #718096;
}

.event-count {
  background: white;
  padding: 10px 16px;
  border-radius: 20px;
  font-weight: 700;
}

.events-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 24px;
}

.event-card {
  background: white;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 8px 25px rgba(20, 36, 58, 0.07);
  transition: transform 0.2s ease;
}

.event-card:hover {
  transform: translateY(-5px);
}

.event-visual {
  height: 175px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 24px;
}

.event-visual.orange {
  background: linear-gradient(135deg, #ffb18e, #ff6b35);
}

.event-visual.blue {
  background: linear-gradient(135deg, #a9c9e8, #527fae);
}

.event-visual.green {
  background: linear-gradient(135deg, #a8d8bd, #438b68);
}

.event-icon {
  font-size: 58px;
}

.event-distance {
  background: white;
  color: #14243a;
  padding: 8px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 800;
}

.event-content {
  padding: 24px;
}

.event-date {
  color: #ff6b35;
  font-size: 13px;
  font-weight: 700;
  margin-bottom: 12px;
}

.event-content h3 {
  font-size: 19px;
  line-height: 1.4;
  margin-bottom: 12px;
}

.event-location {
  color: #718096;
  font-size: 14px;
  margin-bottom: 22px;
}

.event-button {
  width: 100%;
  padding: 12px;
  background: #14243a;
  color: white;
  border: none;
  border-radius: 6px;
  font-weight: 700;
  cursor: pointer;
  display: block;
  text-align: center;
  text-decoration: none;
}

.event-button:hover {
  background: #ff6b35;
}

.no-events {
  background: white;
  padding: 45px;
  text-align: center;
  border-radius: 12px;
  color: #718096;
}

.no-events h3 {
  color: #14243a;
  margin-bottom: 10px;
}

.retry-button {
  max-width: 160px;
  margin: 20px auto 0;
}

@media (max-width: 750px) {
  .events-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 550px) {
  .events-grid {
    grid-template-columns: 1fr;
  }

  .events-heading {
    align-items: flex-start;
    gap: 15px;
  }

  .events-heading h2 {
    font-size: 26px;
  }
}
</style>
