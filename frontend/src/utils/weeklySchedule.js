// Weekly timetable shared by the dashboard and the career detail.
import { WEEKDAYS } from './schedule'

/**
 * Groups every subject schedule into one column per weekday, ordered by start
 * time. Blocks keep the subject id so views can link back to it.
 */
export function buildWeeklySchedule(subjects = []) {
  const columns = WEEKDAYS.map((day) => ({ ...day, blocks: [] }))

  for (const subject of subjects || []) {
    for (const slot of subject.schedules || []) {
      const column = columns.find((day) => day.value === slot.weekday)
      if (column) {
        column.blocks.push({
          ...slot,
          subjectName: subject.name,
          subjectId: subject.id,
        })
      }
    }
  }

  for (const column of columns) {
    column.blocks.sort((a, b) => String(a.startTime).localeCompare(String(b.startTime)))
  }

  return columns
}
