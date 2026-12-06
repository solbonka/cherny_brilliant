<script setup lang="ts">
import type { Category } from '@/types/categories';
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';

interface Props {
    category: Category;
    sale?: boolean;
}

const props = withDefaults(defineProps<Props>(), { sale: false });
const emit = defineEmits<{ select: [] }>();
const isOpen = ref(false);

const categoryHref = (id: number): string =>
    props.sale ? `/catalog?sale=1&category_id=${id}` : `/catalog?category_id=${id}`;

const toggle = () => {
    isOpen.value = !isOpen.value;
};
</script>

<template>
    <div class="category-item">
        <div class="category-label">
            <Link :href="categoryHref(category.id)" class="category-link" @click="emit('select')">
                {{ category.name }}
            </Link>

            <button
                v-if="category.children?.length"
                type="button"
                class="expand-button"
                :aria-label="`${isOpen ? 'Свернуть' : 'Развернуть'} категорию ${category.name}`"
                :aria-expanded="isOpen"
                @click="toggle"
            >
                <svg class="arrow" :class="{ open: isOpen }" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="currentColor" d="M7 10l5 5 5-5H7z" />
                </svg>
            </button>
        </div>

        <div
            v-if="isOpen && category.children?.length"
            class="category-children"
        >
            <CategoryItem
                v-for="child in category.children"
                :key="child.id"
                :category="child"
                :sale="sale"
                @select="emit('select')"
            />
        </div>
    </div>
</template>

<style scoped>
.category-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    min-height: 40px;
    color: #111111;
}

.category-link {
    flex: 1;
    padding: 8px 20px;
    color: inherit;
    text-decoration: none;
}

.category-link:hover { color: #8b6b35; }

.expand-button {
    display: grid;
    width: 40px;
    height: 40px;
    place-items: center;
    border: 0;
    background: transparent;
    color: inherit;
    cursor: pointer;
}

/* стрелка */
.arrow {
    transition: transform 0.25s ease;
}

/* стрелка вверх при open */
.arrow.open {
    transform: rotate(180deg);
}

.category-children {
    padding-left: 15px;
    margin-top: 3px;
}

@media (max-width: 768px) {
    .category-label {
        font-size: 15px;
        min-height: 56px;
    }

    .category-link {
        padding: 18px 30px;
    }
}
</style>
