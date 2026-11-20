<template>
    <v-card class="loan-form"
        ><v-card-title class="loan-heading"
            ><div class="loan-heading-icon"><v-icon color="primary">mdi-cash-plus</v-icon></div>
            <div>
                <span class="loan-kicker">NUEVO FINANCIAMIENTO</span>
                <h3>{{ prestamo ? 'Editar préstamo' : 'Registrar préstamo' }}</h3>
            </div>
            <v-spacer /><v-btn icon aria-label="Cerrar" :disabled="guardando" @click="$emit('close')"
                ><v-icon>mdi-close</v-icon></v-btn
            ></v-card-title
        ><v-card-text
            ><p>{{ cliente.nombre }} {{ cliente.apellido }} · {{ cliente.identificacion }}</p>
            <v-form ref="form" @submit.prevent="guardar"
                ><v-alert v-if="prestamo" type="info" text
                    >Abonado: {{ dinero(abonado) }}. Nuevo saldo: {{ dinero(total - abonado) }}.</v-alert
                ><v-textarea
                    v-if="prestamo"
                    v-model.trim="form.motivo"
                    label="Motivo de la edición"
                    outlined
                    rounded
                    rows="2"
                    maxlength="1000"
                /><v-alert v-if="error" type="error" text>{{ error }}</v-alert
                ><v-row dense
                    ><v-col cols="12" sm="6"
                        ><v-text-field
                            v-model="form.monto"
                            :readonly="!!(prestamo && prestamo.venta_id)"
                            :hint="prestamo && prestamo.venta_id ? 'Capital vinculado a una venta' : ''"
                            persistent-hint
                            type="number"
                            min="0.01"
                            step="0.01"
                            label="Capital prestado"
                            outlined
                            rounded
                            dense
                            :rules="[(v) => Number(v) > 0 || 'Ingresa un monto positivo']" /></v-col
                    ><v-col cols="12" sm="6"
                        ><v-text-field
                            v-model="form.interes"
                            type="number"
                            min="0"
                            max="100"
                            step="0.01"
                            label="Interés total (%)"
                            suffix="%"
                            outlined
                            rounded
                            dense
                            :rules="[
                                (v) =>
                                    (v !== '' && Number(v) >= 0 && Number(v) <= 100) ||
                                    'Ingresa un porcentaje entre 0 y 100',
                            ]" /></v-col
                    ><v-col cols="12" sm="6"
                        ><v-text-field
                            v-model="form.fecha_prestamo"
                            type="date"
                            label="Fecha del préstamo"
                            outlined
                            rounded
                            dense
                            :rules="[required]" /></v-col
                    ><v-col cols="12" sm="6"
                        ><v-text-field
                            v-model="form.fecha_vencimiento"
                            type="date"
                            label="Vencimiento"
                            outlined
                            rounded
                            dense
                            :rules="[required]" /></v-col
                    ><v-col cols="12"
                        ><v-text-field
                            v-model.number="form.cuotas"
                            type="number"
                            min="1"
                            max="120"
                            label="Número de cuotas acordadas"
                            outlined
                            rounded
                            dense
                            :rules="[
                                (v) =>
                                    (Number.isInteger(Number(v)) && Number(v) >= 1 && Number(v) <= 120) ||
                                    'Entre 1 y 120 cuotas',
                            ]" /></v-col
                ></v-row>
                <div class="loan-summary">
                    <div class="loan-summary-label">
                        <v-icon size="18" color="teal" class="mr-2">mdi-calculator-variant-outline</v-icon
                        >Resumen del préstamo
                    </div>
                    <div class="loan-summary-row">
                        <span>Capital</span><b>{{ dinero(form.monto) }}</b>
                    </div>
                    <div class="loan-summary-row">
                        <span>Interés único · {{ form.interes || 0 }}%</span><b>{{ dinero(interesPesos) }}</b>
                    </div>
                    <div class="loan-summary-total">
                        <span>Total a pagar</span><strong>{{ dinero(total) }}</strong>
                    </div>
                    <div class="loan-installment">
                        {{ form.cuotas || 1 }} cuota(s) orientativa(s) de
                        <b>{{ dinero(total / Math.max(1, Number(form.cuotas))) }}</b>
                    </div>
                    <p>Interés aplicado una sola vez. La última cuota ajusta el redondeo.</p>
                </div>
                <p class="text-caption">
                    El registro documenta el préstamo entregado; no realiza transferencias de dinero.
                </p>
                <v-card-actions
                    ><v-spacer /><v-btn text :disabled="guardando" @click="$emit('close')">Cancelar</v-btn
                    ><v-btn type="submit" rounded depressed color="primary" :loading="guardando">{{
                        prestamo ? 'Guardar cambios' : 'Registrar préstamo'
                    }}</v-btn></v-card-actions
                ></v-form
            ></v-card-text
        ></v-card
    >
