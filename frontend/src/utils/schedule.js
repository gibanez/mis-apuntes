// Fixed weekly timetable used by the subject form and the career grid.
// The API still accepts arbitrary HH:MM ranges for backwards compatibility;
// the SPA only offers these slots.

export const WEEKDAYS = [
  { value: 'monday', label: 'Lunes' },
  { value: 'tuesday', label: 'Martes' },
  { value: 'wednesday', label: 'Miércoles' },
  { value: 'thursday', label: 'Jueves' },
  { value: 'friday', label: 'Viernes' },
]

export const TIME_SLOTS = [
  { start: '07:30', end: '08:10', label: '07:30–08:10' },
  { start: '08:10', end: '08:50', label: '08:10–08:50' },
  { start: '08:50', end: '09:30', label: '08:50–09:30' },
  { start: '09:40', end: '10:20', label: '09:40–10:20' },
  { start: '10:20', end: '11:00', label: '10:20–11:00' },
  { start: '11:00', end: '11:40', label: '11:00–11:40' },
  { start: '11:40', end: '12:20', label: '11:40–12:20' },
  { start: '12:20', end: '13:00', label: '12:20–13:00' },
  { start: '13:00', end: '13:20', label: '13:00–13:20' },
]

export function slotKey(slot) {
  return `${slot.start}-${slot.end}`
}

export function weekdayLabel(value) {
  return WEEKDAYS.find((day) => day.value === value)?.label || value
}

export function isSelected(selection, weekday, slot) {
  return (selection[weekday] || []).includes(slotKey(slot))
}

export function toggleSlot(selection, weekday, slot, checked) {
  if (!selection[weekday]) selection[weekday] = []

  const key = slotKey(slot)
  const index = selection[weekday].indexOf(key)

  if (checked && index === -1) selection[weekday].push(key)
  if (!checked && index !== -1) selection[weekday].splice(index, 1)
}

export function emptySelection() {
  const selection = {}
  for (const day of WEEKDAYS) selection[day.value] = []
  return selection
}

export function schedulesToSelection(schedules = []) {
  const selection = emptySelection()
  const allowedKeys = TIME_SLOTS.map(slotKey)

  for (const schedule of schedules) {
    if (!schedule) continue

    const weekday = String(schedule.weekday || '').toLowerCase()
    const start = String(schedule.startTime || '').slice(0, 5)
    const end = String(schedule.endTime || '').slice(0, 5)
    const key = `${start}-${end}`

    if (
      Object.prototype.hasOwnProperty.call(selection, weekday) &&
      allowedKeys.includes(key) &&
      !selection[weekday].includes(key)
    ) {
      selection[weekday].push(key)
    }
  }

  return selection
}

export function selectionToSchedules(selection) {
  const schedules = []

  for (const day of WEEKDAYS) {
    const selected = selection[day.value] || []

    for (const slot of TIME_SLOTS) {
      if (selected.includes(slotKey(slot))) {
        schedules.push({
          weekday: day.value,
          startTime: slot.start,
          endTime: slot.end,
        })
      }
    }
  }

  return schedules
}
