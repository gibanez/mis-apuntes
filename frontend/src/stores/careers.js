import { defineStore } from 'pinia'
import http from '../api/http'

export const useCareerStore = defineStore('careers', {
  state: () => ({
    careers: [],
    detail: null,
    subjects: [],
    yearGroups: [],
    files: [],
    sections: [],
    reminders: [],
    allReminders: [],
    grades: [],
    studyCards: [],
    loading: false,
    error: '',
  }),

  getters: {
    subjectsCount: (state) => state.subjects.length,

    yearGroupsForCareer: (state) => (careerId) =>
      state.yearGroups.filter((group) => group.careerId === careerId),

    yearGroupName: (state) => (groupId) =>
      groupId ? state.yearGroups.find((group) => group.id === groupId)?.name || '' : '',

    subjectsForGroup: (state) => (groupId) =>
      groupId ? state.subjects.filter((subject) => subject.yearGroupId === groupId) : [],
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

    indexCareerYearGroups(career) {
      this.yearGroups = [
        ...this.yearGroups.filter((group) => group.careerId !== career.id),
        ...(career.yearGroups || []),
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
        this.indexCareerYearGroups(data)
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
        this.yearGroups = details.flatMap((response, index) =>
          (response.data.yearGroups || []).map((group) => ({
            ...group,
            careerName: this.careers[index]?.name || '',
          })),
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
      this.yearGroups = this.yearGroups.filter((group) => group.careerId !== id)
      if (this.detail?.id === id) this.detail = null
    },

    async fetchYearGroups(careerId) {
      const { data } = await http.get(
        `/api/careers/${encodeURIComponent(careerId)}/year-groups`,
      )
      this.indexCareerYearGroups({ id: careerId, yearGroups: data.groups || [] })
      if (this.detail?.id === careerId) this.detail.yearGroups = data.groups || []
      return data.groups || []
    },

    async createYearGroup(careerId, payload) {
      const { data } = await http.post(
        `/api/careers/${encodeURIComponent(careerId)}/year-groups`,
        payload,
      )
      this.yearGroups.push({
        ...data,
        careerName: this.careers.find((career) => career.id === careerId)?.name || '',
      })
      if (this.detail?.id === careerId) {
        this.detail.yearGroups = [...(this.detail.yearGroups || []), data]
      }
      return data
    },

    async updateYearGroup(careerId, groupId, payload) {
      const { data } = await http.put(
        `/api/careers/${encodeURIComponent(careerId)}/year-groups/${encodeURIComponent(groupId)}`,
        payload,
      )
      const index = this.yearGroups.findIndex((group) => group.id === groupId)
      if (index !== -1) this.yearGroups[index] = { ...this.yearGroups[index], ...data }
      if (this.detail?.id === careerId) {
        this.detail.yearGroups = (this.detail.yearGroups || []).map((group) =>
          group.id === groupId ? data : group,
        )
      }

      // Moving subjects is an optional part of renaming a group.
      if (payload.moveSubjectsTo) {
        const move = (subject) =>
          subject.careerId === careerId && subject.yearGroupId === groupId
            ? { ...subject, yearGroupId: payload.moveSubjectsTo }
            : subject
        this.subjects = this.subjects.map(move)
        if (this.detail?.id === careerId) this.detail.subjects = this.detail.subjects.map(move)
      }

      return data
    },

    async deleteYearGroup(careerId, groupId) {
      await http.delete(
        `/api/careers/${encodeURIComponent(careerId)}/year-groups/${encodeURIComponent(groupId)}`,
      )
      this.yearGroups = this.yearGroups.filter((group) => group.id !== groupId)
      const ungroup = (subject) =>
        subject.yearGroupId === groupId ? { ...subject, yearGroupId: null } : subject
      this.subjects = this.subjects.map(ungroup)
      if (this.detail?.id === careerId) {
        this.detail.yearGroups = (this.detail.yearGroups || []).filter(
          (group) => group.id !== groupId,
        )
        this.detail.subjects = this.detail.subjects.map(ungroup)
      }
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

    replaceSubject(subject) {
      if (!subject) return

      const index = this.subjects.findIndex((item) => item.id === subject.id)
      if (index !== -1) this.subjects[index] = { ...this.subjects[index], ...subject }

      if (this.detail?.id === subject.careerId) {
        this.detail.subjects = (this.detail.subjects || []).map((item) =>
          item.id === subject.id ? { ...item, ...subject } : item,
        )
      }
    },

    async uploadSubjectImage(subjectId, file) {
      const body = new FormData()
      body.append('image', file)
      const { data } = await http.post(
        `/api/subjects/${encodeURIComponent(subjectId)}/image`,
        body,
      )
      this.replaceSubject(data.subject)
      return data.subject
    },

    async deleteSubjectImage(subjectId) {
      const { data } = await http.delete(
        `/api/subjects/${encodeURIComponent(subjectId)}/image`,
      )
      this.replaceSubject(data.subject)
      return data.subject
    },

    async fetchFiles(subjectId) {
      const { data } = await http.get(`/api/subjects/${encodeURIComponent(subjectId)}/files`)
      this.files = data.files || []
      return this.files
    },

    async deleteFile(subjectId, fileId) {
      await http.delete(
        `/api/subjects/${encodeURIComponent(subjectId)}/files/${encodeURIComponent(fileId)}`,
      )
      this.files = this.files.filter((file) => file.id !== fileId)
    },

    async updateFileMarkdown(subjectId, fileId, markdown) {
      const { data } = await http.put(
        `/api/subjects/${encodeURIComponent(subjectId)}/files/${encodeURIComponent(fileId)}/markdown`,
        { markdown },
      )
      const index = this.files.findIndex((file) => file.id === fileId)
      if (index !== -1) this.files[index] = data.file
      return data.file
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

    async fetchReminders(subjectId) {
      const { data } = await http.get(`/api/subjects/${encodeURIComponent(subjectId)}/reminders`)
      this.reminders = data.reminders || []
      return this.reminders
    },

    /** Reminders of every subject, decorated for the dashboard event list. */
    async loadAllReminders() {
      const groups = await Promise.all(
        this.subjects.map(async (subject) => {
          const { data } = await http.get(
            `/api/subjects/${encodeURIComponent(subject.id)}/reminders`,
          )

          return (data.reminders || []).map((reminder) => ({
            ...reminder,
            subjectId: subject.id,
            subjectSlug: subject.slug || subject.id,
            subjectName: subject.name,
            color: subject.color,
          }))
        }),
      )

      this.allReminders = groups.flat()
      return this.allReminders
    },

    async createReminder(subjectId, payload) {
      const { data } = await http.post(
        `/api/subjects/${encodeURIComponent(subjectId)}/reminders`,
        payload,
      )
      this.reminders.push(data.reminder)
      return data.reminder
    },

    async updateReminder(subjectId, reminderId, payload) {
      const { data } = await http.put(
        `/api/subjects/${encodeURIComponent(subjectId)}/reminders/${encodeURIComponent(reminderId)}`,
        payload,
      )
      const index = this.reminders.findIndex((reminder) => reminder.id === reminderId)
      if (index !== -1) this.reminders[index] = data.reminder
      return data.reminder
    },

    async deleteReminder(subjectId, reminderId) {
      await http.delete(
        `/api/subjects/${encodeURIComponent(subjectId)}/reminders/${encodeURIComponent(reminderId)}`,
      )
      this.reminders = this.reminders.filter((reminder) => reminder.id !== reminderId)
    },

    async fetchGrades(subjectId) {
      const { data } = await http.get(`/api/subjects/${encodeURIComponent(subjectId)}/grades`)
      this.grades = data.grades || []
      return this.grades
    },

    async createGrade(subjectId, payload) {
      const { data } = await http.post(
        `/api/subjects/${encodeURIComponent(subjectId)}/grades`,
        payload,
      )
      this.grades.push(data.grade)
      return data.grade
    },

    async updateGrade(subjectId, gradeId, payload) {
      const { data } = await http.put(
        `/api/subjects/${encodeURIComponent(subjectId)}/grades/${encodeURIComponent(gradeId)}`,
        payload,
      )
      const index = this.grades.findIndex((grade) => grade.id === gradeId)
      if (index !== -1) this.grades[index] = data.grade
      return data.grade
    },

    async deleteGrade(subjectId, gradeId) {
      await http.delete(
        `/api/subjects/${encodeURIComponent(subjectId)}/grades/${encodeURIComponent(gradeId)}`,
      )
      this.grades = this.grades.filter((grade) => grade.id !== gradeId)
    },

    async fetchStudyCards(subjectId) {
      const { data } = await http.get(
        `/api/subjects/${encodeURIComponent(subjectId)}/study-cards`,
      )
      this.studyCards = data.cards || []
      return this.studyCards
    },

    async generateStudyCards(subjectId, force = false) {
      const { data } = await http.post(
        `/api/subjects/${encodeURIComponent(subjectId)}/study-cards/generate`,
        { force },
      )
      this.studyCards = force ? [...(data.cards || [])] : [...this.studyCards, ...(data.cards || [])]
      return data.generated || 0
    },

    async reviewStudyCard(subjectId, cardId, result) {
      const { data } = await http.post(
        `/api/subjects/${encodeURIComponent(subjectId)}/study-cards/${encodeURIComponent(cardId)}/review`,
        { result },
      )
      const index = this.studyCards.findIndex((card) => card.id === cardId)
      if (index !== -1) this.studyCards[index] = data.card
      return data.card
    },
  },
})
