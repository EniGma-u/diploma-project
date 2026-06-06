<template>
  <div class="app-page">
    <header class="app-navbar">
      <div class="app-nav-container">
        <div class="app-logo" @click="resetToHome" style="cursor:pointer">
          <span class="app-logo-accent">Web</span>Test
        </div>        
        
        <button class="app-burger" :class="{ open: showMobileMenu }" @click.stop="showMobileMenu = !showMobileMenu" aria-label="Toggle menu">
          <span class="burger-line"></span>
          <span class="burger-line"></span>
          <span class="burger-line"></span>
        </button>

        <nav class="app-menu">
          <template v-if="!isLoggedIn">
            <a href="#" class="app-nav-link">Возможности</a>
            <a href="#" class="app-nav-link">Как это работает</a>
          </template>

          <div class="app-nav-actions">
            <button class="ui-btn-icon" @click="toggleTheme">
              {{ currentTheme === 'light' ? '🌙' : '☀️' }}
            </button>

            <template v-if="!isLoggedIn">
              <button class="ui-btn-text" @click="showLogin=true">Войти</button>
              <button class="ui-btn-primary small" @click="showRegister=true">Регистрация</button>
            </template>

            <template v-else>
              <div class="nav-xp-wrapper" v-if="currentUser?.role !== 'admin'">
                <div class="nav-xp-top">
                  <span class="xp-label">XP</span>
                  <span class="xp-val">{{ Math.round(displayedXp) }}/{{ xpMax }}</span>
                </div>
                <div class="nav-xp-bar">
                  <div class="nav-xp-fill" :style="{ width: xpPercent + '%' }"></div>
                </div>
              </div>

              <button 
                v-if="currentUser?.role === 'admin'" 
                class="app-admin-badge" 
                @click="router.push('/admin')"
              >
                🛡 Панель управления
              </button>

              <div v-else class="nav-user-chip-modern" @click="router.push('/dashboard')">
                <div class="user-meta">
                  <span class="user-name">{{ currentUser?.username }}</span>
                  <span class="user-lvl">Уровень 5</span>
                </div>
                <div class="user-avatar-placeholder">👤</div>
              </div>

              <button class="ui-btn-text danger" @click="logout">Выйти</button>
            </template>
          </div>
        </nav>
      </div>
    </header>

    <transition name="slide-down">
      <div v-if="showMobileMenu" class="mobile-menu" @click.self="showMobileMenu = false">
        <div class="mobile-menu-inner" @click.stop>
          <div class="mobile-menu-header">
            <span class="mobile-menu-title">Меню</span>
            <button class="ui-btn-icon mobile-theme-button" @click="toggleTheme" type="button">
              {{ currentTheme === 'light' ? '🌙 Ночь' : '☀️ День' }}
            </button>
          </div>

          <template v-if="isLoggedIn">
            <div class="mobile-role-block">
              <div class="nav-xp-wrapper" v-if="currentUser?.role !== 'admin'">
                <div class="nav-xp-top">
                  <span class="xp-label">XP</span>
                  <span class="xp-val">750/1000</span>
                </div>
                <div class="nav-xp-bar">
                  <div class="nav-xp-fill" style="width: 75%"></div>
                </div>
              </div>

              <button
                v-if="currentUser?.role === 'admin'"
                class="app-admin-badge"
                type="button"
                @click="router.push('/admin'); showMobileMenu=false"
              >
                🛡 Панель управления
              </button>

              <div
                v-else
                class="nav-user-chip-modern"
                @click="router.push('/dashboard'); showMobileMenu=false"
              >
                <div class="user-meta">
                  <span class="user-name">{{ currentUser?.username }}</span>
                  <span class="user-lvl">Уровень 5</span>
                </div>
                <div class="user-avatar-placeholder">👤</div>
              </div>

              <button class="ui-btn-text danger" type="button" @click="logout(); showMobileMenu=false">Выйти</button>
            </div>
          </template>

          <template v-if="isHomeRoute">
            <a href="#" class="mobile-link">Возможности</a>
            <a href="#" class="mobile-link">Как это работает</a>
            <div class="mobile-actions">
              <button class="ui-btn-primary" @click="showRegister=true; showMobileMenu=false">Регистрация</button>
              <button class="ui-btn-text" @click="showLogin=true; showMobileMenu=false">Войти</button>
            </div>
          </template>

          <template v-else-if="isDashboardRoute">
            <p class="mobile-section-title">Кабинет</p>
            <button v-for="item in dashboardTabs" :key="item.tab" class="mobile-link" @click="openDashboardTab(item.tab)">
              {{ item.label }}
            </button>
            <div class="mobile-actions">
              <button class="ui-btn-primary" @click="(currentUser?.role === 'admin' ? router.push('/admin') : router.push('/dashboard')); showMobileMenu=false">
                {{ currentUser?.role === 'admin' ? 'Панель управления' : 'Мой кабинет' }}
              </button>
            </div>
          </template>

          <template v-else-if="isAdminRoute">
            <p class="mobile-section-title">Админ</p>
            <button v-for="item in adminTabs" :key="item.tab" class="mobile-link" @click="openAdminTab(item.tab)">
              {{ item.label }}
            </button>
            <div class="mobile-actions">
              <button class="ui-btn-primary" @click="router.push('/dashboard'); showMobileMenu=false">Кабинет</button>
            </div>
          </template>

          <template v-else>
            <a href="#" class="mobile-link">Возможности</a>
            <a href="#" class="mobile-link">Как это работает</a>
            <div class="mobile-actions">
              <button class="ui-btn-primary" @click="showRegister=true; showMobileMenu=false">Регистрация</button>
              <button class="ui-btn-text" @click="showLogin=true; showMobileMenu=false">Войти</button>
            </div>
          </template>
        </div>
      </div>
    </transition>

    <main class="app-main-content">
      <section v-if="!isLoggedIn && route.path === '/'" class="app-hero fade-in">
        <div class="hero-glow"></div>
        <div class="app-hero-container">
          <div class="app-hero-left">
            <div class="hero-badge"><span class="pulse-dot"></span>Platform v2.0</div>
            <h1 class="hero-title">Учись. Тестируй. <br><span class="app-text-gradient">Анализируй.</span></h1>
            <p class="hero-subtitle">Система для закрепления знаний. Решай задачи по Pascal и PHP, проходи тесты и отслеживай прогресс в реальном времени.</p>
            <div class="app-hero-buttons">
              <button class="ui-btn-primary hero-btn" @click="showRegister=true">Создать аккаунт</button>
              <button class="ui-btn-secondary hero-btn glass-mode" @click="showLogin=true">Войти в кабинет</button>
            </div>
            <div class="hero-stats-row">
              <div class="stat-box"><strong>SQL</strong> <span>Data</span></div>
              <div class="stat-box"><strong>PHP</strong> <span>Backend</span></div>
              <div class="stat-box"><strong>XP</strong> <span>System</span></div>
            </div>
          </div>
          <div class="app-hero-right">
            <div class="hero-visual-stack">
              <div class="glass-morphism card-top">
                <div class="glass-label">Результат:</div>
                <div class="glass-val">Pascal 10/10</div>
              </div>
              <div class="glass-morphism card-bottom">
                <div class="glass-label">Статус:</div>
                <div class="glass-val" style="color: #10b981;">Online</div>
              </div>
              <img src="https://images.unsplash.com/photo-1620641788421-7a1c342ea42e?q=80&w=1000" alt="3D Abstract" class="hero-3d-img" />
            </div>
          </div>
        </div>
      </section>

      <section v-if="!isLoggedIn && route.path === '/'" class="ai-workflow-section fade-in">
        <div class="app-container">
          <h2 class="workflow-title">Как это <span class="app-text-gradient">работает</span></h2>
          <div class="workflow-grid">
            <div class="workflow-steps">
              <div 
                v-for="(step, index) in steps" 
                :key="index" 
                class="step-card" 
                :class="{ 'is-active': activeStep === index }"
              >
                <div class="step-icon">{{ step.icon }}</div>
                <div class="step-info">
                  <h4>{{ step.title }}</h4>
                  <div v-if="activeStep === index" class="step-progress-bar">
                    <div class="progress-fill"></div>
                  </div>
                </div>
              </div>
            </div>

            <div class="workflow-preview glass-morphism">
              <div class="preview-header">
                <div class="dots"><span></span><span></span><span></span></div>
                <div class="tab-name">WebTest Platform</div>
              </div>
              <div class="preview-ui-mock">
                <transition name="fade-code" mode="out-in">
                  <div :key="activeStep" class="mock-content">
                    <span class="mock-tag">Этап {{ activeStep + 1 }}</span>
                    <h3>{{ steps[activeStep].desc }}</h3>
                  </div>
                </transition>
                <div class="mock-options">
                  <div class="opt" :class="{ active: activeStep === 1 }"></div>
                  <div class="opt"></div>
                  <div class="opt" :class="{ active: activeStep === 2 }"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <div class="app-router-container">
        <router-view 
          :isAdmin="currentUser?.role === 'admin'" 
          :userId="currentUser?.id"
          @start-test="onStartTest"
          @logout="logout"
        />
      </div>
    </main>

    <footer class="app-footer footer-compact">
      <div class="app-container footer-bottom-inner">
        <span>© 2026 WebTest</span>
        <span>Vue 3 · PHP 8 · MySQL</span>
      </div>
    </footer>

    <div v-if="showLogin" class="app-modal" @click.self="showLogin=false">
      <div class="app-modal-box fade-in">
        <h3>Вход в систему</h3>
        <input v-model="loginField" placeholder="Логин" class="ui-input" @keyup.enter="handleLogin">
        <input v-model="passwordField" type="password" placeholder="Пароль" class="ui-input" @keyup.enter="handleLogin">
        <button class="ui-btn-primary" style="width: 100%" @click="handleLogin">Войти</button>
        <button class="ui-btn-text" style="width: 100%" @click="showLogin=false">Отмена</button>
      </div>
    </div>

    <div v-if="showRegister" class="app-modal" @click.self="showRegister=false">
      <div class="app-modal-box fade-in">
        <h3>Регистрация</h3>
        <input v-model="regLogin" placeholder="Придумайте логин" class="ui-input">
        <input v-model="regPassword" type="password" placeholder="Придумайте пароль" class="ui-input">
        <button class="ui-btn-primary" style="width: 100%" @click="handleRegister">Создать аккаунт</button>
        <button class="ui-btn-text" style="width: 100%" @click="showRegister=false">Закрыть</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { API_URL } from './config.js'

