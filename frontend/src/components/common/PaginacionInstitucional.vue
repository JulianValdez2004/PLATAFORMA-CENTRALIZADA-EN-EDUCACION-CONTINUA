<script setup>
import { computed } from 'vue'

const props = defineProps({
  paginaActual: {
    type: Number,
    required: true,
    default: 1,
  },
  totalElementos: {
    type: Number,
    required: true,
    default: 0,
  },
  porPagina: {
    type: Number,
    default: 10,
  },
  etiqueta: {
    type: String,
    default: 'registros',
  },
  opcionesPorPagina: {
    type: Array,
    default: () => [5, 10, 20, 50],
  },
  mostrarSelectorPorPagina: {
    type: Boolean,
    default: true,
  },
})

const emit = defineEmits(['update:paginaActual', 'update:porPagina', 'cambiarPagina'])

const totalPaginas = computed(() => {
  return Math.ceil(props.totalElementos / props.porPagina) || 1
})

const indiceInicio = computed(() => {
  if (props.totalElementos === 0) return 0
  return (props.paginaActual - 1) * props.porPagina + 1
})

const indiceFin = computed(() => {
  return Math.min(props.paginaActual * props.porPagina, props.totalElementos)
})

function irAPagina(pagina) {
  if (pagina < 1 || pagina > totalPaginas.value || pagina === props.paginaActual) return
  emit('update:paginaActual', pagina)
  emit('cambiarPagina', pagina)
}

function cambiarPorPagina(e) {
  const nuevoValor = Number(e.target.value)
  emit('update:porPagina', nuevoValor)
  emit('update:paginaActual', 1)
}

// Calcular rango de botones de páginas a mostrar con elipses
const paginasVisibles = computed(() => {
  const total = totalPaginas.value
  const actual = props.paginaActual
  const delta = 1 // mostrar 1 página a cada lado de la actual

  if (total <= 7) {
    return Array.from({ length: total }, (_, i) => i + 1)
  }

  const paginas = []
  const izquierda = Math.max(2, actual - delta)
  const derecha = Math.min(total - 1, actual + delta)

  paginas.push(1)

  if (izquierda > 2) {
    paginas.push('...')
  }

  for (let i = izquierda; i <= derecha; i++) {
    paginas.push(i)
  }

  if (derecha < total - 1) {
    paginas.push('...')
  }

  paginas.push(total)
  return paginas
})
</script>

<template>
  <div
    v-if="totalElementos > 0"
    class="paginacion-institucional-container"
    role="navigation"
    aria-label="Paginación de resultados"
  >
    <!-- Resumen y Contador a la izquierda -->
    <div class="paginacion-resumen">
      <span class="resumen-texto">
        Mostrando <strong class="num-resaltado">{{ indiceInicio }}-{{ indiceFin }}</strong> de
        <strong class="num-resaltado">{{ totalElementos }}</strong> {{ etiqueta }}
      </span>

      <!-- Selector de cantidad por página -->
      <div v-if="mostrarSelectorPorPagina" class="selector-por-pagina-wrap">
        <label class="selector-label">Por pág:</label>
        <select
          :value="porPagina"
          class="selector-por-pagina-select"
          title="Cantidad de elementos por página"
          @change="cambiarPorPagina"
        >
          <option v-for="opt in opcionesPorPagina" :key="opt" :value="opt">
            {{ opt }}
          </option>
        </select>
      </div>
    </div>

    <!-- Botones y Controles de Navegación a la derecha -->
    <div class="paginacion-controles">
      <!-- Botón Primera Página -->
      <button
        type="button"
        class="btn-nav-pag btn-primero"
        :disabled="paginaActual <= 1"
        title="Primera página"
        aria-label="Primera página"
        @click="irAPagina(1)"
      >
        <svg class="icon-nav-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polyline points="11 17 6 12 11 7" />
          <polyline points="18 17 13 12 18 7" />
        </svg>
      </button>

      <!-- Botón Anterior -->
      <button
        type="button"
        class="btn-nav-pag btn-anterior"
        :disabled="paginaActual <= 1"
        title="Página anterior"
        aria-label="Página anterior"
        @click="irAPagina(paginaActual - 1)"
      >
        <svg class="icon-nav-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polyline points="15 18 9 12 15 6" />
        </svg>
        <span class="btn-nav-label">Anterior</span>
      </button>

      <!-- Números de Página -->
      <div class="paginas-numeros-lista">
        <template v-for="(item, idx) in paginasVisibles" :key="idx">
          <span v-if="item === '...'" class="pagina-elipsis" aria-hidden="true">…</span>
          <button
            v-else
            type="button"
            class="btn-num-pag"
            :class="{ 'activa': item === paginaActual }"
            :aria-current="item === paginaActual ? 'page' : undefined"
            @click="irAPagina(item)"
          >
            {{ item }}
          </button>
        </template>
      </div>

      <!-- Botón Siguiente -->
      <button
        type="button"
        class="btn-nav-pag btn-siguiente"
        :disabled="paginaActual >= totalPaginas"
        title="Página siguiente"
        aria-label="Página siguiente"
        @click="irAPagina(paginaActual + 1)"
      >
        <span class="btn-nav-label">Siguiente</span>
        <svg class="icon-nav-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polyline points="9 18 15 12 9 6" />
        </svg>
      </button>

      <!-- Botón Última Página -->
      <button
        type="button"
        class="btn-nav-pag btn-ultimo"
        :disabled="paginaActual >= totalPaginas"
        title="Última página"
        aria-label="Última página"
        @click="irAPagina(totalPaginas)"
      >
        <svg class="icon-nav-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polyline points="13 17 18 12 13 7" />
          <polyline points="6 17 11 12 6 7" />
        </svg>
      </button>
    </div>
  </div>
