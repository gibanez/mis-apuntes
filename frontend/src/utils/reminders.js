// Reminder types and small display helpers shared by the subject detail view.
// The backend validates the same four values in SubjectReminder.

export const REMINDER_TYPES = [
  { value: 'exam', label: 'Examen' },
  { value: 'talk', label: 'Charla' },
  { value: 'partial', label: 'Parcial' },
  { value: 'homework', label: 'Entrega de TP' },
]

export const EVALUABLE_TYPES = ['exam', 'partial', 'homework']

export function isEvaluableType(type) {
  return EVALUABLE_TYPES.includes(type)
}

export function reminderTypeLabel(type) {
  return REMINDER_TYPES.find((item) => item.value === type)?.label || 'Recordatorio'
}

export function reminderTypeTag(type) {
  return { exam: 'danger', talk: 'info', partial: 'warning', homework: 'success' }[type] || 'info'
}

export function formatReminderDate(reminder) {
  const date = String(reminder?.dueDate || '').slice(0, 10)
  if (!date) return 'Sin fecha'

  const [year, month, day] = date.split('-')
  const time = String(reminder?.dueTime || '').slice(0, 5)
  return `${day}/${month}/${year}${time ? ` · ${time}` : ''}`
}

export function isReminderPast(reminder, today = new Date()) {
  const date = String(reminder?.dueDate || '')
  if (!date) return false

  const localToday = [
    today.getFullYear(),
    String(today.getMonth() + 1).padStart(2, '0'),
    String(today.getDate()).padStart(2, '0'),
  ].join('-')

  return date < localToday
}

export function gradedReminders(reminders = []) {
  return (reminders || []).filter(
    (reminder) => reminder.evaluable && String(reminder.grade || '').trim(),
  )
}

export function localDateInput() {
  const today = new Date()
  return [
    today.getFullYear(),
    String(today.getMonth() + 1).padStart(2, '0'),
    String(today.getDate()).padStart(2, '0'),
  ].join('-')
}

const MONTHS_SHORT = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic']
const WEEKDAYS_SHORT = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb']

function toDateKey(date) {
  return [
    date.getFullYear(),
    String(date.getMonth() + 1).padStart(2, '0'),
    String(date.getDate()).padStart(2, '0'),
  ].join('-')
}

/** Monday to Friday, starting today. No holidays are considered. */
export function nextBusinessDays(count = 5, today = new Date()) {
  const days = []
  const cursor = new Date(today.getFullYear(), today.getMonth(), today.getDate())

  while (days.length < Math.max(0, count)) {
    const weekday = cursor.getDay()
    if (weekday >= 1 && weekday <= 5) days.push(toDateKey(cursor))
    cursor.setDate(cursor.getDate() + 1)
  }

  return days
}

/** Reminders due inside the next five business days, sorted by date and time. */
export function upcomingReminders(reminders = [], count = 5, today = new Date()) {
  const allowed = new Set(nextBusinessDays(count, today))

  return (reminders || [])
    .filter((reminder) => allowed.has(String(reminder?.dueDate || '').slice(0, 10)))
    .sort((a, b) => {
      const byDate = String(a.dueDate).localeCompare(String(b.dueDate))
      if (byDate !== 0) return byDate

      return String(a.dueTime || '').localeCompare(String(b.dueTime || ''))
    })
}

export function reminderDateBadge(reminder) {
  const [year, month, day] = String(reminder?.dueDate || '').split('-').map(Number)
  if (!year || !month || !day) return { day: '—', month: '', weekday: '' }

  const date = new Date(year, month - 1, day)

  return {
    day: String(day).padStart(2, '0'),
    month: MONTHS_SHORT[month - 1] || String(month),
    weekday: WEEKDAYS_SHORT[date.getDay()] || '',
  }
}

/** Local moment of a reminder. Without a time, it is due at the end of that day. */
function reminderMoment(reminder) {
  const [year, month, day] = String(reminder?.dueDate || '').slice(0, 10).split('-').map(Number)
  if (!year || !month || !day) return null

  const time = String(reminder?.dueTime || '').slice(0, 5)
  const [hour, minute] = time.split(':').map(Number)
  if (time && Number.isFinite(hour) && Number.isFinite(minute)) {
    return new Date(year, month - 1, day, hour, minute)
  }

  return new Date(year, month - 1, day, 23, 59)
}

/** The one upcoming reminder with the earliest due date and time. */
export function nextReminder(reminders = [], now = new Date()) {
  const timestamp = now.getTime()

  return (reminders || [])
    .map((reminder) => ({ reminder, at: reminderMoment(reminder) }))
    .filter((item) => item.at && item.at.getTime() >= timestamp)
    .sort((a, b) => a.at.getTime() - b.at.getTime())[0]?.reminder || null
}

/** Human countdown for the info strip: days when possible, hours otherwise. */
export function reminderCountdown(reminder, now = new Date()) {
  const at = reminderMoment(reminder)
  if (!at) return ''

  const minutes = Math.ceil((at.getTime() - now.getTime()) / 60000)
  if (minutes <= 0) return 'Es ahora'

  if (minutes < 60) return `En ${minutes} ${minutes === 1 ? 'minuto' : 'minutos'}`

  const hours = Math.floor(minutes / 60)
  const count = (value, singular, plural) => `${value} ${value === 1 ? singular : plural}`

  if (hours < 24) return `En ${count(hours, 'hora', 'horas')}`

  const days = Math.floor(hours / 24)
  const remainingHours = hours % 24
  return `En ${count(days, 'día', 'días')}${
    remainingHours ? ` y ${count(remainingHours, 'hora', 'horas')}` : ''
  }`
}
