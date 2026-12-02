<script setup>
import VetFlowLogo from '../common/VetFlowLogo.vue'
</script>

<template>
  <header class="header">
    <div class="header-container">

      <!-- Logo -->
      <a href="#" class="brand" aria-label="VetFlow - Início">
        <VetFlowLogo :size="44" />
      </a>

      <!-- Menu -->
      <nav class="nav-menu" aria-label="Navegação principal">
        <a href="#como-funciona">Como funciona</a>
        <a href="#veterinarios">Para veterinários</a>
        <a href="#duvidas">Dúvidas</a>
        <a href="#contato">Contato</a>
      </nav>

      <!-- Login -->
      <router-link to="/login" class="login-button">
        Entrar
      </router-link>

    </div>
  </header>
</template>

<style scoped>
.header {
  width: 100%;
  background: #ffffff;
  border-bottom: 1px solid #eef2f1;
}

.header-container {
  max-width: 1200px;
  height: 72px;
  margin: 0 auto;
  padding: 0 24px;

  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.brand {
  display: inline-flex;
  align-items: center;
  flex-shrink: 0;
}

.nav-menu {
  display: flex;
  align-items: center;
  gap: 38px;
}

.nav-menu a {
  color: #536b84;
  font-size: 14px;
  text-decoration: none;
  transition: 0.2s;
}

.nav-menu a:hover {
  color: #009b72;
}

.login-button {
  min-width: 105px;
  padding: 11px 24px;
  box-sizing: border-box;

  border: 1px solid #009b72;
  border-radius: 9px;

  color: #008f69;
  font-size: 14px;
  font-weight: 600;
  text-align: center;
  text-decoration: none;
  white-space: nowrap;

  transition: 0.2s;
}

.login-button:hover {
  background: #009b72;
  color: #ffffff;
}

/* TABLETS E CELULARES */
@media (max-width: 760px) {
  .header-container {
    height: auto;
    min-height: 72px;
    padding: 12px 16px;

    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
    gap: 12px;
  }

  .brand {
    min-width: 0;
    max-width: 100%;
  }

  .login-button {
    justify-self: end;
    min-width: 0;
    padding: 10px 16px;
  }

  .nav-menu {
    grid-column: 1 / -1;

    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;

    min-width: 0;
    gap: 8px 16px;
  }

  .nav-menu a {
    font-size: 13px;
    padding: 5px 0;
    white-space: nowrap;
  }
}

@media (max-width: 360px) {
  .header-container {
    padding: 12px;
  }

  .nav-menu {
    gap: 6px 12px;
  }
}
</style>
