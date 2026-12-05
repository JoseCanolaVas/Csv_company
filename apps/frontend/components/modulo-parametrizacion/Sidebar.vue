<template>
    <v-list dense nav class="sidebar-menu" aria-label="Menú de administración">
        <div v-for="grupo in gruposMenu" :key="grupo.title" class="menu-group">
            <div class="menu-group-title">{{ grupo.title }}</div>
            <v-list-item v-for="item in grupo.items" :key="item.route" :to="item.route" router exact
                class="menu-item" :title="item.title">
                <v-list-item-icon>
                    <v-icon>{{ item.icon }}</v-icon>
                </v-list-item-icon>
                <v-list-item-content>
                    <v-list-item-title class="menu-title">{{ item.title }}</v-list-item-title>
                </v-list-item-content>
            </v-list-item>
        </div>
    </v-list>
</template>

<script>
import { modules } from '~/config/server-profile'
export default {
    name: 'Sidebar',

    data() {
        return {
            menu: [
                {
                    title: 'Inicio',
                    icon: 'mdi-view-dashboard-outline',
                    route: '/modulo-parametrizacion',
                    permiso: 'panel.ver',
                },
                {
                    title: 'Productos',
                    icon: 'mdi-package-variant-closed',
                    route: '/modulo-parametrizacion/productos',
                    permiso: 'productos.ver',
                },
                {
                    title: 'Categorías',
                    icon: 'mdi-format-list-bulleted-type',
                    route: '/modulo-parametrizacion/categorias',
                    permiso: 'categorias.ver',
                },
                {
                    title: 'Marcas',
                    icon: 'mdi-tag-multiple-outline',
                    route: '/modulo-parametrizacion/marcas',
                    permiso: 'marcas.ver',
                },
                {
                    title: 'Bodegas',
                    icon: 'mdi-warehouse',
                    route: '/modulo-parametrizacion/bodegas',
                    permiso: 'bodegas.ver',
                },
                {
                    title: 'Clientes',
                    icon: 'mdi-account-multiple-outline',
                    route: '/modulo-parametrizacion/clientes',
                    permiso: 'clientes.ver',
                },
                {
                    title: 'POS',
                    icon: 'mdi-cash-register',
                    route: '/modulo-parametrizacion/pos',
                    permiso: 'ventas.ver',
                },
                {
                    title: 'Ventas',
                    icon: 'mdi-chart-line',
                    route: '/modulo-parametrizacion/ventas',
                    permiso: 'ventas.ver',
                },
                {
                    title: 'Inventario',
                    icon: 'mdi-folder-open',
                    route: '/modulo-parametrizacion/inventario',
                    permiso: 'inventario.ver', // cambiar
                },
                {
                    title: 'Sitio público',
                    icon: 'mdi-palette-outline',
                    route: '/modulo-parametrizacion/sitio-publico',
                    permiso: 'administrar-sitio',
                },
                {
                    title: 'Contenido',
                    icon: 'mdi-image-multiple-outline',
                    route: '/modulo-parametrizacion/imagenes',
                    permiso: 'imagenes.ver',
                },
                {
                    title: 'Usuarios',
                    icon: 'mdi-account-group-outline',
                    route: '/modulo-parametrizacion/usuarios',
                    permiso: 'usuarios.ver',
                },
                {
                    title: 'Roles y permisos',
                    icon: 'mdi-shield-account-outline',
                    route: '/modulo-parametrizacion/roles',
                    permiso: 'roles.ver',
                },

            ],
        }
    },

    computed: {
        gruposMenu() {
            const grupos = [
                { title: 'General', permisos: ['panel.ver'] },
                { title: 'Catálogo e inventario', permisos: ['productos.ver', 'categorias.ver', 'marcas.ver', 'bodegas.ver', 'inventario.ver'] },
                { title: 'Gestión comercial', permisos: ['clientes.ver', 'ventas.ver'] },
                { title: 'Administración', permisos: ['administrar-sitio', 'imagenes.ver', 'usuarios.ver', 'roles.ver'] },
            ]
            return grupos.map((grupo) => ({
                title: grupo.title,
                items: this.menuFiltrado.filter((item) => grupo.permisos.includes(item.permiso)),
            })).filter((grupo) => grupo.items.length)
        },
        menuFiltrado() {
            return this.menu.filter(item => this.$can(item.permiso))
        },
    },
}
</script>

<style scoped>
.sidebar-menu {
    background: transparent;
    padding: 2px 12px 24px;
}
.menu-group + .menu-group {
    margin-top: 19px;
}
.menu-group-title {
    color: #858e99;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 1.35px;
    line-height: 1.4;
    padding: 0 12px 8px;
    text-transform: uppercase;
}
.menu-item {
    border: 1px solid transparent;
    border-radius: 10px;
    margin: 3px 0;
    min-height: 43px;
    padding: 0 11px !important;
    transition: background .18s, box-shadow .18s, border-color .18s;
}
.menu-item:hover {
    background: rgba(255, 255, 255, .72) !important;
    border-color: #dce2e8;
}
.menu-item:focus-visible {
    outline: 2px solid #407888;
    outline-offset: 2px;
}
.menu-item.v-list-item--active {
    background: linear-gradient(110deg, #0f2c61 0%, #155f56 55%, #0c5a4f 100%) !important;
    border-color: transparent;
    box-shadow: 0 5px 12px rgba(15, 55, 74, .16), inset 0 1px 0 rgba(255, 255, 255, .12);
}
.menu-item .v-list-item__icon {
    align-self: center;
    margin: 0 12px 0 0 !important;
    min-width: 21px;
}
.menu-item .v-list-item__content {
    padding: 10px 0;
}
.menu-item .v-icon {
    color: #737f8d;
    font-size: 20px;
}
.menu-title {
    color: #202c3b !important;
    font-size: 13px;
    font-weight: 500;
    line-height: 1.35;
    white-space: normal;
}
.menu-item.v-list-item--active .menu-title,
.menu-item.v-list-item--active .v-icon {
    color: #fff !important;
}
.menu-item.v-list-item--active .menu-title {
    font-weight: 600;
}
::v-deep .v-list-item--active::before,
::v-deep .theme--dark.v-list-item--active::before {
    opacity: 0 !important;
}
@media (prefers-reduced-motion: reduce) {
    .menu-item { transition: none; }
}
</style>
