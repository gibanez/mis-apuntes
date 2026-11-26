import { defineStore } from 'pinia'
import http from '../api/http'

export const useCareerStore = defineStore('careers', {
  state: () => ({
    careers: [],
    detail: null,
    subjects: [],
    files: [],
    sections: [],
    loading: false,
    error: '',
  }),

  getters: {
    subjectsCount: (state) => state.subjects.length,
  },

  actions: {
    clearError() {
      this.error = ''
    },

    fail(error) {
      this.error = error instanceof Error ? error.message : String(error)
      throw error instanceof Error ? error : new Error(this.error)
    },

    decorateSubjects(subjects, careerName) {
      return subjects.map((subject) => ({ ...subject, careerName }))
    },

    indexCareerSubjects(career) {
      const careerName =
        career.name || this.careers.find((item) => item.id === career.id)?.name || ''
      const decorated = this.decorateSubjects(career.subjects || [], careerName)

      this.subjects = [
        ...this.subjects.filter((subject) => subject.careerId !== career.id),
        ...decorated,
      ]
    },

    async fetchCareers() {
      this.loading = true
      this.clearError()
      try {
        const { data } = await http.get('/api/careers')
        this.careers = data.careers || []
        return this.careers
      } catch (error) {
        return this.fail(error)
      } finally {
        this.loading = false
      }
    },

    async fetchCareer(id) {
      this.loading = true
      this.clearError()
      try {
        const { data } = await http.get(`/api/careers/${encodeURIComponent(id)}`)
        this.detail = data
        this.indexCareerSubjects(data)
        return data
      } catch (error) {
        return this.fail(error)
      } finally {
        this.loading = false
      }
    },

    async loadOverview() {
      this.loading = true
      this.clearError()
      try {
        const { data } = await http.get('/api/careers')
        this.careers = data.careers || []
        const details = await Promise.all(
          this.careers.map((career) => http.get(`/api/careers/${encodeURIComponent(career.id)}`)),
        )
        this.subjects = details.flatMap((response, index) =>
          this.decorateSubjects(response.data.subjects || [], this.careers[index]?.name || ''),
        )
      } catch (error) {
        return this.fail(error)
      } finally {
        this.loading = false
      }
    },

    async createCareer(payload) {
      const { data } = await http.post('/api/careers', payload)
      this.careers.push(data)
      return data
    },

    async updateCareer(id, payload) {
      const { data } = await http.put(`/api/careers/${encodeURIComponent(id)}`, payload)
      const index = this.careers.findIndex((career) => career.id === id)
      if (index !== -1) this.careers[index] = data
      if (this.detail?.id === id) this.detail = { ...this.detail, ...data }
      this.subjects = this.subjects.map((subject) =>
        subject.careerId === id ? { ...subject, careerName: data.name } : subject,
      )
      return data
    },

    async deleteCareer(id) {
      await http.delete(`/api/careers/${encodeURIComponent(id)}`)
      this.careers = this.careers.filter((career) => career.id !== id)
      this.subjects = this.subjects.filter((subject) => subject.careerId !== id)
      if (this.detail?.id === id) this.detail = null
    },

    async createSubject(careerId, payload) {
      const { data } = await http.post(
        `/api/careers/${encodeURIComponent(careerId)}/subjects`,
        payload,
      )
      const careerName = this.careers.find((career) => career.id === careerId)?.name || ''
      this.subjects.push({ ...data, careerName })
      if (this.detail?.id === careerId) this.detail.subjects.push(data)
      return data
    },

    async updateSubject(careerId, subjectId, payload) {
      const { data } = await http.put(
        `/api/careers/${encodeURIComponent(careerId)}/subjects/${encodeURIComponent(subjectId)}`,
        payload,
      )
      const index = this.subjects.findIndex((subject) => subject.id === subjectId)
      if (index !== -1) this.subjects[index] = { ...this.subjects[index], ...data }
      if (this.detail?.id === careerId) {
        const detailIndex = this.detail.subjects.findIndex((subject) => subject.id === subjectId)
        if (detailIndex !== -1) this.detail.subjects[detailIndex] = data
      }
      return data
    },

    async deleteSubject(careerId, subjectId) {
      await http.delete(
        `/api/careers/${encodeURIComponent(careerId)}/subjects/${encodeURIComponent(subjectId)}`,
      )
      this.subjects = this.subjects.filter((subject) => subject.id !== subjectId)
      if (this.detail?.id === careerId) {
        this.detail.subjects = this.detail.subjects.filter((subject) => subject.id !== subjectId)
      }
    },

    async fetchFiles(subjectId) {
      const { data } = await http.get(`/api/subjects/${encodeURIComponent(subjectId)}/files`)
      this.files = data.files || []
      return this.files
    },

    async fetchSections(subjectId) {
      const { data } = await http.get(`/api/subjects/${encodeURIComponent(subjectId)}/sections`)
      this.sections = data.sections || []
      return this.sections
    },

    async createSection(subjectId, payload) {
      const { data } = await http.post(
        `/api/subjects/${encodeURIComponent(subjectId)}/sections`,
        payload,
      )
      this.sections.push(data.section)
      return data.section
    },

    async updateSection(subjectId, sectionId, payload) {
      const { data } = await http.put(
        `/api/subjects/${encodeURIComponent(subjectId)}/sections/${encodeURIComponent(sectionId)}`,
        payload,
      )
      const index = this.sections.findIndex((section) => section.id === sectionId)
      if (index !== -1) this.sections[index] = data.section
      return data.section
    },

    async deleteSection(subjectId, sectionId) {
      await http.delete(
        `/api/subjects/${encodeURIComponent(subjectId)}/sections/${encodeURIComponent(sectionId)}`,
      )
      this.sections = this.sections.filter((section) => section.id !== sectionId)
    },
  },
})
