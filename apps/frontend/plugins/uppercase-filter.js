import Vue from 'vue'

const listeners = new WeakMap()

export const uppercaseFilter = {
    inserted(el) {
        let composing = false
        const normalize = (event) => {
            const input = event.target
            if (composing || event.isComposing || !input || input.tagName !== 'INPUT' || input.readOnly) return false
            if (!['text', 'search', 'tel', ''].includes(input.type || '')) return false
            const original = input.value
            const upper = original.toLocaleUpperCase('es-CO')
            if (original === upper) return false
            const start = input.selectionStart
            const end = input.selectionEnd
            input.value = upper
            if (typeof start === 'number' && typeof end === 'number') {
                try {
                    input.setSelectionRange(original.slice(0, start).toLocaleUpperCase('es-CO').length,
                        original.slice(0, end).toLocaleUpperCase('es-CO').length)
                } catch (_) { /* Some input types do not expose a selection range. */ }
            }
            return true
        }
        const onInput = (event) => { normalize(event) }
        const onStart = () => { composing = true }
        const onEnd = (event) => {
            composing = false
            if (normalize(event)) event.target.dispatchEvent(new Event('input', { bubbles: true }))
        }
        // Capture runs before Vuetify emits the v-model value, so requests use uppercase too.
        el.addEventListener('input', onInput, true)
        el.addEventListener('compositionstart', onStart, true)
        el.addEventListener('compositionend', onEnd, true)
        listeners.set(el, { onInput, onStart, onEnd })
    },
    unbind(el) {
        const saved = listeners.get(el)
        if (!saved) return
        el.removeEventListener('input', saved.onInput, true)
        el.removeEventListener('compositionstart', saved.onStart, true)
        el.removeEventListener('compositionend', saved.onEnd, true)
        listeners.delete(el)
    },
}

Vue.directive('uppercase-filter', uppercaseFilter)
