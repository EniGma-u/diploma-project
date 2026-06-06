<template>
  <div class="results-wrapper fade-in">
    <div class="results-card shadow-lg">
      <header class="results-header text-center">
        <div class="icon-badge">📊</div>
        <h2 class="results-title">Результаты теста</h2>
      </header>
      
      <div v-if="questions.length > 0" class="results-body">
        <div class="summary-box text-center">
          <div class="score-display">
            <span class="score-current">{{ totalCorrect }}</span>
            <span class="score-divider">/</span>
            <span class="score-total">{{ questions.length }}</span>
          </div>
          <div class="percentage-bar">
            <div class="progress" :style="{ width: percentage + '%', backgroundColor: statusColor }"></div>
          </div>
          <p class="percentage-text">Успешность: <strong>{{ percentage }}%</strong></p>
          <p class="result-message" :style="{ color: statusColor }">{{ resultMessage }}</p>

          <button 
            v-if="totalCorrect < questions.length && !aiExplanation" 
            @click="triggerAIAnalysis" 
            class="ui-btn-ai mt-4 mx-auto"
            :disabled="isLoadingExplanation"
          >
            <span v-if="isLoadingExplanation">✨ Анализирую...</span>
            <span v-else>🧠 Разобрать ошибки с Gemini</span>
          </button>
        </div>

        <div v-if="aiExplanation || isLoadingExplanation" class="ai-neon-container mt-5 fade-in">
          <div class="ai-neon-inner">
            <h3 class="ai-title">
              <span class="pulse-dot"></span>
              ✨ Разбор от ИИ
            </h3>
            
            <div v-if="isLoadingExplanation" class="ai-loader-box">
              <div class="ai-spinner"></div>
              <p>Нейросеть изучает ваши ответы...</p>
            </div>
            
            <div v-else class="ai-content">
              {{ aiExplanation }}
            </div>
          </div>
        </div>

        <div class="review-section">
          <h3 class="review-title">🔍 Детальный список</h3>
          <div
            v-for="(question, index) in questions"
            :key="index"
            class="review-item"
            :class="isCorrect(question, index) ? 'border-success' : 'border-danger'"
          >
            <div class="review-q-head">
              <strong>Вопрос {{ index + 1 }}</strong>
              <span class="status-icon">{{ isCorrect(question, index) ? '✅' : '❌' }}</span>
            </div>
            
            <p class="q-text">{{ question.question }}</p>
            
            <div class="ans-comparison">
              <div class="ans-line">
                <span class="label">Ваш ответ:</span>
                <span :class="isCorrect(question, index) ? 'text-success' : 'text-danger'">
                  {{ formatDisplayAnswer(question, answers[index]) }}
                </span>
              </div>
              
              <div v-if="!isCorrect(question, index)" class="ans-line mt-1">
                <span class="label">Правильный:</span>
                <span class="text-success fw-bold">
                  {{ formatDisplayAnswer(question, question.correct_answer) }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <footer class="results-footer text-center mt-5">
        <button class="ui-btn-primary" @click="handleRetry">
          🔁 Вернуться к списку
        </button>
      </footer>
    </div>
  </div>
</template>
<script setup>
import { computed, ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { API_URL } from '../config.js';

const router = useRouter();
const API_BASE = API_URL; 

const rawData = window.history.state?.questions ? window.history.state : JSON.parse(sessionStorage.getItem('last_results') || '{}');
const questions = ref(rawData.questions || []);
const answers = ref(rawData.userAnswers || {});

const aiExplanation = ref('');
const isLoadingExplanation = ref(false);
const isSaving = ref(false);

const isCorrect = (q, index) => {
  const userAns = String(answers.value[index] || "").trim().toLowerCase();
  const correctAns = String(q.correct_answer || "").trim().toLowerCase();
  return userAns === correctAns;
};

const saveResultToDB = async () => {
  if (isSaving.value) return;
  const payload = {
    user_id: rawData.userId || 1,
    topic_id: rawData.topicId || 1, 
    score: totalCorrect.value,
    total: questions.length
  };

  try {
    isSaving.value = true;
    await fetch(`${API_BASE}/save_result.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
  } catch (e) {
    console.error("Ошибка сохранения:", e);
  } finally {
    isSaving.value = false;
  }
};

onMounted(() => {
  if (questions.value.length > 0) saveResultToDB();
});

const triggerAIAnalysis = async () => {
  const errorList = [];
  questions.value.forEach((q, index) => {
    if (!isCorrect(q, index)) {
      errorList.push({
        question: q.question,
        userAnswer: formatDisplayAnswer(q, answers.value[index]),
        correctAnswer: formatDisplayAnswer(q, q.correct_answer)
      });
    }
  });

  if (errorList.length === 0) return;
  isLoadingExplanation.value = true;
  try {
    const res = await fetch(`${API_BASE}/ai_explain.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ errors: errorList })
    });
    const data = await res.json();
    aiExplanation.value = data.explanation;
  } catch (e) {
    console.error("Ошибка ИИ:", e);
  } finally {
    isLoadingExplanation.value = false;
  }
};

