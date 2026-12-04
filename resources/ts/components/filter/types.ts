// Advanced-filter model shared by the editor and the saved-filter API.
// A group's children are joined to their previous sibling by `conjunction`.

export type FieldType = 'text' | 'number' | 'boolean' | 'date';
export type Conjunction = 'and' | 'or';

export interface FilterField {
    name: string;
    label: string;
    type: FieldType;
}

export type Operator =
    | 'eq' | 'ne' | 'gt' | 'gte' | 'lt' | 'lte'
    | 'like' | 'not_like' | 'starts_with' | 'ends_with'
    | 'in' | 'not_in' | 'between' | 'not_between'
    | 'is_null' | 'not_null';

export interface FilterCriterion {
    type: 'criterion';
    id: string;
    conjunction: Conjunction;
    field: string;
    operator: Operator;
    // Shape depends on the operator (see valueKind): scalar, [from, to] or list.
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    value: any;
}

export interface FilterGroup {
    type: 'group';
    id: string;
    conjunction: Conjunction;
    children: FilterNode[];
}

export type FilterNode = FilterGroup | FilterCriterion;

/** Deepest group nesting the API accepts. */
export const MAX_DEPTH = 5;

export const OPERATORS: { value: Operator; label: string }[] = [
    { value: 'eq', label: 'Igual a' },
    { value: 'ne', label: 'Diferente de' },
    { value: 'gt', label: 'Maior que' },
    { value: 'gte', label: 'Maior ou igual a' },
    { value: 'lt', label: 'Menor que' },
    { value: 'lte', label: 'Menor ou igual a' },
    { value: 'like', label: 'Contém' },
    { value: 'not_like', label: 'Não contém' },
    { value: 'starts_with', label: 'Iniciar com' },
    { value: 'ends_with', label: 'Terminar com' },
    { value: 'in', label: 'Em (lista)' },
    { value: 'not_in', label: 'Fora da lista' },
    { value: 'between', label: 'Entre' },
    { value: 'not_between', label: 'Fora do intervalo' },
    { value: 'is_null', label: 'É nulo' },
    { value: 'not_null', label: 'Não é nulo' },
];

const PATTERN: Operator[] = ['like', 'not_like', 'starts_with', 'ends_with'];
const ORDERED: Operator[] = ['gt', 'gte', 'lt', 'lte', 'between', 'not_between', 'in', 'not_in'];

export function operatorsFor(type: FieldType): { value: Operator; label: string }[] {
    const allowed = (op: Operator) => {
        if (type === 'boolean') return ['eq', 'ne', 'is_null', 'not_null'].includes(op);
        if (type === 'number' || type === 'date') return !PATTERN.includes(op);
        return true;
    };
    return OPERATORS.filter((o) => allowed(o.value));
}

/** How many values an operator takes: none, one, a [from, to] pair, or a list. */
export function valueKind(op: Operator): 'none' | 'single' | 'pair' | 'list' {
    if (op === 'is_null' || op === 'not_null') return 'none';
    if (op === 'between' || op === 'not_between') return 'pair';
    if (op === 'in' || op === 'not_in') return 'list';
    return 'single';
}

export function emptyValue(op: Operator, type: FieldType): unknown {
    switch (valueKind(op)) {
        case 'none': return null;
        case 'pair': return ['', ''];
        case 'list': return [];
        default: return type === 'boolean' ? true : '';
    }
}

let counter = 0;
const uid = () => `${Date.now().toString(36)}${(counter++).toString(36)}${Math.random().toString(36).slice(2, 6)}`;

export function newCriterion(field: FilterField | undefined): FilterCriterion {
    return {
        type: 'criterion',
        id: uid(),
        conjunction: 'and',
        field: field?.name ?? '',
        operator: 'eq',
        value: emptyValue('eq', field?.type ?? 'text'),
    };
}

export function newGroup(children: FilterNode[] = []): FilterGroup {
    return { type: 'group', id: uid(), conjunction: 'and', children };
}

export function cloneFilter<T extends FilterNode>(node: T): T {
    return JSON.parse(JSON.stringify(node));
}

const blank = (v: unknown) => v === '' || v === null || v === undefined || (typeof v === 'number' && Number.isNaN(v));

function isComplete(c: FilterCriterion): boolean {
    if (!c.field) return false;
    switch (valueKind(c.operator)) {
        case 'none': return true;
        case 'pair': return Array.isArray(c.value) && c.value.length === 2 && !c.value.some(blank);
        case 'list': return Array.isArray(c.value) && c.value.length > 0;
        default: return !blank(c.value);
    }
}

/** Deep copy without incomplete criteria and empty groups; null when nothing is left. */
export function cleanFilter(group: FilterGroup): FilterGroup | null {
    const children = group.children.flatMap((node): FilterNode[] => {
        if (node.type === 'criterion') return isComplete(node) ? [node] : [];
        const inner = cleanFilter(node);
        return inner ? [inner] : [];
    });
    return children.length ? cloneFilter({ ...group, children }) : null;
}
