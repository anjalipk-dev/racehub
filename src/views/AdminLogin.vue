
<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'

const router = useRouter()

const email = ref('')
const password = ref('')
const errorMessage = ref('')
const isLoading = ref(false)

const login = async () => {
  errorMessage.value = ''
  isLoading.value = true

  try {
    const response = await fetch('http://127.0.0.1:8000/api/login', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({
        email: email.value,
        password: password.value,
      }),
    })

    const data = await response.json()

    if (!response.ok) {
      throw new Error(data.message || 'Login failed.')
    }

    localStorage.setItem('racehub_token', data.token)
    localStorage.setItem('racehub_user', JSON.stringify(data.user))

    router.push('/admin')
  } catch (error) {
    errorMessage.value = error.message || 'Unable to log in.'
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <main class="login-page">
    <section class="login-card">
      <div class="logo">RaceHub</div>

      <h1>Admin Login</h1>
      <p class="subtitle">Sign in to manage RaceHub events and registrations.</p>

      <form @submit.prevent="login">
        <label for="email">Email address</label>
        <input
          id="email"
          v-model="email"
          type="email"
          placeholder="Enter your email"
          required
        />

        <label for="password">Password</label>
        <input
          id="password"
          v-model="password"
          type="password"
          placeholder="Enter your password"
          required
        />

        <p v-if="errorMessage" class="error-message">
          {{ errorMessage }}
        </p>

        <button type="submit" :disabled="isLoading">
          {{ isLoading ? 'Signing in...' : 'Sign In' }}
        </button>
      </form>

      <RouterLink to="/" class="back-link">
        ← Back to homepage
      </RouterLink>
    </section>
  </main>
</template>

<style scoped>
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background: #f3f6fb;
}

.login-card {
  width: 100%;
  max-width: 430px;
  padding: 42px;
  background: white;
  border-radius: 16px;
  box-shadow: 0 10px 35px rgba(0, 0, 0, 0.08);
}

.logo {
  color: #2563eb;
  font-size: 26px;
  font-weight: 800;
  margin-bottom: 28px;
}

h1 {
  margin: 0 0 10px;
  color: #172033;
  font-size: 28px;
}

.subtitle {
  margin-bottom: 30px;
  color: #64748b;
  line-height: 1.6;
}

form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

label {
  color: #334155;
  font-size: 14px;
  font-weight: 600;
}

input {
  padding: 13px 14px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 15px;
  margin-bottom: 10px;
}

input:focus {
  outline: none;
  border-color: #2563eb;
}

button {
  margin-top: 10px;
  padding: 14px;
  border: none;
  border-radius: 8px;
  background: #2563eb;
  color: white;
  font-size: 16px;
  font-weight: 700;
  cursor: pointer;
}

button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.error-message {
  color: #dc2626;
  font-size: 14px;
}

.back-link {
  display: block;
  margin-top: 25px;
  color: #64748b;
  text-align: center;
  text-decoration: none;
  font-size: 14px;
}
</style>
