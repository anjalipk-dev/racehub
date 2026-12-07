
<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()

const selectedEvent = ref(null)
const loading = ref(true)
const eventError = ref('')

const registrationReference = ref('')

const form = ref({
  fullName: '',
  email: '',
  emergencyContact: '',
  category: '',
})

const submitted = ref(false)
const submitting = ref(false)
const errors = ref({})

function formatDate(date) {
  if (!date) return ''

  return new Date(`${date}T00:00:00`).toLocaleDateString('en-CA', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  })
}

async function fetchEvent() {
  loading.value = true
  eventError.value = ''

  try {
    const response = await fetch(
      `http://127.0.0.1:8000/api/events/${route.params.id}`,
    )

    if (response.status === 404) {
      eventError.value = 'Event not found.'
      return
    }

    if (!response.ok) {
      throw new Error('Unable to load event details.')
    }

    selectedEvent.value = await response.json()
  } catch (error) {
    console.error('Error fetching event:', error)
    eventError.value =
      'Unable to load event. Please check that the Laravel server is running.'
  } finally {
    loading.value = false
  }
}

async function submitRegistration() {
  errors.value = {}

  if (!form.value.fullName.trim()) {
    errors.value.fullName = 'Please enter your full name.'
  }

  if (!form.value.email.trim()) {
    errors.value.email = 'Please enter your email address.'
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.value.email)) {
    errors.value.email = 'Please enter a valid email address.'
  }

  if (!form.value.emergencyContact.trim()) {
    errors.value.emergencyContact = 'Please enter an emergency contact.'
  }

  if (!form.value.category) {
    errors.value.category = 'Please select a running category.'
  }

  if (Object.keys(errors.value).length > 0) {
    return
  }

  if (!selectedEvent.value) {
    eventError.value = 'The selected event could not be found.'
    return
  }

  submitting.value = true

  try {
    const response = await fetch(
      'http://127.0.0.1:8000/api/registrations',
      {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({
          participant_name: form.value.fullName.trim(),
          email: form.value.email.trim(),
          emergency_contact: form.value.emergencyContact.trim(),
          event_id: Number(route.params.id),
          event_name: selectedEvent.value.name,
          running_category: form.value.category,
        }),
      },
    )

    const data = await response.json()

    if (!response.ok) {
      throw new Error(data.message || 'Registration failed.')
    }

    registrationReference.value =
      data.registration.registration_reference

    submitted.value = true
  } catch (error) {
    console.error('Registration error:', error)
    alert(error.message || 'Could not connect to the server.')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchEvent()
})
</script>

