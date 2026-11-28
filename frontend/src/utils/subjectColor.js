// Subjects carry a free-form hex colour. The backend normalises it the same way;
// these helpers keep the panel consistent while the data is loaded.

export const DEFAULT_SUBJECT_COLOR = '#409EFF'

const HEX_COLOR = /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i

export function isValidSubjectColor(value) {
  return HEX_COLOR.test(String(value || '').trim())
}

export function normalizeSubjectColor(value) {
  const raw = String(value || '').trim()

  return isValidSubjectColor(raw) ? raw.toLowerCase() : DEFAULT_SUBJECT_COLOR
}

/** CSS custom property consumed by .subject-color-accent and .subject-color-dot. */
export function subjectColorStyle(entity) {
  return { '--subject-color': normalizeSubjectColor(entity?.color) }
}
