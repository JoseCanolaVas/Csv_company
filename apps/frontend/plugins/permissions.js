// import { enabledPermission } from '~/config/server-profile'

export default function (_context, inject) {
    const permisosSistema = [
        {label:'Ver inventario',value:'inventario.ver'},
        {label:'Registrar movimientos de inventario',value:'inventario.crear'},
        {label:'Editar préstamos',value:'prestamos.editar'},
        { label: 'Registrar préstamos', value: 'prestamos.crear' },
        { label: 'Revertir ventas y registrar devoluciones', value: 'ventas.revertir' },
        { label: 'Ver panel', value: 'panel.ver' },
        { label: 'Ver productos', value: 'productos.ver' },
        { label: 'Crear productos', value: 'productos.crear' },
        { label: 'Editar productos', value: 'productos.editar' },
        { label: 'Ver categorías', value: 'categorias.ver' },
        { label: 'Crear categorías', value: 'categorias.crear' },
        { label: 'Editar categorías', value: 'categorias.editar' },
        { label: 'Ver marcas', value: 'marcas.ver' },
        { label: 'Crear marcas', value: 'marcas.crear' },
        { label: 'Editar marcas', value: 'marcas.editar' },
        { label: 'Ver bodegas', value: 'bodegas.ver' },
        { label: 'Crear bodegas', value: 'bodegas.crear' },
        { label: 'Editar bodegas', value: 'bodegas.editar' },
        { label: 'Ver ventas', value: 'ventas.ver' },
        { label: 'Registrar ventas POS', value: 'ventas.crear' },
        { label: 'Ver imágenes', value: 'imagenes.ver' },
        { label: 'Crear imágenes', value: 'imagenes.crear' },
        { label: 'Editar imágenes', value: 'imagenes.editar' },
        { label: 'Eliminar imágenes', value: 'imagenes.eliminar' },
        { label: 'Ver usuarios', value: 'usuarios.ver' },
        { label: 'Crear usuarios', value: 'usuarios.crear' },
        { label: 'Editar usuarios', value: 'usuarios.editar' },
        { label: 'Ver roles', value: 'roles.ver' },
        { label: 'Crear roles', value: 'roles.crear' },
        { label: 'Editar roles', value: 'roles.editar' },
        { label: 'Ver permisos', value: 'permisos.ver' },
        { label: 'Crear permisos', value: 'permisos.crear' },
        { label: 'Editar permisos', value: 'permisos.editar' },
        { label: 'Registrar abonos', value: 'prestamos.abonar' },
        { label: 'Ver clientes', value: 'clientes.ver' },
        { label: 'Crear clientes', value: 'clientes.crear' },
        { label: 'Editar clientes', value: 'clientes.editar' },
        { label: 'Eliminar clientes', value: 'clientes.eliminar' },
        { label: 'Administrar sitio público', value: 'administrar-sitio' },
    ]

    const obtenerUsuario = () => {
        if (!process.client) {
            return null
        }

        try {
            return JSON.parse(sessionStorage.getItem('softnova_user') || 'null')
        } catch (error) {
            return null
        }
    }

    const can = (permiso) => {
        // if (!enabledPermission(permiso)) return false
        const usuario = obtenerUsuario()

        if (!usuario) {
            return false
        }

        if (usuario.es_super_admin) {
            return true
        }

        return Array.isArray(usuario.permisos) && usuario.permisos.includes(permiso)
    }

    inject('currentUser', obtenerUsuario)
    inject('can', can)
    inject('permissionsCatalog', permisosSistema)
}