</template>

<style scoped>
.paginacion-institucional-container {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 14px 20px;
  background: #FFFFFF;
  border-top: 1px solid #E2E8F0;
  border-bottom-left-radius: 12px;
  border-bottom-right-radius: 12px;
  flex-wrap: wrap;
}

.paginacion-resumen {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}

.resumen-texto {
  font-size: 12.5px;
  color: #64748B;
  font-weight: 500;
}

.num-resaltado {
  color: #0F172A;
  font-weight: 700;
}

.selector-por-pagina-wrap {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.selector-label {
  font-size: 12px;
  color: #64748B;
  font-weight: 500;
}

.selector-por-pagina-select {
  height: 28px;
  padding: 0 8px;
  border: 1px solid #CBD5E1;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
  color: #1E293B;
  background: #FFFFFF;
  outline: none;
  cursor: pointer;
  transition: border-color 0.15s ease;
}

.selector-por-pagina-select:focus,
.selector-por-pagina-select:hover {
  border-color: #C20E1A;
}

.paginacion-controles {
  display: flex;
  align-items: center;
  gap: 6px;
}

.btn-nav-pag {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  height: 32px;
  padding: 0 10px;
  border: 1px solid #E2E8F0;
  border-radius: 6px;
  background: #FFFFFF;
  color: #475569;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
  user-select: none;
}

.btn-nav-pag:hover:not(:disabled) {
  background: #F8FAFC;
  border-color: #CBD5E1;
  color: #0F172A;
}

.btn-nav-pag:disabled {
  opacity: 0.45;
  cursor: not-allowed;
  background: #F8FAFC;
  border-color: #E2E8F0;
}

.icon-nav-svg {
  width: 14px;
  height: 14px;
}

.btn-primero,
.btn-ultimo {
  padding: 0 8px;
}

.paginas-numeros-lista {
  display: flex;
  align-items: center;
  gap: 4px;
}

.btn-num-pag {
  min-width: 32px;
  height: 32px;
  padding: 0 6px;
  border: 1px solid #E2E8F0;
  border-radius: 6px;
  background: #FFFFFF;
  color: #334155;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s ease;
}

.btn-num-pag:hover:not(.activa) {
  background: #F1F5F9;
  border-color: #CBD5E1;
  color: #0F172A;
}

.btn-num-pag.activa {
  background: #C20E1A;
  border-color: #C20E1A;
  color: #FFFFFF;
  font-weight: 700;
  box-shadow: 0 1px 3px rgba(194, 14, 26, 0.25);
}

.pagina-elipsis {
  padding: 0 4px;
  color: #94A3B8;
  font-size: 12px;
  user-select: none;
}

@media (max-width: 640px) {
  .paginacion-institucional-container {
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
  }

  .paginacion-resumen {
    justify-content: space-between;
  }

  .paginacion-controles {
    justify-content: center;
    flex-wrap: wrap;
  }

  .btn-nav-label {
    display: none;
  }
}
</style>
