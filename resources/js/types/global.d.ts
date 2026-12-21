import type { Auth } from '@/types/auth';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            flash?: {
                success?: string;
                error?: string;
                info?: string;
                warning?: string;
            };
            koordinator_periode?: {
                selected: number | 'all' | null;
                selected_label: string;
                is_all: boolean;
                is_system_active: boolean;
                system_active_id: number | null;
                options: Array<{
                    id: number;
                    tahun_ajaran: string;
                    semester: string;
                    is_active: boolean;
                    label: string;
                }>;
            } | null;
            notifications?: {
                unread_count: number;
                items: Array<{
                    id: string;
                    category: string;
                    title: string;
                    message: string;
                    nomor_surat: string | null;
                    url: string | null;
                    is_read: boolean;
                    created_at_human: string;
                }>;
            };
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
