<template>
    <div class="clients-workspace">
        <header class="page-heading">
            <div>
                <span class="eyebrow">CSV Company / RELACIONES COMERCIALES</span>
                <h2>Clientes y cartera<span class="heading-dot">.</span></h2>
                <p>Conoce a tus clientes. Mantén sus cuentas al día.</p>
            </div>
            <v-btn v-if="$can('clientes.crear')" color="primary" depressed rounded large @click="editar()"><v-icon left
                    size="20">mdi-account-plus-outline</v-icon>Nuevo cliente</v-btn>
        </header>
        <div class="client-metrics">
            <article class="metric-card">
                <div class="metric-top">
                    <span>Tu comunidad</span>
                    <div class="metric-icon">
                        <v-icon color="primary" size="22">mdi-account-group-outline</v-icon>
                    </div>
                </div>
                <strong>{{ cargando ? '—' : clientes.length }}</strong>
                <p>Clientes registrados</p>
            </article>
            <article class="metric-card">
                <div class="metric-top">
                    <span>Relaciones activas</span>
                    <div class="metric-icon teal">
                        <v-icon color="teal" size="22">mdi-account-check-outline</v-icon>
                    </div>
                </div>
                <strong>{{cargando ? '—' : clientes.filter((c) => c.activo).length}}</strong>
                <p>Disponibles para nuevas ventas</p>
            </article>
            <article class="metric-card balance-card">
                <div class="metric-top">
                    <span>Cartera por cobrar</span>
                    <div class="metric-icon"><v-icon color="white" size="22">mdi-wallet-outline</v-icon></div>
                </div>
                <strong>{{ cargando ? '—' : dinero(saldoTotal) }}</strong>
                <p>Saldo pendiente de tus clientes</p>
            </article>
        </div>
        <v-card outlined class="panel-card directory-card">
            <div class="directory-heading">
                <div>
                    <h3>
                        Directorio de clientes <span class="count-pill">{{ filtrados.length }}</span>
                    </h3>
                    <p>Contactos, préstamos y movimientos de cada cliente.</p>
                </div>
                <v-btn text small color="primary" :loading="cargando" @click="cargar"><v-icon left
                        small>mdi-refresh</v-icon>Actualizar</v-btn>
            </div>
            <div class="directory-filters">
                <v-text-field v-uppercase-filter v-model="buscar" class="panel-search" placeholder="Buscar nombre, documento o teléfono…"
                    aria-label="Buscar clientes" outlined rounded dense hide-details clearable
                    prepend-inner-icon="mdi-magnify" /><v-select v-model="filtro" :items="filtros" class="status-filter"
                    label="Mostrar" outlined rounded dense hide-details />
            </div>
            <v-alert v-if="error" type="error" text class="mx-6">{{ error }}<v-btn text
                    @click="cargar">Reintentar</v-btn></v-alert>
            <v-data-table class="panel-table" :headers="headers" :items="filtrados" :loading="cargando"
                loading-text="Cargando clientes…" :footer-props="{ 'items-per-page-text': 'Clientes por página' }">
                <template v-slot:item.nombre="{ item }">
                    <div class="client-identity">
                        <span class="client-avatar">{{ (item.nombre || '').slice(0, 1)
                        }}{{ (item.apellido || '').slice(0, 1) }}</span>
                        <div>
                            <strong>{{ item.nombre }} {{ item.apellido }}</strong><small>{{ item.email || 'Sin correo registrado' }}</small>
                        </div>
                    </div>
                </template>
                <template v-slot:item.telefono="{ item }"><span class="contact-value">{{ item.telefono || '—'
                        }}</span></template>
                <template v-slot:item.activo="{ item }"><span class="status-badge"
                        :class="{ inactive: !item.activo }"><i />{{ item.activo ? 'Activo' : 'Inactivo'
                        }}</span></template>
                <template v-slot:item.prestamos_sum_saldo="{ item }">
                    <div class="balance-value" :class="{ owed: Number(item.prestamos_sum_saldo) > 0 }">
                        {{ dinero(item.prestamos_sum_saldo)
                        }}<small>{{
                            Number(item.prestamos_sum_saldo) > 0 ? 'Pendiente de pago' : 'Sin saldo pendiente'
                            }}</small>
                    </div>
                </template>
                <template v-slot:item.acciones="{ item }">
                    <div class="row-actions">
                        <v-btn small rounded depressed color="#eef4fc" class="account-button" @click="ver(item)">Ver
                            cuenta<v-icon right small>mdi-arrow-top-right</v-icon></v-btn><v-tooltip bottom><template
                                #activator="{ on, attrs }"><v-btn v-if="$can('clientes.editar')" icon small
                                    color="primary" aria-label="Editar cliente" v-bind="attrs" v-on="on"
                                    @click="editar(item)"><v-icon
                                        size="19">mdi-pencil-outline</v-icon></v-btn></template><span>Editar
                                cliente</span></v-tooltip><v-tooltip bottom><template #activator="{ on, attrs }"><v-btn
                                    v-if="item.activo && $can('ventas.ver')" icon small color="teal"
                                    aria-label="Nueva venta" v-bind="attrs" v-on="on"
                                    :to="{ path: '/modulo-parametrizacion/pos', query: { cliente: item.id } }"><v-icon
                                        size="19">mdi-cart-plus</v-icon></v-btn></template><span>Crear venta en
                                POS</span></v-tooltip>
                    </div>
                </template>
                <template #no-data>
                    <div class="clients-empty">
                        <v-icon size="44" color="blue-grey lighten-2">mdi-account-search-outline</v-icon>
                        <h3>
                            {{
                                buscar || filtro !== 'todos'
                                    ? 'No encontramos coincidencias'
                                    : 'Tu primer cliente empieza aquí'
                            }}
                        </h3>
                        <p>
                            {{
                                buscar || filtro !== 'todos'
                                    ? 'Prueba otro nombre o cambia los filtros.'
                                    : 'Registra un cliente para gestionar sus compras y préstamos.'
                            }}
                        </p>
                        <v-btn v-if="!buscar && filtro === 'todos' && $can('clientes.crear')" text color="primary"
                            @click="editar()">Crear cliente<v-icon right small>mdi-arrow-right</v-icon></v-btn>
                    </div>
                </template>
            </v-data-table>
        </v-card>
        <v-dialog v-model="modal" max-width="650" persistent>
            <ModalClientes v-if="modal" :cliente-seleccionado="seleccionado" @close="modal = false" @saved="guardado" />
        </v-dialog>
        <v-dialog v-model="modalDetalle" max-width="1050" scrollable><v-card class="client-detail-card"><v-card-title>{{
            detalle
                ? detalle.nombre + ' ' + detalle.apellido : 'Historial del cliente'
                    }}<v-spacer /><v-btn icon aria-label="Cerrar"
                        @click="modalDetalle = false"><v-icon>mdi-close</v-icon></v-btn></v-card-title><v-card-text><v-progress-linear
                        v-if="cargandoDetalle" indeterminate /><v-alert v-if="errorDetalle" type="error" text>{{
                            errorDetalle
                        }}<v-btn text @click="ver(seleccionado)">Reintentar</v-btn></v-alert><template v-if="detalle">
                        <p>{{ detalle.identificacion }} · {{ detalle.telefono || 'Sin teléfono' }}</p>
                        <v-alert type="info" text>Saldo pendiente:
                            <strong>{{
                                dinero(deudaPendiente)
                                }}</strong>
                            <v-btn v-if="deudaPendiente > 0 && $can('prestamos.abonar')" small rounded text color="primary"
                                class="ml-2" @click="abrirAbonoDeuda">Abonar a la deuda</v-btn>
                        </v-alert>
                        <div class="d-flex flex-wrap align-center mb-3">
                            <div>
                                <h3>Préstamos y créditos</h3>
                                <p class="section-caption">
                                    Consulta el saldo y registra los abonos de cada préstamo.
                                </p>
                            </div>
                            <v-spacer />
                            <v-btn v-if="deudaPendiente > 0 && $can('prestamos.abonar')" rounded depressed
                                color="success" class="mr-2 mb-2" @click="abrirAbonoTotal">Abonar toda la deuda</v-btn>
                            <v-btn v-if="detalle.activo && $can('prestamos.crear')" rounded depressed
                                color="primary" @click="
                                    prestamoEditar = null
                                modalPrestamo = true
                                    "><v-icon left>mdi-plus</v-icon>Registrar préstamo</v-btn>
                        </div>
                        <v-data-table :headers="prestamoHeaders" :items="detalle.prestamos"
                            no-data-text="Este cliente no tiene préstamos." :items-per-page="5"><template
                                v-slot:item.monto="{ item }">{{ dinero(item.monto) }}</template><template
                                v-slot:item.total_pagar="{ item }">{{
                                    dinero(item.total_pagar)
                                }}</template><template v-slot:item.saldo="{ item }">{{ dinero(item.saldo)
                                }}</template><template v-slot:item.estado="{ item }"><v-chip small outlined :color="item.estado === 'pagado'
                                    ? 'success'
                                    : vencido(item)
                                        ? 'error'
                                        : 'warning'
                                    ">{{ vencido(item) ? 'Vencido' : item.estado }}</v-chip></template><template
                                v-slot:item.acciones="{ item }"><v-btn small text color="primary"
                                    @click="historial = item">Historial</v-btn><v-btn
                                    v-if="item.estado === 'pendiente' && $can('prestamos.editar')" small text
                                    color="primary" @click="
                                        prestamoEditar = item
                                    modalPrestamo = true
                                        "><v-icon left small>mdi-pencil-outline</v-icon>Editar</v-btn><v-btn v-if="
                                            item.estado === 'pendiente' &&
                                            Number(item.saldo) > 0 &&
                                            $can('prestamos.abonar')
                                        " small rounded depressed color="success"
                                    @click="abrirAbono(item)">Abonar</v-btn></template></v-data-table>
                        <h3 class="mt-6 mb-3">Historial de compras</h3>
                        <v-data-table :headers="ventaHeaders" :items="detalle.ventas" :items-per-page="5"
                            no-data-text="No hay compras asociadas.">
                            <template v-slot:item.productos="{ item }">
                                <v-btn small text color="primary" @click="compraDetalle = item">
                                    <v-icon left small>mdi-format-list-bulleted</v-icon>Ver productos
                                    <span v-if="item.detalles && item.detalles.length" class="ml-1">({{ item.detalles.length }})</span>
                                </v-btn>
                            </template>
                            <template
                                v-slot:item.devolucion_pendiente="{ item }">{{
                                    dinero(item.devolucion_pendiente)
                                }}</template><template v-slot:item.total="{ item }">{{ dinero(item.total)
                                }}</template><template v-slot:item.created_at="{ item }">{{
                                    fecha(item.created_at)
                                }}</template>
                        </v-data-table>

                        <v-alert type="primary" text><b>Saldo pendiente real: </b>{{ sumaTotal }}</v-alert>

                    </template>
                </v-card-text></v-card></v-dialog>
        <v-dialog :value="!!compraDetalle" max-width="860" scrollable @input="!$event && (compraDetalle = null)">
            <v-card v-if="compraDetalle" class="purchase-detail-card">
                <v-card-title>
                    <div><div>Productos de la venta</div><small class="purchase-detail-code">{{ compraDetalle.codigo }}</small></div>
                    <v-spacer />
                    <v-btn icon aria-label="Cerrar productos de la venta" @click="compraDetalle = null"><v-icon>mdi-close</v-icon></v-btn>
                </v-card-title>
                <v-divider />
                <v-card-text class="pt-5">
                    <div class="purchase-detail-meta">
                        <div><small>Cliente</small><strong>{{ compraDetalle.cliente_nombre || (detalle && `${detalle.nombre} ${detalle.apellido || ''}`) || 'Sin nombre' }}</strong></div>
                        <div><small>Fecha</small><strong>{{ fecha(compraDetalle.created_at) }}</strong></div>
                        <div><small>Método de pago</small><strong>{{ compraDetalle.metodo_pago }}</strong></div>
                        <div><small>Registrada por</small><strong>{{ [compraDetalle.usuario && compraDetalle.usuario.nombre, compraDetalle.usuario && compraDetalle.usuario.apellido].filter(Boolean).join(' ') || 'Sin usuario registrado' }}</strong></div>
                    </div>
                    <v-alert v-if="compraDetalle.estado !== 'registrada'" type="warning" text dense>Estado de la venta: {{ compraDetalle.estado }}.</v-alert>
                    <v-simple-table v-if="compraDetalle.detalles && compraDetalle.detalles.length">
                        <thead><tr><th>Producto</th><th class="text-right">Cantidad</th><th class="text-right">Precio unitario</th><th class="text-right">Subtotal</th></tr></thead>
                        <tbody>
                            <tr v-for="producto in compraDetalle.detalles" :key="producto.id">
                                <td>{{ producto.producto_nombre || 'Producto sin nombre' }}<small v-if="producto.producto_unidad_medida" class="d-block grey--text">{{ producto.producto_unidad_medida }}</small></td>
                                <td class="text-right">{{ producto.cantidad }}</td>
                                <td class="text-right text-no-wrap">{{ dinero(producto.precio_unitario) }}</td>
                                <td class="text-right text-no-wrap">{{ dinero(producto.subtotal) }}</td>
                            </tr>
                        </tbody>
                    </v-simple-table>
                    <v-alert v-else type="info" text>No hay productos detallados guardados para esta venta.</v-alert>
                    <div class="purchase-detail-totals">
                        <span>Subtotal <b>{{ dinero(compraDetalle.subtotal) }}</b></span>
                        <span v-if="Number(compraDetalle.descuento) > 0">Descuento <b>{{ dinero(compraDetalle.descuento) }}</b></span>
                        <span class="purchase-detail-total">Total de la venta <b>{{ dinero(compraDetalle.total) }}</b></span>
                    </div>
                    <p v-if="compraDetalle.observaciones" class="mt-4 mb-0"><strong>Observaciones:</strong> {{ compraDetalle.observaciones }}</p>
                </v-card-text>
                <v-card-actions class="pa-4"><v-spacer /><v-btn text color="primary" @click="compraDetalle = null">Cerrar</v-btn></v-card-actions>
            </v-card>
        </v-dialog>
        <v-dialog :value="!!historial" max-width="650" @input="!$event && (historial = null)"><v-card
                v-if="historial"><v-card-title>Abonos del préstamo #{{ historial.id }}<v-spacer /><v-btn icon
                        aria-label="Cerrar historial"
                        @click="historial = null"><v-icon>mdi-close</v-icon></v-btn></v-card-title><v-card-text>
                    <p>Cuotas: {{ historial.cuotas }} · Interés registrado: {{ historial.interes }}%</p>
                    <div class="abono-history-summary">
                        <span>Total abonado <b>{{ dinero((historial.abonos || []).reduce((s, a) => s + Math.round(Number(a.monto) * 100), 0) / 100) }}</b></span>
                        <span>Saldo actual <b>{{ dinero(historial.saldo) }}</b></span>
                    </div>
                    <v-list v-if="historial.abonos.length"><v-list-item v-for="a in historial.abonos"
                            :key="a.id"><v-list-item-content><v-list-item-title>{{ dinero(a.monto) }} · {{ a.metodo_pago
                                    }}</v-list-item-title><v-list-item-subtitle>{{ fecha(a.created_at) }} ·
                                    {{ a.observaciones || 'Sin observaciones'
                                    }}</v-list-item-subtitle></v-list-item-content></v-list-item></v-list><v-alert
                        v-else text type="info">Aún no hay abonos.</v-alert>
                </v-card-text></v-card></v-dialog>
        <v-dialog v-model="modalPrestamo" max-width="650" persistent>
            <ModalPrestamo v-if="modalPrestamo && detalle" :cliente="detalle" :prestamo="prestamoEditar"
                @close="modalPrestamo = false" @saved="prestamoGuardado" />
        </v-dialog>
        <v-dialog v-model="modalAbono" max-width="520" persistent><v-card><v-card-title>{{ abonoTotal ? 'Abonar a la deuda del cliente' : 'Registrar abono' }}</v-card-title><v-card-text><v-form ref="abonoForm" @submit.prevent="abonar">
                        <p v-if="abonoTotal && detalle"><b>{{ detalle.nombre }} {{ detalle.apellido }}</b></p>
                        <v-alert v-if="abonoTotal" type="info" text dense>
                            Ingresa el valor recibido. Se aplicará primero a los préstamos más antiguos.
                        </v-alert>
                        <p v-else>Préstamo #{{ prestamo && prestamo.id }} · {{ detalle && detalle.nombre }} {{ detalle && detalle.apellido }}</p>
                        <div class="abono-balance-summary">
                            <div><small>Saldo actual</small><strong>{{ dinero(saldoActualAbono) }}</strong></div>
                            <div><small>Saldo después del abono</small><strong>{{ montoAbonoValido ? dinero(saldoDespuesAbono) : '—' }}</strong></div>
                        </div>
                        <div class="abono-quick-actions">
                            <v-btn small outlined rounded :disabled="abonando" @click="usarPorcentaje(25)">25 %</v-btn>
                            <v-btn small outlined rounded :disabled="abonando" @click="usarPorcentaje(50)">50 %</v-btn>
                            <v-btn small rounded depressed color="primary" :disabled="abonando" @click="usarPorcentaje(100)">Abonar saldo completo</v-btn>
                        </div>
                        <v-alert v-if="errorAbono" type="error" text>{{ errorAbono }}</v-alert><v-text-field
                            v-model="abono.monto" label="Valor del abono" type="number" min="0.01" step="0.01" outlined
                            :disabled="abonando" rounded dense :rules="[validarMontoAbono]" /><v-select v-model="abono.metodo_pago"
                            :items="['efectivo', 'transferencia', 'tarjeta', 'mixto', 'otro']" label="Método de pago"
                            :disabled="abonando" :rules="[(v) => !!v || 'Selecciona un método de pago']" outlined rounded dense /><v-textarea v-model.trim="abono.observaciones"
                            :disabled="abonando" label="Observaciones" outlined rounded rows="2"
                            maxlength="1000" /><v-card-actions><v-spacer /><v-btn text :disabled="abonando"
                                @click="modalAbono = false">Cancelar</v-btn><v-btn type="submit" color="success" rounded
                                depressed :loading="abonando" :disabled="!montoAbonoValido || abonando">Confirmar abono</v-btn></v-card-actions>
                    </v-form></v-card-text></v-card></v-dialog>
    </div>
