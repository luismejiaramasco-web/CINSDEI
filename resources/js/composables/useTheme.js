import { ref, computed } from 'vue';

const STORAGE_KEY = 'cinsdei_theme'; // 'system' | 'light' | 'dark'
const themeMode = ref('system');
const systemPrefersDark = ref(false);
let initialized = false;

const applyTheme = () => {
    const dark = themeMode.value === 'dark' || (themeMode.value === 'system' && systemPrefersDark.value);
    document.documentElement.classList.toggle('dark', dark);
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) {
        meta.setAttribute('content', dark ? '#0B1120' : '#465FFF');
    }
};

export function initTheme() {
    if (typeof window === 'undefined') return;

    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved === 'light' || saved === 'dark' || saved === 'system') {
            themeMode.value = saved;
        } else {
            themeMode.value = 'system';
        }
    } catch {
        themeMode.value = 'system';
    }

    const mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    systemPrefersDark.value = Boolean(mq?.matches);
    applyTheme();

    if (!initialized) {
        initialized = true;
        if (mq) {
            const onChange = (e) => {
                systemPrefersDark.value = Boolean(e.matches);
                if (themeMode.value === 'system') {
                    applyTheme();
                }
            };
            if (mq.addEventListener) {
                mq.addEventListener('change', onChange);
            } else if (mq.addListener) {
                mq.addListener(onChange);
            }
        }
        window.addEventListener('storage', (e) => {
            if (e.key === STORAGE_KEY) {
                const next = e.newValue;
                themeMode.value = next === 'light' || next === 'dark' || next === 'system' ? next : 'system';
                applyTheme();
            }
        });
    }
}

export function setTheme(mode) {
    if (!['system', 'light', 'dark'].includes(mode)) return;
    themeMode.value = mode;
    try {
        localStorage.setItem(STORAGE_KEY, mode);
    } catch {
        // Ignorar si almacenamiento está bloqueado
    }
    applyTheme();
}

export function cycleTheme() {
    const order = ['system', 'light', 'dark'];
    const next = order[(order.indexOf(themeMode.value) + 1) % order.length];
    setTheme(next);
}

export function useTheme() {
    const isDark = computed(() => themeMode.value === 'dark' || (themeMode.value === 'system' && systemPrefersDark.value));
    const themeLabel = computed(() => {
        if (themeMode.value === 'dark') return 'Tema oscuro (clic para modo sistema)';
        if (themeMode.value === 'light') return 'Tema claro (clic para tema oscuro)';
        return `Tema automático del sistema (${isDark.value ? 'oscuro' : 'claro'})`;
    });

    return {
        themeMode,
        isDark,
        themeLabel,
        setTheme,
        cycleTheme,
    };
}
