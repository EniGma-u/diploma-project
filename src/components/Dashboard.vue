<template>
  <div class="db-container fade-in">
    <header class="db-welcome-section">
      <div class="db-welcome-content">
        <div class="db-welcome-text">
          <h1 class="db-page-title">
            👋 Привет, <span class="app-text-gradient">{{ user.username }}</span>!
          </h1>
          <p class="db-subtitle">{{ getRandomGreeting() }}</p>
        </div>
        
        <div v-if="isAdmin" class="db-admin-quick-link">
           <button class="ui-btn-secondary" @click="goToAdmin">⚙️ Панель управления</button>
        </div>
      </div>

      <div class="db-tabs-clean">
        <button 
          v-for="tab in [
            {id:'tests', label:'📚 Каталог'}, 
            {id:'history', label:'🏆 Мои успехи'}, 
            {id:'settings', label:'⚙️ Профиль'}
          ]"
          :key="tab.id"
          :class="['db-tab-link', { active: currentView === tab.id }]" 
          @click="changeTab(tab.id)"
        >
          {{ tab.label }}
        </button>
      </div>
    </header>

    <main class="db-content">
      
      <div v-if="currentView === 'tests'" class="fade-in">
        <div v-if="isAdmin" class="db-admin-info-box">
          <div class="db-admin-icon">🛡️</div>
          <h3>Режим администратора</h3>
          <p>Для редактирования контента перейдите в панель управления.</p>
          <button class="ui-btn-primary" @click="goToAdmin">Открыть панель</button>
        </div>

        <div v-if="loadingCourses" class="db-loading">
          <div class="db-spinner"></div>
          <p>Загружаем курсы...</p>
        </div>
        
        <div class="db-courses-grid">
  <div v-for="course in courses" :key="course.id" class="course-card-modern" @click="openCourse(course.id)">
    <div class="course-image-box" :style="{ backgroundImage: `url(${course.image_url || 'https://via.placeholder.com/400x200'})` }">
      <div class="course-badge">{{ course.category || 'Общее' }}</div>
    </div>

    <div class="course-content">
      <h3 class="course-title">{{ course.title }}</h3>
      <div class="course-info-row">
        <span class="info-item">👤 {{ course.author_name }}</span>
        <span class="info-item">📝 {{ course.tests_count }} тестов</span>
      </div>
      
      <div class="course-action">
        <button class="ui-btn-start">
          Начать обучение
          <span class="arrow">→</span>
        </button>
      </div>
    </div>
  </div>
</div>
      </div>

      <div v-else-if="currentView === 'history'" class="db-history fade-in">
        <div v-if="loadingHistory" class="db-loading">Загрузка статистики...</div> 
        <div v-else-if="userHistory.length > 0" class="db-table-container">
          <table class="db-table">
            <thead>
              <tr>
                <th>Тест</th>
                <th>Баллы</th>
                <th>Прогресс</th>
                <th>Дата</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="res in userHistory" :key="res.id">
                <td class="db-td-topic"><strong>{{ res.topic_name || 'Без названия' }}</strong></td>
                <td><span class="db-score">{{ res.score }}</span><span class="db-total">/{{ res.total_questions }}</span></td>
                <td>
                  <span :class="['db-status-badge', (res.score/res.total_questions >= 0.7 ? 'good' : 'bad')]">
                    {{ Math.round((res.score / res.total_questions) * 100) }}%
                  </span>
                </td>
                <td class="db-td-date">{{ new Date(res.completed_at).toLocaleDateString('ru-RU') }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="db-empty">
          <p>🏜️ Пройдите свой первый тест!</p>
        </div>
      </div>

      <div v-else-if="currentView === 'settings'" class="db-settings fade-in">
        <div class="db-settings-card">
          <h3 class="db-section-title">Профиль</h3>
          <form @submit.prevent="updateProfile" class="db-form">
            <div class="db-form-group">
              <label>Имя в системе</label>
              <input v-model="editForm.username" type="text" class="ui-input" required />
            </div>
            <div class="db-form-group">
              <label>Email (логин)</label>
              <input :value="user.email" type="email" disabled class="ui-input disabled" />
            </div>
            <button type="submit" class="ui-btn-primary full-width" :disabled="isUpdating">
              {{ isUpdating ? 'Сохранение...' : 'Обновить данные' }}
            </button>
          </form>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref, onMounted, watch, reactive } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { API_URL } from '../config.js'

const router = useRouter()
const route = useRoute()
const props = defineProps({ isAdmin: Boolean })

const userSession = JSON.parse(localStorage.getItem('user-session') || '{}')
const user = reactive({ ...userSession })

const currentView = ref('tests')
const courses = ref([])
const userHistory = ref([])
const loadingCourses = ref(true)
const loadingHistory = ref(false)
const isUpdating = ref(false)
const editForm = ref({ username: user.username || '' })

// Список случайных пожеланий
const getRandomGreeting = () => {
  const greetings = [
    "Сегодня отличный день, чтобы узнать что-то новое!",
    "Готовы побить свой прошлый рекорд в тестах?",
    "Ваш прогресс впечатляет, продолжайте в том же духе!",
    "Какой курс выберем для изучения сегодня?",
    "Удачи в прохождении новых испытаний!"
  ];
  return greetings[Math.floor(Math.random() * greetings.length)];
}

// Логика переключения разделов
const syncTabWithQuery = () => {
  const tab = route.query.tab
  if (['tests', 'history', 'settings'].includes(tab)) currentView.value = tab
}

const changeTab = (tabName) => {
  router.push({ query: { tab: tabName } })
}

watch(() => route.query.tab, syncTabWithQuery)

// Загрузка данных
const fetchCourses = async () => {
  try {
    const res = await fetch(`${API_URL}/get_courses.php`)
    courses.value = await res.json()
  } catch (e) { console.error("Ошибка курсов") }
  finally { loadingCourses.value = false }
}

const fetchUserHistory = async () => {
  if (!user.id) return;
  loadingHistory.value = true;
  try {
    const res = await fetch(`${API_URL}/get_user_stats.php?user_id=${user.id}`);
    const data = await res.json();   
    userHistory.value = data;
  } catch (e) {
    console.error("Ошибка загрузки данных", e);
  } finally {
    loadingHistory.value = false;
  }
};

const updateProfile = async () => {
  isUpdating.value = true
  try {
    const res = await fetch(`${API_URL}/update_profile.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ user_id: user.id, username: editForm.value.username })
    })
    const data = await res.json()
    if (data.status === 'success') {
      user.username = editForm.value.username
      localStorage.setItem('user-session', JSON.stringify({ ...user }))
      alert("Данные обновлены!")
    }
  } finally { isUpdating.value = false }
}

watch(currentView, (v) => { if (v === 'history') fetchUserHistory() }, { immediate: true })

const openCourse = (id) => router.push(`/course/${id}`)
const goToAdmin = () => router.push('/admin')

onMounted(() => {
  syncTabWithQuery();
  fetchCourses();
});
</script>