import { ref } from 'vue';
import { Notify } from 'quasar';
import { isAxiosError } from 'axios';

// Wraps a form action: tracks loading, exposes Laravel 422 validation errors
// per field, and turns throttling (429) into a notification.
export function useSubmit(action: () => Promise<void>) {
    const errors = ref<Record<string, string[]>>({});
    const loading = ref(false);

    async function submit(): Promise<void> {
        loading.value = true;
        errors.value = {};
        try {
            await action();
        } catch (e) {
            if (!isAxiosError(e)) throw e;
            if (e.response?.status === 422) errors.value = e.response.data.errors;
            else if (e.response?.status === 429) {
                Notify.create({ type: 'negative', message: 'Muitas tentativas. Aguarde um minuto.' });
            } else throw e;
        } finally {
            loading.value = false;
        }
    }

    return { errors, loading, submit };
}
