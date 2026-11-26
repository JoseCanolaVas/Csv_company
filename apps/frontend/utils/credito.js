// Use the business calendar, even when the browser is in another timezone.
export function proximoDiaCinco(ahora = new Date()) {
    const partes = new Intl.DateTimeFormat('en-US', {
        timeZone: 'America/Bogota', year: 'numeric', month: 'numeric', day: 'numeric',
    }).formatToParts(ahora)
    const valor = (tipo) => Number(partes.find((parte) => parte.type === tipo).value)
    return new Date(Date.UTC(valor('year'), valor('month') - 1 + (valor('day') > 5 ? 1 : 0), 5))
        .toISOString().slice(0, 10)
}
