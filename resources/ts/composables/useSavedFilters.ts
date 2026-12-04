import { ref } from 'vue';
import axios from 'axios';
import type { FilterGroup } from '../components/filter/types';

export interface SavedFilter {
    id: number;
    name: string;
    definition: FilterGroup;
}

// The current user's saved filters for one resource (e.g. "users").
// Saving under an existing name replaces that filter.
export function useSavedFilters(resource: string) {
    const filters = ref<SavedFilter[]>([]);

    async function load(): Promise<void> {
        const { data } = await axios.get<SavedFilter[]>('/api/filters', { params: { resource } });
        filters.value = data;
    }

    async function save(name: string, definition: FilterGroup): Promise<SavedFilter | undefined> {
        const { data } = await axios.post<SavedFilter>('/api/filters', { resource, name, definition });
        await load();
        return filters.value.find((f) => f.id === data.id);
    }

    async function remove(filter: SavedFilter): Promise<void> {
        await axios.delete(`/api/filters/${filter.id}`);
        await load();
    }

    return { filters, load, save, remove };
}
