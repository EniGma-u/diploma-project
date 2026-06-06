import { h } from 'vue'
import { createRouter, createWebHistory } from 'vue-router'
import Dashboard from './components/Dashboard.vue'
import QuestionsComponent from './components/QuestionsComponent.vue'
import AdminPanel from './components/AdminPanel.vue'
import CourseDetail from './components/CourseDetail.vue'
import ResultsComponent from './components/ResultsComponent.vue'
const HomePlaceholder = { 
  render() { 
    return h('div', { class: 'home-empty-slot' }) 
  } 
}
const routes = [
  { 
    path: '/', 
    component: HomePlaceholder, 
    name: 'home' 
  },
  {
    path: '/dashboard', 
    name: 'dashboard',
    component: Dashboard
  },
  {
    path: '/course/:id',
    name: 'CourseDetail',
    component: CourseDetail
  },
  { 
    path: '/test/:id', 
    component: QuestionsComponent, 
    name: 'test', 
    props: true 
  },
  { 
    path: '/admin', 
    component: AdminPanel, 
    name: 'admin' 
  },
  { 
    path: '/results',
    component: ResultsComponent,
    name: 'results'
  }
]
const router = createRouter({
  history: createWebHistory(),
  routes
})
router.beforeEach((to, from, next) => {
  const user = JSON.parse(localStorage.getItem('user-session') || 'null')

  if (to.name === 'admin' && user?.role !== 'admin') {
    return next({ name: 'home' })
  }
  const privateRoutes = ['dashboard', 'history', 'test', 'results'];
  if (privateRoutes.includes(to.name) && !user) {
    return next({ name: 'home' })
  }

  if (to.name === 'home' && user) {
    return next(user.role === 'admin' ? { name: 'admin' } : { name: 'dashboard' })
  }
  next()
})
export default router