const totalCorrect = computed(() => questions.value.filter((q, idx) => isCorrect(q, idx)).length);
const percentage = computed(() => questions.value.length ? Math.round((totalCorrect.value / questions.value.length) * 100) : 0);
const statusColor = computed(() => percentage.value >= 80 ? '#10b981' : percentage.value >= 50 ? '#f59e0b' : '#ef4444');
const resultMessage = computed(() => {
  if (percentage.value >= 90) return 'Превосходно! Вы настоящий эксперт.';
  if (percentage.value >= 70) return 'Хороший результат, закрепите знания.';
  if (percentage.value >= 50) return 'Удовлетворительно. Стоит повторить тему.';
  return 'Нужно ещё поработать над материалом.';
});

const formatDisplayAnswer = (q, val) => {
  if (!val) return 'Нет ответа';
  if (q.question_type === 'text') return val;
  return q[`answer_${val}`] || val;
};

const handleRetry = () => router.push('/');
</script>

<style scoped>
/* Основной контейнер - берем фон базы */
.results-wrapper { 
  padding: 2rem 1rem; 
  display: flex; 
  justify-content: center; 
  background: var(--bg-base); 
  min-height: 100vh; 
}

/* Карточка - берем фон поверхности и цвет текста темы */
.results-card { 
  background: var(--bg-surface); 
  color: var(--text-main);
  border-radius: 24px; 
  max-width: 750px; 
  width: 100%; 
  padding: 2.5rem; 
  border: 1px solid var(--border); 
  transition: background 0.3s, color 0.3s;
}

.results-title { color: var(--text-main); }
.score-display { font-size: 3rem; font-weight: 800; color: var(--text-main); }
.score-divider { color: var(--border); }
.score-total { color: var(--text-muted); }

/* УВЕЛИЧЕННАЯ КНОПКА ИИ */
.ai-btn-large {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 18px 32px; /* Увеличенные отступы */
  font-size: 18px;     /* Увеличенный шрифт */
  font-weight: 800;
  letter-spacing: 0.5px;
  border-radius: 16px;
  width: 100%;         /* Кнопка на всю ширину блока для акцента */
  max-width: 450px;    /* Но не слишком огромная на десктопе */
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  border: none;
  /* Градиент уже есть в твоем .ui-btn-ai, тут мы только масштабируем */
}

.ai-btn-large:hover:not(:disabled) {
  transform: translateY(-3px) scale(1.02);
  box-shadow: 0 10px 25px rgba(99, 102, 241, 0.4);
}

/* ОКНО РАЗБОРА С НЕОНОВОЙ РАМКОЙ */
.ai-neon-container {
  background: linear-gradient(135deg, #6366f1, #a855f7); /* Фиолетово-синий градиент ИИ */
  padding: 2px; 
  border-radius: 20px;
}
.ai-neon-inner {
  background: var(--bg-surface); /* Внутри карточка принимает цвет темы */
  border-radius: 18px;
  padding: 24px;
}
.ai-title {
  color: #6366f1; /* Цвет ИИ акцента */
  font-size: 1.2rem;
  font-weight: 800;
  margin-bottom: 1rem;
  display: flex;
  align-items: center;
  gap: 10px;
}

.ai-content {
  line-height: 1.7;
  color: var(--text-main);
  white-space: pre-line;
  background: var(--bg-base); /* Чуть темнее или светлее основного фона карточки */
  padding: 15px;
  border-radius: 12px;
}

/* СПИСОК ВОПРОСОВ */
.review-item {
  background: var(--bg-surface);
  border: 1px solid var(--border);
  border-left: 6px solid var(--border);
  padding: 1.5rem;
  border-radius: 15px;
  margin-bottom: 1.25rem;
  text-align: left;
}
/* Используем твои цвета из таблицы истории для рамок */
.border-success { border-left-color: #10b981 !important; }
.border-danger { border-left-color: #ef4444 !important; }

.ans-comparison { 
  background: var(--bg-base); 
  padding: 15px; 
  border-radius: 12px; 
  margin-top: 10px; 
}

.q-text { color: var(--text-main); font-weight: 600; margin-bottom: 10px; }
.label { color: var(--text-muted); min-width: 110px; display: inline-block; }
.text-success { color: #10b981; }
.text-danger { color: #ef4444; }

/* АНИМАЦИИ */
.ai-spinner {
  width: 30px; height: 30px;
  border: 3px solid var(--border);
  border-top-color: #6366f1;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 10px;
}
@keyframes spin { to { transform: rotate(360deg); } }
.pulse-dot {
  width: 8px; height: 8px;
  background: #10b981;
  border-radius: 50%;
  animation: pulse 1.5s infinite;
}
@keyframes pulse { 
  0% { transform: scale(1); opacity: 1; } 
  50% { transform: scale(1.5); opacity: 0.5; } 
  100% { transform: scale(1); opacity: 1; } 
}
</style>