</template>
<script>
import { generarReferencia } from '~/utils/uuid'
import ModalPrestamo from '~/components/modulo-parametrizacion/clientes/modalPrestamo.vue'
import ModalClientes from '~/components/modulo-parametrizacion/clientes/modalClientes.vue'
export default {
    layout: 'parametrizacion',
    components: { ModalClientes, ModalPrestamo },
    data: () => ({
        clientes: [],
        buscar: '',
        filtro: 'todos',
        cargando: false,
        error: '',
        modal: false,
        seleccionado: {},
        modalDetalle: false,
        detalle: null,
        cargandoDetalle: false,
        errorDetalle: '',
        request: 0,
        historial: null,
        compraDetalle: null,
        modalPrestamo: false,
        prestamoEditar: null,
        modalAbono: false,
        abonoTotal: false,
        prestamo: null,
        abono: {},
        abonando: false,
        errorAbono: '',
        filtros: [
            { text: 'Todos', value: 'todos' },
            { text: 'Activos', value: 'activos' },
            { text: 'Inactivos', value: 'inactivos' },
            { text: 'Con saldo', value: 'saldo' },
        ],
        headers: [
            { text: 'Cliente', value: 'nombre' },
            { text: 'Identificación', value: 'identificacion' },
            { text: 'Teléfono', value: 'telefono' },
            { text: 'Estado', value: 'activo' },
            { text: 'Saldo', value: 'prestamos_sum_saldo' },
            { text: 'Acciones', value: 'acciones', sortable: false },
        ],
        prestamoHeaders: [
            { text: 'N.º', value: 'id' },
            { text: 'Fecha', value: 'fecha_prestamo' },
            { text: 'Capital', value: 'monto' },
            { text: 'Interés %', value: 'interes' },
            { text: 'Total pactado', value: 'total_pagar' },
            { text: 'Saldo', value: 'saldo' },
            { text: 'Vencimiento', value: 'fecha_vencimiento' },
            { text: 'Estado', value: 'estado' },
            { text: 'Acciones', value: 'acciones', sortable: false },
        ],
        ventaHeaders: [
            { text: 'Venta', value: 'codigo' },
            { text: 'Productos', value: 'productos', sortable: false },
            { text: 'Fecha', value: 'created_at' },
            { text: 'Pago', value: 'metodo_pago' },
            { text: 'Estado', value: 'estado' },
            { text: 'Devolución pendiente', value: 'devolucion_pendiente' },
            { text: 'Total', value: 'total' },
        ],
    }),
    computed: {

        prestamosPendientes() {
            return (this.detalle?.prestamos || []).filter((p) => p.estado === 'pendiente' && Number(p.saldo) > 0)
        },
        deudaPendiente() {
            return this.prestamosPendientes.reduce((s, p) => s + Math.round(Number(p.saldo) * 100), 0) / 100
        },
        sumaTotal() {
            return this.dinero(this.deudaPendiente)
        },
        saldoActualAbono() {
            return this.abonoTotal
                ? (this.abono.prestamos || []).reduce((s, p) => s + Math.round(Number(p.monto) * 100), 0) / 100
                : Number(this.prestamo?.saldo || 0)
        },
        saldoDespuesAbono() {
            return Math.max(0, Math.round(this.saldoActualAbono * 100) - Math.round(Number(this.abono.monto || 0) * 100)) / 100
        },
        montoAbonoValido() {
            return this.validarMontoAbono(this.abono.monto) === true
        },
        saldoTotal() {
            return this.clientes.reduce((s, c) => s + Number(c.prestamos_sum_saldo || 0), 0)
        },
        filtrados() {
            const q = String(this.buscar || '').toLowerCase()
            return this.clientes.filter(
                (c) =>
                    [`${c.nombre} ${c.apellido}`, c.identificacion, c.telefono, c.email].some((v) =>
                        String(v || '')
                            .toLowerCase()
                            .includes(q)
                    ) &&
                    (this.filtro === 'todos' ||
                        (this.filtro === 'activos' && c.activo) ||
                        (this.filtro === 'inactivos' && !c.activo) ||
                        (this.filtro === 'saldo' && Number(c.prestamos_sum_saldo) > 0))
            )
        },
    },
    mounted() {
        this.cargar()
    },
    methods: {
        validarMontoAbono(valor) {
            const numero = Number(valor)
            if (!Number.isFinite(numero) || numero <= 0) return 'Ingresa un valor mayor que cero'
            if (!/^\d+(?:\.\d{1,2})?$/.test(String(valor))) return 'Usa un máximo de dos decimales'
            if (Math.round(numero * 100) > Math.round(this.saldoActualAbono * 100)) return 'El valor supera el saldo pendiente'
            return true
        },
        usarPorcentaje(porcentaje) {
            if (this.abonando) return
            const saldo = this.abonoTotal
                ? (this.abono.prestamos || []).reduce((s, p) => s + Math.round(Number(p.monto) * 100), 0) / 100
                : Number(this.prestamo?.saldo || 0)
            const centavos = Math.round(saldo * 100)
            if (centavos <= 0) return
            this.abono.monto = (Math.max(1, Math.round(centavos * porcentaje / 100)) / 100).toFixed(2)
            this.errorAbono = ''
        },
        async prestamoGuardado() {
            this.modalPrestamo = false
            await Promise.all([this.ver(this.seleccionado), this.cargar()])
        },
        dinero(v) {
            return new Intl.NumberFormat('es-CO', {
                style: 'currency',
                currency: 'COP',
                maximumFractionDigits: 2,
            }).format(Number(v || 0))
        },
        fecha(v) {
            return new Date(v).toLocaleString('es-CO')
        },
        vencido(p) {
            return p.estado === 'pendiente' && new Date(p.fecha_vencimiento + 'T23:59:59') < new Date()
        },
        async cargar() {
            this.cargando = true
            this.error = ''
            try {
                this.clientes = (await this.$axios.get('/clientes/listar')).data
            } catch (e) {
                this.error = 'No se pudieron cargar los clientes.'
            } finally {
                this.cargando = false
            }
        },
        editar(c = {}) {
            this.seleccionado = { ...c }
            this.modal = true
        },
        guardado() {
            this.modal = false
            this.cargar()
        },
        async ver(c) {
            this.compraDetalle = null
            const n = ++this.request
            this.seleccionado = c
            this.modalDetalle = true
            this.detalle = null
            this.errorDetalle = ''
            this.cargandoDetalle = true
            try {
                const { data } = await this.$axios.get(`/clientes/${c.id}`)
                if (n === this.request) this.detalle = data
            } catch (e) {
                if (n === this.request) this.errorDetalle = 'No se pudo cargar el historial.'
            } finally {
                if (n === this.request) this.cargandoDetalle = false
            }
        },
        abrirAbonoDeuda() {
            this.abrirAbonoTotal()
            if (this.modalAbono) this.abono.monto = ''
        },
        abrirAbonoTotal() {
            if (!this.prestamosPendientes.length) return
            this.abonoTotal = true
            this.prestamo = null
            this.abono = {
                monto: this.deudaPendiente.toFixed(2),
                metodo_pago: 'efectivo',
                observaciones: '',
                prestamos: this.prestamosPendientes.map((p) => ({
                    id: p.id, monto: p.saldo, referencia: generarReferencia(),
                })),
            }
            this.errorAbono = ''
            this.modalAbono = true
            this.$nextTick(() => this.$refs.abonoForm?.resetValidation())
        },
        abrirAbono(p) {
            this.abonoTotal = false
            this.prestamo = p
            this.abono = {
                monto: '',
                metodo_pago: 'efectivo',
                observaciones: '',
                referencia: generarReferencia(),
            }
            this.errorAbono = ''
            this.modalAbono = true
            this.$nextTick(() => this.$refs.abonoForm?.resetValidation())
        },
        async abonar() {
            if (this.abonando || !this.$refs.abonoForm.validate()) return
            this.abonando = true
            this.errorAbono = ''
            try {
                const respuesta = await this.$axios.post(
                    this.abonoTotal
                        ? `/clientes/${this.detalle.id}/abonos-total`
                        : `/clientes/${this.detalle.id}/prestamos/${this.prestamo.id}/abonos`,
                    this.abono
                )
                this.modalAbono = false
                const pendientes = respuesta?.data?.prestamos?.some((p) => p.estado === 'pendiente' && Number(p.saldo) > 0)
                this.$toast.success(this.abonoTotal
                    ? (pendientes ? 'Abono aplicado a la deuda del cliente.' : 'Toda la deuda quedó pagada.')
                    : 'Abono registrado correctamente.')
                try {
                    await Promise.all([this.ver(this.seleccionado), this.cargar()])
                    if (this.errorDetalle || this.error) this.$toast.warning('El abono ya se guardó. Actualiza la cuenta para ver los saldos.')
                } catch (_) {
                    this.$toast.warning('El abono ya se guardó. Actualiza la cuenta para ver los saldos.')
                }
            } catch (e) {
                this.errorAbono =
                    Object.values(e.response?.data?.errors || {}).flat()[0] ||
                    e.response?.data?.message ||
                    'No se pudo registrar el abono. Puedes reintentar.'
            } finally {
                this.abonando = false
            }
        },
    },
}
</script>
<style scoped>
.purchase-detail-card { border-radius: 18px !important; }
.purchase-detail-code { color: #768897; font-size: 12px; }
.purchase-detail-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; padding: 16px; margin-bottom: 20px; background: #f5f8fa; border-radius: 12px; }
.purchase-detail-meta small, .purchase-detail-meta strong { display: block; }
.purchase-detail-meta small { color: #7b8b98; font-size: 11px; margin-bottom: 4px; }
.purchase-detail-meta strong { color: #284657; font-size: 13px; overflow-wrap: anywhere; }
.purchase-detail-totals { display: flex; flex-direction: column; gap: 8px; margin: 20px 0 0 auto; max-width: 300px; }
.purchase-detail-totals span { display: flex; justify-content: space-between; gap: 24px; color: #6b7e8c; }
.purchase-detail-totals b { color: #254a59; }
.purchase-detail-totals .purchase-detail-total { padding-top: 12px; border-top: 1px solid #e0e8ee; color: #254a59; font-size: 16px; font-weight: 600; }
@media (max-width: 400px) { .purchase-detail-meta { grid-template-columns: 1fr; } }

.abono-balance-summary { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 16px; border: 1px solid #dde8e8; border-radius: 14px; background: #f5f9f8; margin: 12px 0 16px; }
.abono-balance-summary small, .abono-balance-summary strong { display: block; }
.abono-balance-summary small { color: #6a7e88; font-size: 11px; margin-bottom: 4px; }
.abono-balance-summary strong { color: #174d52; font-size: 18px; overflow-wrap: anywhere; }
.abono-quick-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
.abono-history-summary { display: flex; flex-wrap: wrap; gap: 12px 24px; padding: 12px; margin-bottom: 12px; background: #f4f7f9; border-radius: 12px; }
.abono-history-summary span { color: #657987; font-size: 13px; }
.abono-history-summary b { color: #23495a; display: block; font-size: 16px; }

.page-heading,
.panel-card {
    border-radius: 16px !important;
}

.page-heading {
    align-items: center;
    background: #fff;
    border: 1px solid #dfe8f0;
    display: flex;
    gap: 18px;
    justify-content: space-between;
    margin-bottom: 18px;
    padding: 24px;
}

.page-heading span {
    color: #0d7880;
    font-size: 11px;
    font-weight: 950;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.page-heading h2 {
    color: #14325f;
    font-size: 28px;
    font-weight: 950;
    margin: 4px 0;
}

.page-heading p {
    color: #65758d;
    line-height: 1.55;
    margin: 0;
}

.panel-card {
    border-color: #dfe8f0 !important;
    overflow: hidden;
}

.panel-card-title {
    align-items: center;
    gap: 14px;
    padding: 22px 24px;
}

.panel-title-icon {
    align-items: center;
    background: #eef6ff;
    border-radius: 14px;
    display: flex;
    height: 46px;
    justify-content: center;
    width: 46px;
}

.panel-card-title strong {
    color: #243b53;
    display: block;
    font-size: 19px;
}

.panel-card-title p {
    color: #65758d;
    font-size: 13px;
    margin: 2px 0 0;
}

.panel-search {
    max-width: 360px;
}

.panel-table {
    border-top: 1px solid #e6edf5;
}

@media (max-width: 760px) {

    .page-heading,
    .panel-card-title {
        align-items: flex-start;
        flex-direction: column;
    }

    .panel-search {
        max-width: 100%;
        width: 100%;
    }
}

.clients-workspace {
    color: #243b53;
}

.page-heading {
    background: transparent;
    border: 0;
    padding: 8px 0 26px;
    margin: 0;
}

.page-heading .eyebrow {
    color: #0d7880;
    letter-spacing: 1.7px;
    font-size: 10px;
    font-weight: 800;
}

.page-heading h2 {
    font-size: 34px;
    font-weight: 800;
    letter-spacing: -1.2px;
    line-height: 1.25;
    margin: 8px 0;
}

.page-heading .heading-dot {
    color: #0d7880;
    font-size: 34px;
}

.page-heading p {
    font-size: 14px;
}

.client-metrics {
    display: grid;
    grid-template-columns: 1fr 1fr 1.3fr;
    gap: 18px;
    margin-bottom: 26px;
}

.metric-card {
    border: 1px solid #e1e9f1;
    border-radius: 20px;
    background: #fff;
    padding: 22px 24px;
}

.metric-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    font-size: 12px;
    color: #62738b;
    font-weight: 600;
}

.metric-icon {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    border-radius: 13px;
    background: #eef4fc;
}

.metric-icon.teal {
    background: #e9f7f3;
}

.metric-card>strong {
    display: block;
    margin-top: 10px;
    color: #18365e;
    font-size: 30px;
    font-weight: 800;
    letter-spacing: -1px;
    font-variant-numeric: tabular-nums;
}

.metric-card>p {
    margin: 6px 0 0;
    color: #78889a;
    font-size: 12px;
}

.balance-card {
    background: linear-gradient(120deg, #173967, #0b6374);
    border-color: transparent;
}

.balance-card>strong {
    color: white;
    font-size: 28px;
}

.balance-card .metric-top,
.balance-card>p {
    color: #d6e7ee;
}

.balance-card .metric-icon {
    background: rgba(255, 255, 255, 0.12);
}

.directory-card {
    border-radius: 20px !important;
    box-shadow: 0 5px 22px rgba(32, 61, 91, 0.035);
}

.directory-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 24px 26px 18px;
}

.directory-heading h3 {
    color: #203d60;
    font-size: 18px;
    font-weight: 750;
}

.directory-heading p,
.section-caption {
    color: #7a8899;
    font-size: 12px;
    margin: 5px 0 0;
}

.count-pill {
    display: inline-block;
    background: #eef3f8;
    color: #62788f;
    font-size: 11px;
    padding: 3px 9px;
    border-radius: 8px;
    vertical-align: middle;
    margin-left: 8px;
}

.directory-filters {
    display: flex;
    gap: 14px;
    padding: 0 26px 22px;
}

.directory-filters .panel-search {
    max-width: none;
    flex: 1;
}

.status-filter {
    max-width: 220px;
}

.client-identity {
    display: flex;
    gap: 12px;
    align-items: center;
    padding: 14px 0;
    min-width: 190px;
}

.client-avatar {
    width: 38px;
    height: 38px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    background: #edf3fc;
    color: #345d91;
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
}

.client-identity strong {
    font-size: 13px;
    font-weight: 650;
    color: #263e5b;
}

.client-identity small,
.balance-value small {
    display: block;
    margin-top: 4px;
    color: #7a8798;
    font-size: 11px;
    font-weight: 400;
}

.contact-value {
    color: #62748a;
    font-size: 12px;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #edf8f2;
    color: #237455;
    padding: 5px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 650;
}

.status-badge i {
    height: 5px;
    width: 5px;
    border-radius: 50%;
    background: currentColor;
}

.status-badge.inactive {
    background: #f0f2f5;
    color: #748093;
}

.balance-value {
    color: #64758a;
    font-size: 13px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.balance-value.owed {
    color: #99651a;
}

.row-actions {
    display: flex;
    gap: 5px;
    align-items: center;
    white-space: nowrap;
}

.account-button {
    color: #254b7c;
    text-transform: none;
    letter-spacing: 0;
}

.clients-empty {
    padding: 42px 16px;
}

.clients-empty h3 {
    font-size: 17px;
    color: #35516e;
    margin-top: 12px;
}

.clients-empty p {
    color: #78889c;
    font-size: 13px;
    margin: 8px 0;
}

.panel-table ::v-deep thead th {
    background: #f8fafc !important;
    color: #7a889a !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    height: 46px !important;
}

.panel-table ::v-deep tbody tr:hover {
    background: #f8fbff !important;
}

.panel-table ::v-deep tbody td {
    border-bottom-color: #eff3f7 !important;
}

.client-detail-card {
    border-radius: 20px !important;
}

.client-detail-card ::v-deep .v-card__title {
    background: #f4f8fc;
    color: #18365e;
    padding: 20px 24px;
    margin-bottom: 20px;
}

.client-detail-card ::v-deep .v-card__text {
    padding: 0 24px 26px;
}

@media (max-width: 960px) {
    .client-metrics {
        grid-template-columns: 1fr 1fr;
    }

    .balance-card {
        grid-column: 1/-1;
    }

    .metric-card {
        padding: 18px 20px;
    }
}

@media (max-width: 600px) {
    .page-heading h2 {
        font-size: 28px;
    }

    .page-heading {
        gap: 18px;
    }

    .page-heading>.v-btn {
        width: 100%;
    }

    .client-metrics {
        gap: 10px;
    }

    .metric-card {
        padding: 14px;
    }

    .metric-top {
        font-size: 11px;
    }

    .metric-icon {
        width: 32px;
        height: 32px;
    }

    .metric-card>strong {
        font-size: 25px;
    }

    .directory-heading {
        padding: 20px 16px;
    }

    .directory-heading h3 {
        font-size: 16px;
    }

    .directory-filters {
        padding: 0 16px 18px;
        flex-direction: column;
    }

    .status-filter {
        max-width: none;
    }

    .directory-heading>div {
        min-width: 0;
    }
}
</style>