const router = useRouter()
const route = useRoute()

// --- ТЕМА ---
const currentTheme = ref(localStorage.getItem('theme') || 'dark')
const toggleTheme = () => {
  currentTheme.value = currentTheme.value === 'light' ? 'dark' : 'light'
  document.documentElement.setAttribute('data-theme', currentTheme.value)
  localStorage.setItem('theme', currentTheme.value)
}

// --- ШАГИ WORKFLOW (ПОЛЬЗОВАТЕЛЬСКИЕ) ---
const activeStep = ref(0)
const steps = [
  { title: 'Выбор темы', icon: '📚', desc: 'Выберите интересующий раздел: от основ Pascal до сложных структур SQL.' },
  { title: 'Решение задач', icon: '⚡', desc: 'Проходите интерактивные тесты с мгновенной проверкой ваших ответов.' },
  { title: 'Прогресс и XP', icon: '🏆', desc: 'Зарабатывайте очки опыта, повышайте уровень и анализируйте ошибки.' }
]

onMounted(() => {
  document.documentElement.setAttribute('data-theme', currentTheme.value)
  setInterval(() => {
    activeStep.value = (activeStep.value + 1) % steps.length
  }, 4000)
})

// Mobile menu state
const showMobileMenu = ref(false)

// XP animation state for mobile menu
const displayedXp = ref(0)

