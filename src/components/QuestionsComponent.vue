<script setup>
import { ref, onMounted, onUnmounted, watch, computed } from 'vue'
import { useRouter } from 'vue-router'
import { API_URL } from '../config.js'
const router = useRouter()
const props = defineProps({
  id: { type: [String, Number], required: true }
})

// --- ЛОГИКА ОСТАЕТСЯ ПОЛНОСТЬЮ ТВОЕЙ ---
const questions = ref([])
const currentStep = ref(0)
const userAnswers = ref({}) 
const loading = ref(true)
const timeLeft = ref(600)
let timerInterval = null

const stopTimer = () => {
  if (timerInterval) {
    clearInterval(timerInterval)
    timerInterval = null
  }
}
const startTimer = () => {
  stopTimer()
  timerInterval = setInterval(() => {
    if (timeLeft.value > 0) {
      timeLeft.value--
    } else {
      stopTimer()
      alert('Время вышло!')
      finishTest()
    }
  }, 1000)
}
const formattedTime = computed(() => {
  const mins = Math.floor(timeLeft.value / 60)
  const secs = timeLeft.value % 60
  return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`
})
const toggleCheckbox = (n) => {
  let current = String(userAnswers.value[currentStep.value] || "")
  let arr = current ? current.split(',') : []
  if (arr.includes(String(n))) {
    arr = arr.filter(item => item !== String(n))
  } else {
    arr.push(String(n))
  }
  userAnswers.value[currentStep.value] = arr.sort().join(',')
}
const isChecked = (n) => {
  const current = String(userAnswers.value[currentStep.value] || "")
  return current.split(',').includes(String(n))
}
const fetchQuestions = async () => {
  loading.value = true
  try {
    const res = await fetch(`${API_URL}/get_questions.php?topic_id=${props.id}`)
    const data = await res.json()   
    if (data.topic_info) {
      questions.value = data.questions
      timeLeft.value = parseInt(data.topic_info.time_limit || 10) * 60
    } else {
      questions.value = Array.isArray(data) ? data : []
    }    
    currentStep.value = 0
    userAnswers.value = {}   
    if (questions.value.length > 0) {
      startTimer()
    }
  } catch (e) {
    console.error("Ошибка:", e)
  } finally {
    loading.value = false
  }
}
const finishTest = async () => {
  stopTimer(); 
  let score = 0;
  questions.value.forEach((q, index) => {
    const uAns = String(userAnswers.value[index] || "").trim().toLowerCase();
    const cAns = String(q.correct_answer || "").trim().toLowerCase();
    if (uAns === cAns && uAns !== "") score++;
  });
  const finalPayload = {
    score: score,
    questions: JSON.parse(JSON.stringify(questions.value)),
    userAnswers: JSON.parse(JSON.stringify(userAnswers.value)) 
  };
  sessionStorage.setItem('last_results', JSON.stringify(finalPayload));
  router.push({
    name: 'results',
    state: finalPayload
  });
};
const nextStep = () => { if (currentStep.value < questions.value.length - 1) currentStep.value++ }
const prevStep = () => { if (currentStep.value > 0) currentStep.value-- }
onMounted(fetchQuestions)
onUnmounted(stopTimer)
watch(() => props.id, fetchQuestions)
</script>

<template>
  <div class="test-container">
    <div v-if="loading" class="loading-status">...Загрузка...</div>

    <div v-else-if="questions.length > 0" class="test-content">
      <div class="test-header">
        <div class="header-top">
          <span class="step-info">Вопрос {{ currentStep + 1 }} / {{ questions.length }}</span>
          <div :class="['timer', { 'timer-low': timeLeft < 60 }]">⏱ {{ formattedTime }}</div>
        </div>
        <div class="progress-bar">
          <div class="progress-fill" :style="{ width: ((currentStep + 1) / questions.length) * 100 + '%' }"></div>
        </div>
      </div>

      <div class="question-card fade-in" :key="currentStep">
        <h2 class="question-text">{{ questions[currentStep].question }}</h2>
        
        <div v-if="questions[currentStep].question_type === 'single_choice' || !questions[currentStep].question_type" class="answers-list">
          <button v-for="n in 4" :key="n" @click="userAnswers[currentStep] = n"
            :class="['answer-item', { active: userAnswers[currentStep] == n }]">
            <span class="answer-num">{{ n }}</span>
            <span class="answer-val">{{ questions[currentStep]['answer_' + n] }}</span>
          </button>
        </div>

        <div v-else-if="questions[currentStep].question_type === 'multiple_choice'" class="answers-list">
          <button v-for="n in 4" :key="n" @click="toggleCheckbox(n)"
            :class="['answer-item', { active: isChecked(n) }]">
            <span class="answer-num">
              <input type="checkbox" :checked="isChecked(n)" style="pointer-events: none;">
            </span>
            <span class="answer-val">{{ questions[currentStep]['answer_' + n] }}</span>
          </button>
        </div>

        <div v-else-if="questions[currentStep].question_type === 'text'" class="text-answer">
          <input 
            v-model="userAnswers[currentStep]" 
            class="answer-input" 
            placeholder="Введите ваш ответ..."
            @keyup.enter="nextStep"
          >
        </div>
      </div>

      <div class="test-footer">
        <button class="nav-btn prev" @click="prevStep" :disabled="currentStep === 0">← Назад</button>
        <button v-if="currentStep < questions.length - 1" class="nav-btn next" @click="nextStep">Далее →</button>
        <button v-else class="nav-btn finish" @click="finishTest">Завершить тест</button>
      </div>
    </div>
  </div>
</template>

<style scoped>

/* ВОТ ТУТ МЫ ВОЗВРАЩАЕМ ОТСТУП */
.answer-num { font-weight: 800; margin-right: 15px; opacity: 0.5; }
.answer-val { font-size: 16px; font-weight: 500; }

/* Answer button baseline */
.answer-item {
  display: flex;
  align-items: center;
  width: 100%;
  padding: 14px 16px;
  border-radius: 12px;
  background: var(--bg-surface);
  border: 1px solid var(--border);
  cursor: pointer;
  text-align: left;
  gap: 12px;
  transition: transform 0.12s ease, box-shadow 0.12s ease, border-color 0.12s ease;
}
.answer-item:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(16,24,40,0.06); }
.answer-item.active { border-color: var(--accent); box-shadow: 0 8px 20px rgba(59,130,246,0.08); }

.nav-btn { padding: 12px 24px; border-radius: 10px; border: none; font-weight: 600; cursor: pointer; transition: 0.2s; }
.next { background: var(--accent); color: white; }
.finish { background: var(--color-success); color: rgb(255, 255, 255); }
.prev { background: var(--border); color: var(--text-muted); }

/* СТРУКТУРНЫЕ СТИЛИ */
.header-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.test-header { margin-bottom: 25px; }
.step-info { font-size: 14px; color: var(--text-muted); font-weight: 600; }
.question-text { font-size: 22px; margin-bottom: 25px; color: var(--text-main); line-height: 1.4; }
.answers-list { display: flex; flex-direction: column; gap: 12px; }
.test-footer { display: flex; justify-content: space-between; margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--border); }
.answer-input { width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-body); color: var(--text-main); }
.loading-status { text-align: center; padding: 50px 0; }

/* Responsive layout: on wider screens show answers in two columns */
@media (min-width: 700px) {
  .answers-list { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
  .answer-item { width: 100%; }
  .test-header .header-top { flex-direction: row; }
}

@media (max-width: 699px) {
  .header-top { flex-direction: column; align-items: stretch; gap: 10px; }
  .timer { justify-self: flex-end; }
}

@keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
.fade-in { animation: fadeIn 0.4s ease-in-out; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>