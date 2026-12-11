import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import AppLayout from '../components/AppLayout.vue'
import LoginView from '../views/LoginView.vue'
import RegisterView from '../views/RegisterView.vue'

// The login gate stays in the initial bundle; the workspace views load on demand.
const DashboardView = () => import('../views/DashboardView.vue')
const SubjectsView = () => import('../views/SubjectsView.vue')
const SubjectDetailView = () => import('../views/SubjectDetailView.vue')
const SubjectSectionFormView = () => import('../views/SubjectSectionFormView.vue')
const CareersView = () => import('../views/CareersView.vue')
const CareerDetailView = () => import('../views/CareerDetailView.vue')
const ProfileView = () => import('../views/ProfileView.vue')
const ConfigView = () => import('../views/ConfigView.vue')
const ConfigYearsView = () => import('../views/ConfigYearsView.vue')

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
      redirect: '/dashboard',
      children: [
        { path: 'dashboard', name: 'dashboard', component: DashboardView },
        { path: 'subjects', name: 'subjects', component: SubjectsView },
        {
          path: 'subjects/:subjectSlug',
          name: 'subject-detail',
          component: SubjectDetailView,
          props: true,
        },
        {
          path: 'subjects/:subjectSlug/sections/new',
          name: 'section-new',
          component: SubjectSectionFormView,
          props: true,
        },
        {
          path: 'subjects/:subjectSlug/sections/:sectionSlug',
          name: 'section-detail',
          component: SubjectSectionFormView,
          props: true,
        },
        {
          path: 'subjects/:subjectSlug/sections/:sectionSlug/edit',
          redirect: (to) => ({
            name: 'section-detail',
            params: to.params,
            query: { ...to.query, edit: '1' },
          }),
        },
        { path: 'careers', name: 'careers', component: CareersView },
        {
          path: 'careers/:careerSlug',
          name: 'career-detail',
          component: CareerDetailView,
          props: true,
        },
        { path: 'config', name: 'config', component: ConfigView },
        { path: 'config/years', name: 'config-years', component: ConfigYearsView },
        { path: 'profile', name: 'profile', component: ProfileView },
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/dashboard' },
  ],
})

router.beforeEach((to) => {
  const auth = useAuthStore()

  if (to.meta.public) {
    if (auth.isAuthenticated && (to.name === 'login' || to.name === 'register')) {
      return { path: '/dashboard' }
    }
    return true
  }

  if (!auth.isAuthenticated) {
    return { path: '/login', query: { redirect: to.fullPath } }
  }

  return true
})

export default router
