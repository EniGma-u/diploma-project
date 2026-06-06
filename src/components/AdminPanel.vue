<template>
  <div class="ap-container fade-in">
    <header class="ap-nav">
      <div class="ap-tabs">
        <button 
          :class="['ap-tab-btn', { active: currentTab === 'content' }]" 
          @click="currentTab = 'content'; viewMode = 'courses'"
        >
          📚 Контент
        </button>
        <button 
          :class="['ap-tab-btn', { active: currentTab === 'stats' }]" 
          @click="currentTab = 'stats'; fetchAdminStats()"
        >
          📈 Статистика
        </button>
      </div>
    </header>

    <div class="ap-body">
      <div class="ap-content" v-if="currentTab === 'stats'">
        <div v-if="loadingStats" class="ap-loading">Анализируем данные...</div>
        <div v-else class="fade-in">
          <div class="ap-stats-grid">
            <div class="ap-stat-card">
              <span class="ap-stat-label">Студентов</span>
              <div class="ap-stat-value">{{ adminStats.total_users }}</div>
            </div>
            <div class="ap-stat-card">
              <span class="ap-stat-label">Курсов</span>
              <div class="ap-stat-value">{{ adminStats.total_courses }}</div>
            </div>
            <div class="ap-stat-card">
              <span class="ap-stat-label">Пройдено тестов</span>
              <div class="ap-stat-value">{{ adminStats.total_results }}</div>
            </div>
          </div>

          <div class="ap-activity-section">
            <h3 class="ap-section-title">Последняя активность</h3>
            <div class="ap-table-wrapper">
              <table class="ap-table">
                <thead>
                  <tr>
                    <th>Ученик</th>
                    <th>Тест</th>
                    <th>Результат</th>
                    <th>Дата</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="res in latestActivity" :key="res.id">                
                    <td><strong>{{ res.username }}</strong></td>
                    <td>{{ res.topic_name || 'ID: ' + res.raw_topic_id }}</td> 
                    <td class="ap-td-score">{{ res.score }} / {{ res.total_questions }}</td>
                    <td class="ap-td-date">{{ new Date(res.completed_at).toLocaleDateString('ru-RU') }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <div class="ap-content" v-if="currentTab === 'content'">
        
        <div v-if="viewMode === 'courses'" class="fade-in">
          <div class="ap-section-header">
            <h2>Учебные программы</h2>
            <button @click="showCourseModal = true" class="ui-btn-primary">+ Создать курс</button>
          </div>
          <div class="ap-courses-grid">
            <div v-for="c in adminCourses" :key="c.id" class="ap-course-card">
              <div class="ap-card-info">
                <h3>{{ c.title }}</h3>
                <p class="ap-card-meta">{{ c.category }} • {{ c.tests_count || 0 }} тестов</p>
              </div>
              <div class="ap-card-actions">
                <button @click="openCourseEditor(c)" class="ui-btn-secondary small">Управлять →</button>
                <button @click="deleteCourse(c.id)" class="ap-btn-icon-danger">🗑</button>
              </div>
            </div>
          </div>
        </div>

        <div v-if="viewMode === 'course-details'" class="ap-editor-layout fade-in">
          <div class="ap-breadcrumb">
            <button @click="viewMode = 'courses'" class="ap-back-btn">
              <span class="arrow">←</span>
              <span class="text">Вернуться к программам</span>
            </button>
            <span class="ap-sep">/</span>
            <span class="ap-current-path">{{ activeCourse?.title }}</span>
          </div>
          
          <div class="ap-workspace">
            <aside class="ap-sidebar">
              <h4 class="ap-sidebar-title">Состав курса</h4>
              <div class="ap-topic-list">
                <div v-for="t in activeCourseTopics" :key="t.id" 
                     :class="['ap-topic-item', { active: activeTopicId === t.id }]"
                     @click="selectTopicForEdit(t)">
                  <span class="ap-topic-icon">📄</span>
                  <span class="ap-topic-name">{{ t.title }}</span>
                </div>
              </div>
              <div class="ap-add-topic-box">
                <input v-model="newTopicTitle" placeholder="Название теста..." class="ui-input small">
                <button @click="createNewTopicInCourse" class="ui-btn-primary full-width mt-2">Добавить</button>
              </div>
            </aside>

            <main class="ap-main-editor">
              <div v-if="activeTopicId" class="ap-scroll-area">
                
                <div class="ap-ai-card">
                  <div class="ap-ai-header">
                    <span class="ap-ai-spark">✨ Gemini AI Engine</span>
                    <p>Введите тему, и нейросеть создаст структуру вопросов</p>
                  </div>
                  <div class="ap-ai-form">
                    <textarea v-model="aiPrompt" placeholder="Например: 10 вопросов по синтаксису Python для новичков..." class="ui-input ap-ai-input"></textarea>
                    <button @click="generateWithAI" :disabled="isGenerating" class="ui-btn-ai">
                      <span class="icon">{{ isGenerating ? '🤖' : '🪄' }}</span>
                      <span class="btn-text">{{ isGenerating ? 'Думает...' : 'Сгенерировать' }}</span>
                    </button>
                  </div>
                </div>

                <div class="ap-editor-top">
                  <div class="ap-title-zone">
                    <input v-model="activeTopicTitle" class="ap-title-input" placeholder="Название теста">
                    <span class="ap-status-tag">ID Темы: {{ activeTopicId }}</span>
                  </div>
                  <div class="ap-actions-group">
                    <button @click="deleteTopic" class="ui-btn-danger-outline">
                      <span class="icon">🗑</span> Удалить тест
                    </button>
                    <button @click="saveAllChanges" class="ui-btn-primary">
                      💾 Сохранить всё
                    </button>
                  </div>
                </div>

                <div class="ap-questions-list">
                  <div v-for="(q, idx) in questions" :key="idx" class="ap-q-card">
                    <div class="ap-q-card-header">
                      <span class="ap-q-number">Вопрос №{{ idx + 1 }}</span>
                      <button @click="removeQuestion(idx)" class="ap-btn-delete-q">Удалить</button>
                    </div>
                    
                    <div class="ap-form-row">
                      <label>Текст вопроса</label>
                      <textarea v-model="q.question" class="ui-input"></textarea>
                    </div>

                    <div class="ap-form-row mini">
                      <label>Тип ответа</label>
                      <select v-model="q.question_type" class="ui-input" @change="syncCorrectAnswer(q)">
                        <option value="single_choice">Один вариант</option>
                        <option value="multiple_choice">Множество вариантов</option>
                        <option value="text">Текстовое поле</option>
                      </select>
                    </div>

                    <div v-if="q.question_type !== 'text'" class="ap-answers-grid">
                      <div v-for="n in 4" :key="n" class="ap-ans-item">
                        <input type="checkbox" :checked="isAnswerCorrect(q, n)" @change="toggleCorrectAnswer(q, n)" class="ap-checkbox">
                        <input v-model="q['answer_' + n]" :placeholder="'Вариант ' + n" class="ui-input small">
                      </div>
                    </div>

                    <div class="ap-q-footer">
                      <div class="ap-correct-box">
                        <label>Правильное значение:</label>
                        <input v-model="q.correct_answer" class="ui-input small" 
                               :placeholder="q.question_type === 'text' ? 'Слово' : 'Напр: 1,3'">
                      </div>
                    </div>
                  </div>
                  <button @click="addNewQuestionLocal" class="ap-btn-add-manual">+ Добавить вопрос вручную</button>
                </div>
              </div>
              
              <div v-else class="ap-empty-editor">
                <div class="ap-empty-icon">📂</div>
                <p>Выберите тест слева, чтобы начать редактирование</p>
              </div>
            </main>
          </div>
        </div>
      </div>
    </div>

    <div v-if="showCourseModal" class="ui-modal-overlay">
      <div class="ui-modal-content">
        <h3>Новая учебная программа</h3>
        <div class="ap-form">
          <input v-model="courseForm.title" placeholder="Название курса" class="ui-input mt-4">
          <select v-model="courseForm.category" class="ui-input mt-2">
            <option>Программирование</option>
            <option>Алгоритмы</option>
            <option>Дизайн</option>
          </select>
          <textarea v-model="courseForm.description" placeholder="Краткое описание" class="ui-input mt-2"></textarea>
          <div class="ui-modal-actions mt-4">
            <button @click="saveCourse" class="ui-btn-primary">Создать</button>
            <button @click="showCourseModal = false" class="ui-btn-secondary">Отмена</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import { API_URL } from '../config.js'

const API_BASE = API_URL

// Состояние
const route = useRoute()
const currentTab = ref(['content', 'stats'].includes(route.query.tab) ? route.query.tab : 'content')
const viewMode = ref('courses')
const adminCourses = ref([])
const activeCourse = ref(null)
const activeCourseTopics = ref([])
const questions = ref([])
const activeTopicId = ref(null)
const activeTopicTitle = ref('')
const newTopicTitle = ref('')
const showCourseModal = ref(false)
const courseForm = ref({ title: '', category: 'Программирование', description: '' })
const aiPrompt = ref('')
const isGenerating = ref(false)
const loadingStats = ref(false)
const adminStats = ref({ total_users: 0, total_courses: 0, total_results: 0 })
const latestActivity = ref([])

watch(() => route.query.tab, (tab) => {
  if (['content', 'stats'].includes(tab)) {
    currentTab.value = tab
  }
})

// Логика ответов
const isAnswerCorrect = (q, n) => {
  if (!q.correct_answer || q.question_type === 'text') return false
  const corrects = String(q.correct_answer).split(',').map(s => s.trim())
  return corrects.includes(String(n))
}

const toggleCorrectAnswer = (q, n) => {
  let corrects = q.correct_answer ? String(q.correct_answer).split(',').map(s => s.trim()).filter(Boolean) : []
  if (q.question_type === 'single_choice') {
    q.correct_answer = String(n)
  } else if (q.question_type === 'multiple_choice') {
    if (corrects.includes(String(n))) {
      corrects = corrects.filter(c => c !== String(n))
    } else {
      corrects.push(String(n))
    }
    q.correct_answer = corrects.sort().join(',')
  }
}

const syncCorrectAnswer = (q) => {
  if (q.question_type === 'text') q.correct_answer = ''
  else if (q.question_type === 'single_choice' && String(q.correct_answer).includes(',')) {
    q.correct_answer = String(q.correct_answer).split(',')[0]
  }
}

// Запросы к API
const fetchAdminStats = async () => {
  loadingStats.value = true;
  try {
    const res = await fetch(`${API_BASE}/get_admin_stats.php`);
    const data = await res.json();
    if (data.status === 'success') {
      adminStats.value = data.summary;
      latestActivity.value = data.recent;
    }
  } catch (e) { console.error(e); } 
  finally { loadingStats.value = false; }
};

const loadAdminCourses = async () => {
  const res = await fetch(`${API_BASE}/get_courses.php?_t=${Date.now()}`)
  adminCourses.value = await res.json()
}

const openCourseEditor = async (course) => {
  activeCourse.value = course; 
  viewMode.value = 'course-details'; 
  activeTopicId.value = null 
  const res = await fetch(`${API_BASE}/get_course_details.php?id=${course.id}`)
  activeCourseTopics.value = (await res.json()).topics || []
}

const createNewTopicInCourse = async () => {
  if (!newTopicTitle.value.trim() || !activeCourse.value?.id) return
  await fetch(`${API_BASE}/add_topic.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ title: newTopicTitle.value, course_id: activeCourse.value.id, time_limit: 10 })
  })
  newTopicTitle.value = ''; 
  openCourseEditor(activeCourse.value)
}

const selectTopicForEdit = async (topic) => {
  activeTopicId.value = topic.id; 
  activeTopicTitle.value = topic.title
  const res = await fetch(`${API_BASE}/get_questions.php?topic_id=${topic.id}`)
  const data = await res.json()
  questions.value = data.questions || []
}

const deleteTopic = async () => {
  if (!activeTopicId.value) return
  if (!confirm(`Вы уверены, что хотите удалить тест "${activeTopicTitle.value}"?`)) return
  
  try {
    const res = await fetch(`${API_BASE}/delete_topic.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: activeTopicId.value })
    })
    const data = await res.json()
    if (data.status === 'success') {
      activeTopicId.value = null
      openCourseEditor(activeCourse.value)
    }
  } catch (e) { alert("Ошибка при удалении") }
}