</template>
<script>
import { generarReferencia } from '~/utils/uuid'
export default {
    props: { cliente: { type: Object, required: true }, prestamo: { type: Object, default: null } },
    data() {
        const d = new Date()
        const hoy = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(
            d.getDate()
        ).padStart(2, '0')}`
        return {
            form: {
                monto: '',
                interes: 0,
                cuotas: 1,
                fecha_prestamo: hoy,
                fecha_vencimiento: '',
                referencia: generarReferencia(),
                ...(this.prestamo || {}),
                motivo: '',
            },
            error: '',
            guardando: false,
            required: (v) => !!v || 'Campo obligatorio',
        }
    },
    computed: {
        abonado() {
            return (this.prestamo?.abonos || []).reduce((s, a) => s + Number(a.monto), 0)
        },
        interesPesos() {
            return (
                Math.round(
                    (Math.round(Number(this.form.monto || 0) * 100) *
                        Math.round(Number(this.form.interes || 0) * 100)) /
                        10000
                ) / 100
            )
        },
        total() {
            return Math.round(Number(this.form.monto || 0) * 100) / 100 + this.interesPesos
        },
    },
    methods: {
        dinero(v) {
            return new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP' }).format(v || 0)
        },
        async guardar() {
            if (this.guardando || !this.$refs.form.validate()) return
            this.guardando = true
            this.error = ''
            try {
                const { data } = this.prestamo
                    ? await this.$axios.put(
                          `/clientes/${this.cliente.id}/prestamos/${this.prestamo.id}`,
                          this.form
                      )
                    : await this.$axios.post(`/clientes/${this.cliente.id}/prestamos`, this.form)
                this.$toast.success(this.prestamo ? 'Préstamo actualizado.' : 'Préstamo registrado.')
                this.$emit('saved', data)
            } catch (e) {
                this.error =
                    Object.values(e.response?.data?.errors || {}).flat()[0] ||
                    'No se pudo registrar el préstamo. Puedes reintentar.'
            } finally {
                this.guardando = false
            }
        },
    },
}
</script>

<style scoped>
.loan-form {
    border-radius: 22px !important;
}
.loan-heading {
    padding: 24px !important;
    gap: 12px;
    border-bottom: 1px solid #edf1f6;
    margin-bottom: 22px;
}
.loan-heading-icon {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    border-radius: 14px;
    background: #edf4ff;
}
.loan-kicker {
    font-size: 9px;
    font-weight: 800;
    color: #0d7880;
    letter-spacing: 1.4px;
}
.loan-heading h3 {
    font-size: 20px;
    color: #203d60;
    line-height: 1.4;
}
.loan-form ::v-deep .v-card__text {
    padding: 0 26px 20px;
}
.loan-summary {
    background: #f3f8fa;
    border: 1px solid #dfebee;
    border-radius: 16px;
    padding: 20px;
    margin: 0 0 18px;
}
.loan-summary-label {
    display: flex;
    align-items: center;
    color: #246271;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 16px;
}
.loan-summary-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin: 10px 0;
    font-size: 13px;
    color: #64788b;
}
.loan-summary-row b {
    color: #284661;
    font-variant-numeric: tabular-nums;
}
.loan-summary-total {
    border-top: 1px solid #dce7eb;
    padding-top: 15px;
    margin-top: 14px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}
.loan-summary-total span {
    font-size: 13px;
    color: #294c64;
    font-weight: 600;
}
.loan-summary-total strong {
    color: #0a6872;
    font-size: 26px;
    letter-spacing: -0.7px;
}
.loan-installment {
    margin-top: 14px;
    color: #49657b;
    font-size: 12px;
}
.loan-summary > p {
    color: #768998;
    font-size: 11px;
    margin: 7px 0 0;
}
.loan-form ::v-deep .v-card__actions {
    padding: 16px 0 0;
    border-top: 1px solid #edf1f6;
}
@media (max-width: 480px) {
    .loan-heading {
        padding: 18px !important;
    }
    .loan-form ::v-deep .v-card__text {
        padding: 0 18px 18px;
    }
    .loan-summary-total strong {
        font-size: 22px;
    }
}
</style>
