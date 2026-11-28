// Weekly timetable shared by the dashboard and the career detail.
import { WEEKDAYS } from './schedule'

/**
 * Groups every subject schedule into one column per weekday, ordered by start
 * time. Blocks keep the subject id so views can link back to it.
 *
 * With mergeBySubject, all the blocks of the same subject in a day collapse
 * into one block that spans from the first start time to the last end time.
 */
export function buildWeeklySchedule(subjects = [], options = {}) {
  const columns = WEEKDAYS.map((day) => ({ ...day, blocks: [] }))

  for (const subject of subjects || []) {
    for (const slot of subject.schedules || []) {
      const column = columns.find((day) => day.value === slot.weekday)
      if (column) {
        column.blocks.push({
          ...slot,
          subjectName: subject.name,
          subjectId: subject.id,
          color: subject.color,
        })
      }
    }
  }

  for (const column of columns) {
    column.blocks = options.mergeBySubject
      ? mergeBlocksBySubject(column.blocks)
      : column.blocks.sort((a, b) => String(a.startTime).localeCompare(String(b.startTime)))
  }

  return columns
}

function mergeBlocksBySubject(blocks) {
  const merged = new Map()

  for (const block of blocks) {
    const key = block.subjectId || block.subjectName
    const current = merged.get(key)

    if (!current) {
      merged.set(key, { ...block })
      continue
    }

    if (String(block.startTime).localeCompare(String(current.startTime)) < 0) {
      current.startTime = block.startTime
    }
    if (String(block.endTime).localeCompare(String(current.endTime)) > 0) {
      current.endTime = block.endTime
    }
  }

  return [...merged.values()].sort((a, b) =>
    String(a.startTime).localeCompare(String(b.startTime)),
  )
}