const generateWithAI = async () => {
  if (!aiPrompt.value) return alert("Напишите тему")
  isGenerating.value = true
  try {
    const res = await fetch(`${API_BASE}/ai_generate.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ prompt: aiPrompt.value })
    })
    let rawText = await res.text()
    rawText = rawText.replace(/```json/g, '').replace(/```/g, '').trim()
    const data = JSON.parse(rawText)
    if (data.questions) {
      questions.value = [...questions.value, ...data.questions]
      aiPrompt.value = ''
    }
  } catch (e) { alert("Ошибка ИИ"); } 
  finally { isGenerating.value = false; }
}

const saveAllChanges = async () => {
  if (!activeTopicId.value) return
  const payload = {
    topic_id: activeTopicId.value,
    topic_title: activeTopicTitle.value,
    course_id: activeCourse.value?.id || 0,
    time_limit: 10,
    questions: questions.value
  }
  const res = await fetch(`${API_BASE}/save_all_questions.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  })
  if ((await res.json()).status === 'success') {
    alert("Все изменения сохранены!")
    openCourseEditor(activeCourse.value)
  }
}

const addNewQuestionLocal = () => {
  questions.value.push({
    question: 'Новый вопрос',
    answer_1: '', answer_2: '', answer_3: '', answer_4: '',
    correct_answer: '1',
    question_type: 'single_choice'
  })
}

const removeQuestion = (index) => questions.value.splice(index, 1)

const saveCourse = async () => {
  const userStr = localStorage.getItem('user-session')
  const userData = JSON.parse(userStr)
  await fetch(`${API_BASE}/add_course.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ ...courseForm.value, author_id: userData.id })
  })
  showCourseModal.value = false; 
  loadAdminCourses()
}

const deleteCourse = async (id) => {
  if (!confirm("Удалить курс навсегда?")) return
  await fetch(`${API_BASE}/delete_course.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id })
  })
  loadAdminCourses()
}

onMounted(loadAdminCourses)
</script>

