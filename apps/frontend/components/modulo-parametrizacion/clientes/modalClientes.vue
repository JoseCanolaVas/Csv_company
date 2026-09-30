<template>
    <v-card
        ><v-card-title>{{ form.id ? 'Editar cliente' : 'Crear cliente' }}</v-card-title
        ><v-card-text
            ><v-form ref="form" @submit.prevent="guardar"
                ><v-alert v-if="error" type="error" text>{{ error }}</v-alert
                ><v-row dense
                    ><v-col v-for="f in campos" :key="f.key" cols="12" sm="6"
                        ><v-text-field
                            v-model.trim="form[f.key]"
                            :label="f.label"
                            outlined
                            rounded
                            dense
                            :rules="f.required ? [required] : []"
                            :error-messages="errores[f.key]"
                            :maxlength="f.max || 255" /></v-col></v-row
                ><v-switch v-model="form.activo" label="Cliente activo" color="success" /><v-card-actions
                    ><v-spacer /><v-btn text :disabled="guardando" @click="$emit('close')">Cancelar</v-btn
                    ><v-btn type="submit" rounded color="primary" depressed :loading="guardando"
                        >Guardar</v-btn
                    ></v-card-actions
                ></v-form
            ></v-card-text
        ></v-card
    >
</template>
<script>
export default {
    props: { clienteSeleccionado: { type: Object, default: () => ({}) } },
    data: () => ({
        form: {},
        errores: {},
        error: '',
        guardando: false,
        required: (v) => !!String(v || '').trim() || 'Campo obligatorio',
        campos: [
            { key: 'nombre', label: 'Nombres', required: true },
            { key: 'apellido', label: 'Apellidos', required: true },
            { key: 'identificacion', label: 'Identificación', required: true, max: 80 },
            { key: 'telefono', label: 'Teléfono', max: 30 },
            { key: 'email', label: 'Correo electrónico' },
            { key: 'direccion', label: 'Dirección' },
        ],
    }),
    watch: {
        clienteSeleccionado: {
            immediate: true,
            handler(v) {
                this.form = {
                    nombre: '',
                    apellido: '',
                    identificacion: '',
                    telefono: '',
                    email: '',
                    direccion: '',
                    activo: true,
                    ...v,
                }
                this.errores = {}
                this.error = ''
            },
        },
    },
    methods: {
        async guardar() {
            if (this.guardando || !this.$refs.form.validate()) return
            this.guardando = true
            this.error = ''
            this.errores = {}
            try {
                const res = this.form.id
                    ? await this.$axios.put(`/clientes/${this.form.id}`, this.form)
                    : await this.$axios.post('/clientes/crear', this.form)
                this.$emit('saved', res.data)
                this.$toast.success('Cliente guardado.')
            } catch (e) {
                this.errores = e.response?.data?.errors || {}
                this.error = 'No se pudo guardar. Revisa los campos e intenta nuevamente.'
            } finally {
                this.guardando = false
            }
        },
    },
}
</script>
