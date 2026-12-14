// Reads text aloud with the voices available on the device (Web Speech API).
// Nothing leaves the browser: there is no server engine or audio file.

let session = 0

export function speechSupported() {
  return (
    typeof window !== 'undefined' &&
    'speechSynthesis' in window &&
    typeof window.SpeechSynthesisUtterance === 'function'
  )
}

export function stopSpeech() {
  session += 1
  if (!speechSupported()) return
  try {
    window.speechSynthesis.cancel()
  } catch {
    // Some browsers throw if the engine is not ready; nothing to clean up.
  }
}

/**
 * Splits the text into short chunks so every utterance stays well under the
 * length where some browsers cut the speech off. Paragraphs stay apart (they
 * become pauses) and sentences inside a paragraph are grouped up to
 * `maxLength` characters.
 */
export function splitForSpeech(text, maxLength = 220) {
  const paragraphs = String(text || '')
    .split(/\n+/)
    .map((paragraph) => paragraph.replace(/\s+/g, ' ').trim())
    .filter(Boolean)

  const chunks = []

  for (const paragraph of paragraphs) {
    const sentences = paragraph.match(/[^.!?…]+[.!?…]+[»"')]*|[^.!?…]+$/g) || [paragraph]
    let current = ''

    for (const sentence of sentences) {
      const trimmed = sentence.trim()
      if (!trimmed) continue

      if (trimmed.length > maxLength) {
        if (current) {
          chunks.push(current)
          current = ''
        }
        chunks.push(...splitLongSentence(trimmed, maxLength))
        continue
      }

      if (!current) {
        current = trimmed
      } else if (current.length + trimmed.length + 1 <= maxLength) {
        current += ` ${trimmed}`
      } else {
        chunks.push(current)
        current = trimmed
      }
    }

    if (current) chunks.push(current)
  }

  return chunks
}

function splitLongSentence(sentence, maxLength) {
  const chunks = []
  let current = ''

  for (const word of sentence.split(' ')) {
    if (!current) {
      current = word
    } else if (current.length + word.length + 1 <= maxLength) {
      current += ` ${word}`
    } else {
      chunks.push(current)
      current = word
    }
  }

  if (current) chunks.push(current)
  return chunks
}

function spanishVoice() {
  const voices = window.speechSynthesis.getVoices() || []
  const spanish = voices.filter((voice) => /^es\b/i.test(String(voice.lang || '').replace('_', '-')))
  return (
    spanish.find((voice) => /^es[-_]?(ar|419|us)/i.test(voice.lang)) ||
    spanish.find((voice) => voice.localService) ||
    spanish[0] ||
    null
  )
}

/**
 * @param {string} text Text to read.
 * @param {{ onEnd?: Function, onError?: Function, rate?: number }} handlers
 * @returns {boolean} false when the browser cannot read or there is no text.
 */
export function speakText(text, handlers = {}) {
  if (!speechSupported()) {
    handlers.onError?.(new Error('speech-unsupported'))
    return false
  }

  const chunks = splitForSpeech(text)
  if (!chunks.length) {
    handlers.onError?.(new Error('speech-empty'))
    return false
  }

  stopSpeech()
  const current = session
  const synth = window.speechSynthesis
  const voice = spanishVoice()
  let remaining = chunks.length

  const finish = (error) => {
    if (current !== session) return
    remaining -= 1
    if (remaining > 0) return
    if (error) handlers.onError?.(error)
    else handlers.onEnd?.()
  }

  for (const chunk of chunks) {
    const utterance = new window.SpeechSynthesisUtterance(chunk)
    utterance.lang = voice?.lang || 'es-ES'
    utterance.rate = handlers.rate || 1
    utterance.pitch = 1
    if (voice) utterance.voice = voice
    utterance.onend = () => finish(null)
    utterance.onerror = (event) => {
      const reason = event?.error || 'speech-error'
      if (reason === 'interrupted' || reason === 'canceled') {
        // Stopping on purpose: the caller already reset its own state.
        if (current === session) remaining = 0
        return
      }
      finish(new Error(reason))
    }
    synth.speak(utterance)
  }

  return true
}