const xp = computed(() => Number(currentUser.value?.xp ?? 750))
const xpMax = computed(() => Number(currentUser.value?.xpMax ?? 1000))
const xpPercent = computed(() => xpMax.value ? Math.round((xp.value / xpMax.value) * 100) : 0)

function animateXp() {
  const duration = 700
  const start = performance.now()
  const from = displayedXp.value
  const to = xp.value
  function step(now) {
    const t = Math.min(1, (now - start) / duration)
    // easeOutCubic
    const eased = 1 - Math.pow(1 - t, 3)
    displayedXp.value = from + (to - from) * eased
    if (t < 1) requestAnimationFrame(step)
  }
  requestAnimationFrame(step)
}

const isHomeRoute = computed(() => route.name === 'home')
const isDashboardRoute = computed(() => ['dashboard', 'test', 'results'].includes(route.name))
const isAdminRoute = computed(() => route.name === 'admin')

const dashboardTabs = [
  { label: 'Каталог', tab: 'tests' },
  { label: 'История', tab: 'history' },
  { label: 'Профиль', tab: 'settings' }
]
const adminTabs = [
  { label: 'Контент', tab: 'content' },
  { label: 'Статистика', tab: 'stats' }
]

const openDashboardTab = (tab) => {
  router.push({ name: 'dashboard', query: { tab } })
  showMobileMenu.value = false
}

const openAdminTab = (tab) => {
  router.push({ name: 'admin', query: { tab } })
  showMobileMenu.value = false
}

watch(() => route.path, () => { showMobileMenu.value = false })

// animate XP counter when mobile menu opens for logged-in users
watch(showMobileMenu, (open) => {
  if (open && currentUser.value) {
    displayedXp.value = 0
    animateXp()
  }
})

// --- АВТОРИЗАЦИЯ ---
const currentUser = ref(JSON.parse(localStorage.getItem('user-session') || 'null'))
const isLoggedIn = computed(() => !!currentUser.value)

const loginField = ref('')
const passwordField = ref('')
const regLogin = ref('')
const regPassword = ref('')
const showLogin = ref(false)
const showRegister = ref(false)

async function handleLogin() {
  try {
    const res = await fetch(`${API_URL}/login.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ username: loginField.value, password: passwordField.value })
    })
    const data = await res.json()
    if (data.status === 'success') {
      currentUser.value = data.user
      localStorage.setItem('user-session', JSON.stringify(data.user))
      showLogin.value = false
      data.user.role === 'admin' ? router.push('/admin') : router.push('/dashboard')
    } else { alert(data.message) }
  } catch (e) { alert("Ошибка соединения") }
}

async function handleRegister() {
  try {
    const res = await fetch(`${API_URL}/register.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ username: regLogin.value, password: regPassword.value })
    })
    const data = await res.json()
    if (data.status === 'success') {
      alert("Успех!"); showRegister.value = false; showLogin.value = true
    } else { alert(data.message) }
  } catch (e) { alert("Ошибка регистрации") }
}

function logout() {
  localStorage.removeItem('user-session')
  currentUser.value = null
  router.push('/')
}

function onStartTest(topicId) {
  router.push({ name: 'test', params: { id: topicId } })
}

function resetToHome() {
  if (!isLoggedIn.value) router.push('/')
  else currentUser.value.role === 'admin' ? router.push('/admin') : router.push('/dashboard')
}
</script>