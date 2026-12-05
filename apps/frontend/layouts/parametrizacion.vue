<template>
  <v-app class="admin-shell">
    <v-navigation-drawer v-model="drawer" app :permanent="$vuetify.breakpoint.mdAndUp"
      :temporary="$vuetify.breakpoint.smAndDown" width="245" class="admin-drawer">
      <div class="drawer-mobile-close d-md-none">
        <v-btn icon color="#334155" aria-label="Cerrar menú" @click="drawer = false">
          <v-icon>mdi-close</v-icon>
        </v-btn>
      </div>

      <div class="drawer-brand">
        <img src="/images/csvCompany.png" alt="CSV Company">
        <span class="drawer-brand-caption">Panel de gestión</span>
      </div>

      <Sidebar />

    </v-navigation-drawer>

    <v-app-bar app color="white" light elevation="1" height="64">
      <v-btn fab small depressed color="primary" class="mr-3 d-md-none" aria-label="Abrir menú de parametrización"
        @click="drawer = true">
        <v-icon>mdi-menu</v-icon>
      </v-btn>

      <div class="topbar-title">
        <span>{{ negocio }}</span>
        <small>Gestión comercial · versión 1.2</small>
      </div>

      <v-spacer />
      <v-btn text small class="mr-3 d-none d-sm-flex" color="#155f56" @click="$refs.bienvenida.abrir()">
        <v-icon left small>mdi-sparkles</v-icon>Versión 1.2
      </v-btn>
      <div class="topbar-user d-none d-sm-flex">
        <v-avatar size="34" color="primary">
          <span>{{ inicialUsuario }}</span>
        </v-avatar>
        <div>
          <strong>{{ nombreUsuario }}</strong>
        </div>
      </div>

<v-btn rounded color="error" small class="ml-2" @click="cerrarSesion">
        <v-icon small>mdi-logout</v-icon>
      </v-btn>
    </v-app-bar>

    <v-main class="admin-main">
      <v-container fluid class="admin-container">
        <Nuxt />
      </v-container>
    </v-main>

    <WelcomeRelease ref="bienvenida" />
    <AppToast />
    <AppPreload />
  </v-app>
</template>

<script>
import { NEGOCIO } from '~/config/release'
import WelcomeRelease from '~/components/WelcomeRelease.vue'
import Sidebar from '~/components/modulo-parametrizacion/Sidebar.vue'
import AppToast from '~/components/AppToast.vue'
import AppPreload from '../components/AppPreload.vue'

export default {
  components: {
    WelcomeRelease,
    Sidebar,
    AppToast,
    AppPreload,
  },

  data() {
    return {
      negocio: NEGOCIO,
      drawer: false,
      usuario: null,
    }
  },

  computed: {
    nombreUsuario() {
      return (this.usuario?.nombre + ' ' + (this.usuario?.apellido || '')) || 'Usuario'
    },

    inicialUsuario() {
      return this.nombreUsuario.trim().charAt(0).toUpperCase() || 'U'
    },
  },

  mounted() {
    this.cargarUsuarioSesion()
  },

  watch: {
    '$vuetify.breakpoint.mdAndUp': {
      immediate: true,
      handler(isDesktop) {
        this.drawer = isDesktop
      },
    },

    $route() {
      if (this.$vuetify.breakpoint.smAndDown) {
        this.drawer = false
      }
    },
  },

  methods: {
    cargarUsuarioSesion() {
      if (!process.client) {
        return
      }

      this.usuario = JSON.parse(sessionStorage.getItem('softnova_user') || null)
    },

    async cerrarSesion() {
      try { await this.$axios.post('/auth/logout') } catch (_) { /* Limpiar también una sesión vencida. */ }
      if (process.client) {
        sessionStorage.removeItem('softnova_token')
        sessionStorage.removeItem('softnova_user')
        if (this.$axios?.defaults?.headers?.common?.Authorization) {
          delete this.$axios.defaults.headers.common.Authorization
        }
      }

      this.$router.push('/login')
    },
  },
}
</script>

<style scoped>
.admin-shell {
  color: #243b53;
}

.admin-drawer {
  background: linear-gradient(180deg, #f2f3f4 0%, #e8eaed 100%) !important;
  border-right: 0 !important;
  box-shadow: 3px 0 12px rgba(25, 28, 33, .04);
  z-index: 210 !important;
}

::v-deep .v-navigation-drawer__border {
  width: 3px !important;
  background: linear-gradient(180deg, #0f2c61 0%, #155f56 42%, #0c5a4f 100%) !important;
  opacity: 1 !important;
}

.drawer-mobile-close {
  display: flex;
  justify-content: flex-end;
  padding: 10px 10px 0;
}

.drawer-brand {
  border-bottom: 1px solid #d9dfe5;
  margin: 0 20px 18px;
  padding: 24px 0 20px;
  text-align: center;
}

.drawer-brand img {
  display: block;
  height: 82px;
  margin: 0 auto;
  object-fit: contain;
  width: 156px;
}

.drawer-brand .drawer-brand-caption {
  color: #84909c;
  display: block;
  font-size: 9px;
  font-weight: 600;
  letter-spacing: 1.8px;
  margin-top: 12px;
  text-transform: uppercase;
}

::v-deep .v-navigation-drawer__content {
  scrollbar-width: thin;
  scrollbar-color: #c6ced6 transparent;
}

.drawer-bottom {
  bottom: 18px;
  left: 18px;
  position: absolute;
  right: 18px;
}

.topbar-title span,
.topbar-title small {
  display: block;
}

.topbar-title span {
  color: #1f2933;
  font-size: 18px;
  font-weight: 700;
}

.topbar-title small {
  color: #6b7280;
  font-size: 12px;
  margin-top: 1px;
}

.topbar-user {
  align-items: center;
  border-right: 1px solid #e2e8f0;
  gap: 10px;
  margin-right: 4px;
  padding-right: 14px;
}

.topbar-user .v-avatar span {
  color: #fff;
  font-size: 13px;
  font-weight: 950;
}

.topbar-user strong,
.topbar-user small {
  display: block;
  line-height: 1.1;
}

.topbar-user strong {
  color: #17365d;
  font-size: 13px;
  font-weight: 900;
  max-width: 150px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.topbar-user small {
  color: #7b8ca3;
  font-size: 11px;
  margin-top: 3px;
}

.admin-main {
  background: #f4f6f8;
}

.admin-container {
  padding: 22px;
}

@media (max-width: 600px) {
  .topbar-title span {
    font-size: 15px;
  }

  .topbar-title small {
    display: none;
  }

  .admin-container {
    padding: 14px;
  }
}
</style>
