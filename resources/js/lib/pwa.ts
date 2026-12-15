import { ref } from 'vue';

/**
 * Enregistrement du service worker (production uniquement) et détection des
 * mises à jour : une nouvelle version attend l'accord de l'utilisateur
 * (jamais de rechargement surprise pendant une vente au guichet).
 */
export const updateAvailable = ref(false);
let waiting: ServiceWorker | null = null;
let updateRequested = false;

export function registerServiceWorker(enabled: boolean): void {
    if (!enabled || typeof navigator === 'undefined' || !('serviceWorker' in navigator)) return;

    window.addEventListener('load', () => {
        navigator.serviceWorker
            .register('/sw.js', { scope: '/' })
            .then((registration) => {
                const track = (worker: ServiceWorker | null) => {
                    if (!worker) return;
                    worker.addEventListener('statechange', () => {
                        if (worker.state === 'installed' && navigator.serviceWorker.controller) {
                            waiting = worker;
                            updateAvailable.value = true;
                        }
                    });
                };
                if (registration.waiting && navigator.serviceWorker.controller) {
                    waiting = registration.waiting;
                    updateAvailable.value = true;
                }
                registration.addEventListener('updatefound', () => track(registration.installing));
                // Vérification périodique (terminaux de guichet restant ouverts toute la journée).
                window.setInterval(() => void registration.update(), 60 * 60 * 1000);
            })
            .catch(() => {
                // Le service worker est un confort : l'application fonctionne sans.
            });

        // Rechargement uniquement après une mise à jour acceptée (pas lors de la première installation).
        navigator.serviceWorker.addEventListener('controllerchange', () => {
            if (!updateRequested) return;
            updateRequested = false;
            window.location.reload();
        });
    });
}

export function applyUpdate(): void {
    updateRequested = true;
    waiting?.postMessage('SKIP_WAITING');
}
