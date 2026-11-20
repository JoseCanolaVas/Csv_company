const assert = require('node:assert/strict')
const fs = require('node:fs')
const vm = require('node:vm')
const { webcrypto } = require('node:crypto')
const cryptoHttp = { getRandomValues: (bytes) => webcrypto.getRandomValues(bytes) }
const context = vm.createContext({ crypto: cryptoHttp, ModalClientes: {}, ModalPrestamo: {} })
assert.throws(() => vm.runInContext('crypto.randomUUID()', context), /not a function/)
vm.runInContext(fs.readFileSync('utils/uuid.js', 'utf8').replace('export function', 'function'), context)
const generate = vm.runInContext('generarReferencia', context)
const uuid = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/
const values = Array.from({ length: 10000 }, generate)
assert(values.every((v) => uuid.test(v)))
assert.equal(new Set(values).size, 10000)
function component(path) {
 const script = fs.readFileSync(path, 'utf8').split('<script>')[1].split('</script>')[0]
 return vm.runInContext(script.replace(/^import .*$/gm, '').replace('export default', 'component ='), context)
}
const page = component('pages/modulo-parametrizacion/clientes.vue')
const state = { $nextTick: (f) => f(), $refs: { abonoForm: { resetValidation() {} } } }
page.methods.abrirAbono.call(state, { id: 1, saldo: '100.00' })
assert.equal(state.modalAbono, true)
assert(uuid.test(state.abono.referencia))
assert.equal(state.abono.metodo_pago, 'efectivo')
const reference = state.abono.referencia
state.abono.monto = '25.00'
assert.equal(state.abono.referencia, reference)
page.methods.abrirAbono.call(state, { id: 2, saldo: '200.00' })
assert.notEqual(state.abono.referencia, reference)
const loan = component('components/modulo-parametrizacion/clientes/modalPrestamo.vue')
assert(uuid.test(loan.data.call({ prestamo: null }).form.referencia))
const https = vm.createContext({ crypto: { randomUUID: () => reference } })
vm.runInContext(fs.readFileSync('utils/uuid.js', 'utf8').replace('export function', 'function'), https)
assert.equal(vm.runInContext('generarReferencia()', https), reference)
console.log('PASS: HTTP error reproduced; 10,000 unique valid UUIDs; abono opens; reference stable on retry; new loan opens; HTTPS branch works.')