<template>
  <section class="registration-page">
    <div class="registration-container">

      <div v-if="loading" class="message">
        <p>Loading event information...</p>
      </div>

      <div v-else-if="eventError" class="message error-message">
        <h2>{{ eventError }}</h2>
        <RouterLink to="/" class="back-button">
          Back to Events
        </RouterLink>
      </div>

      <template v-else-if="selectedEvent && !submitted">
        <h1>Register for {{ selectedEvent.name }}</h1>

        <div class="event-info">
          <p><strong>Event:</strong> {{ selectedEvent.name }}</p>
          <p><strong>Location:</strong> {{ selectedEvent.location }}</p>
          <p><strong>Date:</strong> {{ formatDate(selectedEvent.event_date) }}</p>
          <p><strong>Distance:</strong> {{ Number(selectedEvent.distance) }} KM</p>
        </div>

        <p>Complete your details to register for your race.</p>

        <h2>Participant Information</h2>
        <p>Please enter your details to reserve your place.</p>

        <form @submit.prevent="submitRegistration">
          <div class="form-group">
            <label for="fullName">Full Name</label>
            <input
              id="fullName"
              v-model="form.fullName"
              type="text"
              placeholder="Enter your full name"
            />
            <small v-if="errors.fullName">{{ errors.fullName }}</small>
          </div>

          <div class="form-group">
            <label for="email">Email Address</label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              placeholder="Enter your email"
            />
            <small v-if="errors.email">{{ errors.email }}</small>
          </div>

          <div class="form-group">
            <label for="emergencyContact">Emergency Contact</label>
            <input
              id="emergencyContact"
              v-model="form.emergencyContact"
              type="text"
              placeholder="Enter emergency contact number"
            />
            <small v-if="errors.emergencyContact">
              {{ errors.emergencyContact }}
            </small>
          </div>

          <div class="form-group">
            <label for="category">Running Category</label>
            <select id="category" v-model="form.category">
              <option value="">Select a category</option>
              <option value="5K">5K</option>
              <option value="10K">10K</option>
              <option value="Half Marathon">Half Marathon</option>
              <option value="Marathon">Marathon</option>
            </select>
            <small v-if="errors.category">{{ errors.category }}</small>
          </div>

          <button type="submit" :disabled="submitting">
            {{ submitting ? 'Submitting...' : 'Complete Registration' }}
          </button>
        </form>
      </template>

      <div v-else-if="submitted" class="success-message">
        <h1>Registration Successful!</h1>

        <p>Thank you, {{ form.fullName }}!</p>
        <p>Your registration has been received.</p>

        <div class="confirmation-details">
          <h2>Registration Details</h2>

          <p><strong>Reference:</strong> {{ registrationReference }}</p>
          <p><strong>Participant:</strong> {{ form.fullName }}</p>
          <p><strong>Email:</strong> {{ form.email }}</p>
          <p><strong>Emergency Contact:</strong> {{ form.emergencyContact }}</p>
          <p><strong>Event:</strong> {{ selectedEvent.name }}</p>
          <p><strong>Location:</strong> {{ selectedEvent.location }}</p>
          <p><strong>Date:</strong> {{ formatDate(selectedEvent.event_date) }}</p>
          <p><strong>Category:</strong> {{ form.category }}</p>
        </div>

        <RouterLink to="/" class="back-button">
          Back to Events
        </RouterLink>
      </div>

    </div>
  </section>
</template>

<style scoped>
.registration-page {
  background: #f3f5f8;
  min-height: 80vh;
  padding: 60px 20px;
}

.registration-container {
  max-width: 600px;
  margin: 0 auto;
  background: white;
  padding: 35px;
  border-radius: 12px;
}

.registration-container h1 {
  color: #14243a;
  margin-bottom: 10px;
}

.registration-container p {
  color: #64748b;
  margin-bottom: 25px;
}

.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  font-weight: 600;
  margin-bottom: 8px;
  color: #14243a;
}

.form-group input,
.form-group select {
  width: 100%;
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 15px;
  box-sizing: border-box;
}

.form-group small {
  display: block;
  color: #dc2626;
  margin-top: 6px;
}

.registration-container button {
  width: 100%;
  padding: 14px;
  background: #ff6b35;
  color: white;
  border: none;
  border-radius: 6px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
}

.registration-container button:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.success-message {
  text-align: center;
  padding: 30px 0;
}

.event-info {
  background: #f3f5f8;
  padding: 15px 20px;
  border-radius: 8px;
  margin-bottom: 25px;
}

.event-info p {
  margin: 8px 0;
  color: #14243a;
}

.confirmation-details {
  background: #f3f5f8;
  padding: 20px;
  margin: 25px 0;
  border-radius: 8px;
  text-align: left;
}

.confirmation-details h2 {
  color: #14243a;
  margin-bottom: 15px;
}

.confirmation-details p {
  margin: 10px 0;
  color: #14243a;
}

.back-button {
  display: inline-block;
  padding: 12px 24px;
  background: #14243a;
  color: white;
  text-decoration: none;
  border-radius: 6px;
  font-weight: 600;
}

.back-button:hover {
  background: #243c5a;
}

.message {
  text-align: center;
  padding: 50px 20px;
}

.error-message h2 {
  color: #14243a;
  margin-bottom: 25px;
}
</style>
