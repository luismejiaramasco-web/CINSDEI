# Kit de Diseño Visual (Design Kit) - AgendaSIPNET

Este kit de diseño contiene las especificaciones y componentes para replicar exactamente la identidad visual de este sistema en cualquier otro desarrollo.

---

## 1. Configuración de Tailwind CSS (`tailwind.config.js`)

Si el otro sistema utiliza Tailwind CSS, extiende el archivo de configuración con la paleta de colores oficial y la tipografía base:

```javascript
import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
  theme: {
    extend: {
      fontFamily: {
        // Fuente oficial del sistema
        sans: ['Inter', ...defaultTheme.fontFamily.sans],
      },
      colors: {
        // Paleta de colores oficial
        sipnet: {
          blue: '#0091DA',    // Azul Principal
          green: '#84BD00',   // Verde Secundario / Acentos
          wine: '#6F1132',    // Rojo Vino (Botones alternativos)
          gold: '#C09B57',    // Dorado (Focus y acentos)
          red: '#E30613',     // Rojo Botones Generales / Alertas
          purple: '#A855F7',  // Púrpura Acentos
        }
      },
      backdropBlur: {
        xs: '2px',
      }
    },
  },
  plugins: [],
};
```

---

## 2. Estilos Globales en CSS Puro (`design-variables.css`)

Si el otro sistema no usa Tailwind o deseas definir las variables y clases base en CSS nativo:

```css
/* Importación de la fuente Inter */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap');

:root {
  --font-primary: 'Inter', sans-serif;
  
  /* Colores */
  --color-blue: #0091DA;
  --color-green: #84BD00;
  --color-wine: #6F1132;
  --color-gold: #C09B57;
  --color-red: #E30613;
  
  /* Neutros */
  --bg-slate-50: #f8fafc;
  --border-slate-200: #e2e8f0;
  --text-slate-500: #64748b;
  --text-slate-950: #0f172a;
}

body {
  font-family: var(--font-primary);
  background-color: var(--bg-slate-50);
  color: var(--text-slate-950);
  margin: 0;
}
```

---

## 3. Componentes UI (Estructura HTML + Tailwind)

Usa los siguientes bloques HTML estructurados exactamente con el estilo visual del sistema actual.

### A. Encabezado de Página (Title & Subtitle with Accent Bar)
```html
<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
  <div>
    <h2 class="text-xl sm:text-2xl font-black text-slate-950 tracking-tight flex items-center gap-2 text-left">
      <!-- Barra de acento vertical azul con sombra de resplandor -->
      <div class="w-2 h-8 bg-[#0091DA] rounded-full shadow-[0_0_10px_rgba(0,145,218,0.3)]"></div>
      Título de la Pantalla
    </h2>
    <p class="text-xs font-black text-slate-500 mt-0.5 tracking-wide uppercase text-left">
      Subtítulo descriptivo en mayúsculas compactas
    </p>
  </div>
</div>
```

### B. Tarjeta Contenedora (Card with Top Gradient Line)
```html
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden text-left">
  <!-- Línea degradada superior de 4px de alto -->
  <div class="h-1 w-full bg-gradient-to-r from-[#0091DA] via-slate-700 to-[#0091DA] opacity-80"></div>
  <div class="p-6">
    <h3 class="text-xs font-black text-[#0091DA] uppercase tracking-[0.2em] mb-6 flex items-center gap-2">
      <!-- Icono SVG -->
      Sección de la Tarjeta
    </h3>
    
    <!-- Contenido aquí -->
  </div>
</div>
```

### C. Selector de Estado / Tipo de Persona (Pill Selector)
```html
<div class="flex justify-start mb-8">
  <div class="p-1 rounded-lg bg-slate-100 border border-slate-200 flex gap-1">
    <!-- Opción Activa -->
    <button type="button" class="px-5 py-2 rounded-md font-black text-[10px] uppercase tracking-widest bg-white text-[#0091DA] shadow-sm ring-1 ring-slate-200 transition-all">
      Opción A
    </button>
    <!-- Opción Inactiva -->
    <button type="button" class="px-5 py-2 rounded-md font-black text-[10px] uppercase tracking-widest text-slate-400 hover:text-slate-600 transition-all">
      Opción B
    </button>
  </div>
</div>
```

### D. Campos de Entrada (Inputs & Selects)
```html
<div class="flex flex-col gap-1.5">
  <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest">Etiqueta del Campo *</label>
  <input 
    type="text" 
    placeholder="Ejemplo de texto..." 
    class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-black text-slate-950 focus:ring-2 focus:ring-[#0091DA]/10 focus:border-[#0091DA] transition-all shadow-sm outline-none"
  />
</div>
```

### E. Selector Desplegable (Custom Select)
```html
<div class="flex flex-col gap-1.5">
  <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest">Seleccionar Opción *</label>
  <div class="relative">
    <select class="w-full pl-4 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-black text-slate-950 focus:ring-2 focus:ring-[#0091DA]/10 focus:border-[#0091DA] appearance-none transition-all shadow-sm outline-none">
      <option value="">Selecciona una opción...</option>
      <option value="1">Opción Uno</option>
    </select>
    <div class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-slate-400">
      <!-- Icono de flecha hacia abajo -->
      <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
    </div>
  </div>
</div>
```

### F. Zona de Carga de Archivos (File Upload Area)
```html
<div class="flex flex-col gap-2">
  <label class="block text-[10px] font-black text-[#0091DA] uppercase tracking-widest">Subir Archivo PDF *</label>
  <div class="flex flex-col sm:flex-row gap-4 items-center p-4 bg-[#0091DA]/5 border-2 border-dashed border-[#0091DA]/20 rounded-xl group hover:border-[#0091DA]/40 transition-all">
    <div class="bg-white p-2.5 rounded-lg shadow-sm text-[#0091DA] group-hover:scale-105 transition-transform border border-slate-100">
      <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
    </div>
    <div class="flex-1 w-full text-center sm:text-left">
      <input type="file" accept=".pdf" class="block w-full text-[10px] text-slate-500 file:mr-4 file:py-1.5 file:px-4 file:rounded file:border-0 file:text-[10px] file:font-black file:uppercase file:tracking-widest file:bg-[#0091DA] file:text-white hover:file:bg-slate-900 cursor-pointer" />
      <p class="mt-1 text-[9px] font-black text-slate-400 uppercase tracking-tighter">PDF MÁX: 2MB</p>
    </div>
  </div>
</div>
```

### G. Botones (Buttons)
```html
<div class="flex flex-col sm:flex-row gap-3">
  <!-- Botón Secundario (Descartar / Cancelar) -->
  <button class="px-8 py-3 bg-white border border-slate-200 rounded-lg text-[10px] font-black text-slate-700 uppercase tracking-widest hover:bg-slate-50 transition-all">
    Cancelar
  </button>
  
  <!-- Botón Primario Azul (SipNet) -->
  <button class="px-10 py-3 bg-[#0091DA] text-white rounded-lg text-[10px] font-black uppercase tracking-widest shadow-lg shadow-[#0091DA]/20 hover:bg-[#007cbd] transition-all">
    Guardar Cambios
  </button>
  
  <!-- Botón Alternativo Rojo (CiberWin) -->
  <button class="px-10 py-3 bg-[#E30613] text-white rounded-lg text-[10px] font-black uppercase tracking-widest shadow-lg shadow-[#E30613]/20 hover:bg-[#c20510] transition-all">
    Acción Principal Red
  </button>
</div>
```
