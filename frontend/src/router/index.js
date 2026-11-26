import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import AppLayout from '../components/AppLayout.vue'
import LoginView from '../views/LoginView.vue'
import RegisterView from '../views/RegisterView.vue'
import DashboardView from '../views/DashboardView.vue'
import SubjectsView from '../views/SubjectsView.vue'
import SubjectDetailView from '../views/SubjectDetailView.vue'
import SubjectSectionFormView from '../views/SubjectSectionFormView.vue'
import CareersView from '../views/CareersView.vue'
import CareerDetailView from '../views/CareerDetailView.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: LoginView,
      meta: { public: true },
    },
    {
      path: '/register',
      name: 'register',
      component: RegisterView,
      meta: { public: true },
    },
    {
      path: '/',
      component: AppLayout,
      redirect: '/subjects',
      children: [
        { path: 'dashboard', name: 'dashboard', component: DashboardView },
        { path: 'subjects', name: 'subjects', component: SubjectsView },
        { path: 'subjects/:id', name: 'subject-detail', component: SubjectDetailView, props: true },
        {
          path: 'subjects/:subjectId/sections/new',
          name: 'section-new',
          component: SubjectSectionFormView,
          props: true,
        },
        {
          path: 'subjects/:subjectId/sections/:sectionId',
          name: 'section-detail',
          component: SubjectSectionFormView,
          props: true,
        },
        {
          path: 'subjects/:subjectId/sections/:sectionId/edit',
          redirect: (to) => ({
            name: 'section-detail',
            params: to.params,
            query: { ...to.query, edit: '1' },
          }),
        },
        { path: 'careers', name: 'careers', component: CareersView },
        { path: 'careers/:id', name: 'career-detail', component: CareerDetailView, props: true },
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/subjects' },
  ],
})

router.beforeEach((to) => {
  const auth = useAuthStore()

  if (to.meta.public) {
    if (auth.isAuthenticated && (to.name === 'login' || to.name === 'register')) {
      return { path: '/subjects' }
    }
    return true
  }

  if (!auth.isAuthenticated) {
    return { path: '/login', query: { redirect: to.fullPath } }
  }

  return true
})

export default router
