import { ref } from 'vue';

const STORAGE_KEY = 'massah.admin.sidebar.collapsed';

function readStored(): boolean {
    if (typeof window === 'undefined') {
        return false;
    }

    try {
        return window.localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        // Storage can be blocked (private mode); the sidebar just starts expanded.
        return false;
    }
}

// WHY: Module-level ref, so the sidebar, header and layout share one state
// without prop drilling, and it survives Inertia page visits (the layout re-mounts).
const collapsed = ref<boolean>(readStored());

export function useSidebarCollapsed() {
    function setCollapsed(value: boolean): void {
        collapsed.value = value;

        try {
            window.localStorage.setItem(STORAGE_KEY, value ? '1' : '0');
        } catch {
            // Ignore: the preference simply will not persist.
        }
    }

    function toggle(): void {
        setCollapsed(!collapsed.value);
    }

    return { collapsed, setCollapsed, toggle };
}
