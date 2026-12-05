<template>
  <v-dialog v-model="abierto" max-width="480" persistent content-class="welcome-release-dialog">
    <v-card class="welcome-card">
      <div class="welcome-accent"></div>
      <v-btn icon class="welcome-close" aria-label="Cerrar bienvenida" @click="cerrar"><v-icon size="20">mdi-close</v-icon></v-btn>
      <div class="welcome-content">
        <img src="/images/csvCompany.png" alt="CSV Company" class="welcome-logo">
        <div class="welcome-update"><span></span>Actualizamos a una nueva versión</div>
        <h2>Bienvenido a<br><strong>{{ negocio }}</strong></h2>
        <p class="welcome-greeting">{{ saludo }}</p>
        <p class="welcome-copy">Tu espacio de trabajo está listo.</p>
        <v-btn block rounded depressed large class="welcome-start" @click="cerrar">Continuar</v-btn>
      </div>
    </v-card>
  </v-dialog>
</template>
<script>
import { VERSION, NEGOCIO } from '~/config/release'
export default {
  data: () => ({
    abierto: false, usuario: null, version: VERSION, negocio: NEGOCIO,
  }),
  computed: {
    saludo() { return this.usuario?.nombre ? `Hola, ${this.usuario.nombre}.` : 'Qué bueno tenerte aquí.' },
    clave() { return `csv_release_${VERSION}_${this.usuario?.id || this.usuario?.email || 'usuario'}` },
  },
  mounted() {
    try {
      this.usuario = JSON.parse(sessionStorage.getItem('softnova_user') || 'null')
      if (!this.usuario || sessionStorage.getItem('csv_welcome_pending') !== '1') return
      sessionStorage.removeItem('csv_welcome_pending')
      this.abierto = localStorage.getItem(this.clave) !== 'visto'
    } catch (_) { this.abierto = !!this.usuario }
  },
  methods: {
    abrir() { this.abierto = true },
    cerrar() {
      try { localStorage.setItem(this.clave, 'visto') } catch (_) { /* Storage can be unavailable in private browsing. */ }
      this.abierto = false
    },
  },
}
</script>
<style scoped>
.welcome-card { position: relative; border-radius: 24px !important; overflow: hidden; background: #fff; }
.welcome-accent { height: 5px; background: linear-gradient(100deg, #0f2c61, #155f56); }
.welcome-close { position: absolute; top: 14px; right: 14px; color: #7c8794; }
.welcome-content { padding: 38px 38px 34px; text-align: center; }
.welcome-logo { width: 112px; height: 64px; object-fit: contain; display: block; margin: 0 auto 26px; }
.welcome-update { display: inline-flex; align-items: center; gap: 8px; border: 1px solid #e1ece8; border-radius: 30px; padding: 7px 12px; color: #476d64; background: #f6faf8; font-size: 11px; font-weight: 500; margin-bottom: 22px; }
.welcome-update span { width: 5px; height: 5px; background: #458b79; border-radius: 50%; }
.welcome-content h2 { font-size: 26px; font-weight: 400; color: #617181; line-height: 1.4; margin: 0 0 18px; letter-spacing: -.6px; }
.welcome-content h2 strong { color: #18374e; font-size: 34px; font-weight: 750; overflow-wrap: anywhere; }
.welcome-greeting { color: #344c5e; font-size: 15px; font-weight: 600; margin: 0 0 6px; }
.welcome-copy { color: #83909d; font-size: 13px; line-height: 1.7; margin-bottom: 28px; }
.welcome-start { height: 48px !important; background: linear-gradient(110deg, #0f2c61, #155f56) !important; color: #fff !important; text-transform: none; letter-spacing: .2px; font-weight: 600; }
@media (max-width: 400px) { .welcome-content { padding: 32px 22px 26px; } .welcome-content h2 strong { font-size: 29px; } .welcome-update { font-size: 10px; } }
</style>
