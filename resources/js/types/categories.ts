export interface Category {
    id: number;
    name: string;
    is_featured?: boolean;
    children?: Category[]; // вложенные категории
}
