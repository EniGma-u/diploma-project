<template>
  <div class="course-page fade-in" v-if="course">
    <div class="course-hero" :style="{ backgroundImage: `linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.8)), url(${course.image_url})` }">
      <div class="hero-content">
        <button class="ap-back-btn" @click="$router.push('/dashboard')">
          <span class="arrow">←</span> Назад в каталог
        </button>
        
        <span class="course-badge">{{ course.category }}</span>
        <h1>{{ course.title }}</h1>
        <p class="course-desc">{{ course.description }}</p>
        
        <div class="course-info-row">
          <span>👤 Автор: {{ course.author_name }}</span>
          <span>📚 Модулей: {{ course.topics.length }}</span>
        </div>
      </div>
    </div>

    <div class="course-container">
      <div class="content-layout">
        <div class="modules-section">
          <h2>Программа курса</h2>
          <div class="topic-list">
            <div v-for="(topic, index) in course.topics" :key="topic.id" class="topic-item shadow-sm">
              <div class="topic-number">{{ index + 1 }}</div>
              <div class="topic-info">
                <h3>{{ topic.title }}</h3>
                <p>{{ topic.description || 'Тестовое задание для проверки знаний по теме.' }}</p>
                <div class="topic-meta">
                  <span v-if="topic.time_limit">⏱ {{ topic.time_limit }} мин</span>
                </div>
              </div>
              <button class="ui-btn-primary" @click="startTest(topic.id)">Пройти тест</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div v-else class="loading-full">
    <div class="spinner"></div>
    <p>Загрузка материалов курса...</p>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { API_URL } from '../config.js'

const route = useRoute()
const router = useRouter()
const course = ref(null)

// Твоя оригинальная логика без изменений
const fetchCourseDetails = async () => {
  const id = route.params.id
  try {
    const res = await fetch(`${API_URL}/get_course_details.php?id=${id}`)
    course.value = await res.json()
  } catch (e) {
    console.error("Ошибка при загрузке курса")
  }
}

const startTest = (id) => {
  router.push(`/test/${id}`)
}

onMounted(fetchCourseDetails)
</script>

