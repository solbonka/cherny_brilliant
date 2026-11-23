<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import ordersRoutes from "@/routes/orders";

interface OrderItem {
    id: number;
    title: string;
    price: number;
    old_price: number | null;
    quantity: number;
    image: string;
}

interface Order {
    id: number;
    phone: string;
    status: string;
    total_price: string;
    total_items: number;
    items: OrderItem[];
    created_at: string;
    updated_at: string;
}

interface Props {
    orders: {
        data: Order[];
        links: any[];
        meta: any;
    };
    stats: {
        total: number;
        new: number;
        processing: number;
        completed: number;
        cancelled: number;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Заказы',
        href: ordersRoutes.index().url,
    },
];

const statusColors = {
    new: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300',
    processing: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300',
    completed: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
    cancelled: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300',
};

const statusLabels = {
    new: 'Новый',
    processing: 'В обработке',
    completed: 'Завершен',
    cancelled: 'Отменен',
};

const expandedOrders = ref<Set<number>>(new Set());
const selectedStatus = ref<string>('all');
const searchQuery = ref<string>('');

const filteredOrders = computed(() => {
    let orders = props.orders.data;

    if (selectedStatus.value !== 'all') {
        orders = orders.filter(order => order.status === selectedStatus.value);
    }

    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        orders = orders.filter(order =>
            order.phone.toLowerCase().includes(query) ||
            order.id.toString().includes(query) ||
            order.items.some(item => item.title.toLowerCase().includes(query))
        );
    }

    return orders;
});

const toggleOrderDetails = (orderId: number) => {
    if (expandedOrders.value.has(orderId)) {
        expandedOrders.value.delete(orderId);
    } else {
        expandedOrders.value.add(orderId);
    }
};

const updateStatus = (orderId: number, newStatus: string) => {
    if (confirm('Изменить статус заказа?')) {
        router.put(ordersRoutes.update(orderId).url, {
            status: newStatus
        }, {
            preserveScroll: true
        });
    }
};

const deleteOrder = (orderId: number) => {
    if (confirm('Вы уверены, что хотите удалить этот заказ?')) {
        router.delete(ordersRoutes.destroy(orderId).url, {
            preserveScroll: true
        });
    }
};

const formatPhone = (phone: string) => {
    return `+${phone.slice(0,1)} (${phone.slice(1,4)}) ${phone.slice(4,7)}-${phone.slice(7,9)}-${phone.slice(9)}`;
};

const getStatusColor = (status: string) => {
    return statusColors[status as keyof typeof statusColors] || 'bg-gray-100 text-gray-800';
};

const getStatusLabel = (status: string) => {
    return statusLabels[status as keyof typeof statusLabels] || status;
};

const handleStatusChange = (orderId: number, e: Event) => {
    const target = e.target as HTMLSelectElement;
    if (target.value) {
        updateStatus(orderId, target.value);
    }
};
</script>

<template>
    <Head title="Заказы" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <!-- Статистика -->
            <div class="grid auto-rows-min gap-4 md:grid-cols-5">
                <div class="flex flex-col justify-between rounded-xl border border-sidebar-border/70 bg-card p-6 dark:border-sidebar-border">
                    <div class="text-sm text-muted-foreground">Всего заказов</div>
                    <div class="text-3xl font-bold">{{ props.stats.total }}</div>
                </div>
                <div class="flex flex-col justify-between rounded-xl border border-sidebar-border/70 bg-card p-6 dark:border-sidebar-border">
                    <div class="text-sm text-muted-foreground">Новые</div>
                    <div class="text-3xl font-bold text-blue-600 dark:text-blue-400">{{ props.stats.new }}</div>
                </div>
                <div class="flex flex-col justify-between rounded-xl border border-sidebar-border/70 bg-card p-6 dark:border-sidebar-border">
                    <div class="text-sm text-muted-foreground">В обработке</div>
                    <div class="text-3xl font-bold text-yellow-600 dark:text-yellow-400">{{ props.stats.processing }}</div>
                </div>
                <div class="flex flex-col justify-between rounded-xl border border-sidebar-border/70 bg-card p-6 dark:border-sidebar-border">
                    <div class="text-sm text-muted-foreground">Завершено</div>
                    <div class="text-3xl font-bold text-green-600 dark:text-green-400">{{ props.stats.completed }}</div>
                </div>
                <div class="flex flex-col justify-between rounded-xl border border-sidebar-border/70 bg-card p-6 dark:border-sidebar-border">
                    <div class="text-sm text-muted-foreground">Отменено</div>
                    <div class="text-3xl font-bold text-red-600 dark:text-red-400">{{ props.stats.cancelled }}</div>
                </div>
            </div>

            <!-- Основной контент -->
            <div class="flex flex-1 flex-col rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border">
                <!-- Панель инструментов -->
                <div class="flex flex-col gap-4 border-b p-4 md:flex-row md:items-center md:justify-between">
                    <div class="flex items-center gap-2">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Поиск по телефону, ID или товарам..."
                            class="w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary md:w-64"
                        />
                        <select
                            v-model="selectedStatus"
                            class="rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                        >
                            <option value="all">Все статусы</option>
                            <option value="new">Новые</option>
                            <option value="processing">В обработке</option>
                            <option value="completed">Завершены</option>
                            <option value="cancelled">Отменены</option>
                        </select>
                    </div>
                    <div class="text-sm text-muted-foreground">
                        Показано: {{ filteredOrders.length }} из {{ props.stats.total }}
                    </div>
                </div>

                <!-- Таблица заказов -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="border-b bg-muted/50">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-medium">ID</th>
                            <th class="px-4 py-3 text-left text-sm font-medium">Телефон</th>
                            <th class="px-4 py-3 text-left text-sm font-medium">Статус</th>
                            <th class="px-4 py-3 text-left text-sm font-medium">Товары</th>
                            <th class="px-4 py-3 text-left text-sm font-medium">Сумма</th>
                            <th class="px-4 py-3 text-left text-sm font-medium">Дата</th>
                            <th class="px-4 py-3 text-left text-sm font-medium">Действия</th>
                        </tr>
                        </thead>
                        <tbody>
                        <template v-for="order in filteredOrders" :key="order.id">
                            <!-- Строка заказа -->
                            <tr class="border-b hover:bg-muted/30">
                                <td class="px-4 py-3 text-sm font-medium">
                                    #{{ order.id }}
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    {{ formatPhone(order.phone) }}
                                </td>
                                <td class="px-4 py-3 text-sm">
                                        <span :class="['inline-flex rounded-full px-3 py-1 text-xs font-semibold', getStatusColor(order.status)]">
                                            {{ getStatusLabel(order.status) }}
                                        </span>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="flex items-center gap-2">
                                        <span>{{ order.total_items }} шт.</span>
                                        <button
                                            @click="toggleOrderDetails(order.id)"
                                            class="text-primary hover:underline"
                                        >
                                            {{ expandedOrders.has(order.id) ? 'Скрыть' : 'Показать' }}
                                        </button>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm font-semibold">
                                    {{ order.total_price }} ₽
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground">
                                    {{ order.created_at }}
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <div class="flex gap-2">
                                        <select
                                            :value="order.status"
                                            @change="handleStatusChange(order.id, $event)"
                                            class="rounded-lg border px-2 py-1 text-xs focus:outline-none focus:ring-1 focus:ring-primary"
                                        >
                                            <option value="new">Новый</option>
                                            <option value="processing">В обработке</option>
                                            <option value="completed">Завершен</option>
                                            <option value="cancelled">Отменен</option>
                                        </select>
                                        <button
                                            @click="deleteOrder(order.id)"
                                            class="rounded-lg px-3 py-1 text-xs text-destructive hover:bg-destructive/10"
                                        >
                                            Удалить
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Детали заказа (развернутый вид) -->
                            <tr
                                v-if="expandedOrders.has(order.id)"
                                :key="'details-' + order.id"
                                class="bg-muted/20"
                            >
                                <td colspan="7" class="px-4 py-4">
                                    <div class="rounded-lg border bg-background p-4">
                                        <h4 class="mb-3 text-sm font-semibold">Детали заказа #{{ order.id }}</h4>
                                        <div class="grid gap-4 md:grid-cols-2">
                                            <div>
                                                <h5 class="mb-2 text-sm font-medium">Товары:</h5>
                                                <div class="space-y-2">
                                                    <div
                                                        v-for="item in order.items"
                                                        :key="item.id"
                                                        class="flex items-start gap-3 rounded-lg border p-3"
                                                    >
                                                        <img
                                                            :src="item.image"
                                                            :alt="item.title"
                                                            class="h-16 w-16 rounded-lg object-cover"
                                                        />
                                                        <div class="flex-1">
                                                            <div class="font-medium">{{ item.title }}</div>
                                                            <div class="mt-1 flex items-center gap-2 text-sm">
                                                                <span class="font-semibold">{{ (item.price * item.quantity).toLocaleString('ru-RU') }} ₽</span>
                                                                <span class="text-muted-foreground">{{ item.price.toLocaleString('ru-RU') }} ₽ × {{ item.quantity }} шт.</span>
                                                                <span
                                                                    v-if="item.old_price"
                                                                    class="text-sm text-muted-foreground line-through"
                                                                >
                                                                        {{ item.old_price.toLocaleString('ru-RU') }} ₽
                                                                    </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <h5 class="mb-2 text-sm font-medium">Информация:</h5>
                                                <div class="space-y-2 text-sm">
                                                    <div class="flex justify-between">
                                                        <span class="text-muted-foreground">ID заказа:</span>
                                                        <span class="font-medium">#{{ order.id }}</span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-muted-foreground">Телефон:</span>
                                                        <span class="font-medium">{{ formatPhone(order.phone) }}</span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-muted-foreground">Статус:</span>
                                                        <span :class="['font-medium', getStatusColor(order.status)]">
                                                                {{ getStatusLabel(order.status) }}
                                                            </span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-muted-foreground">Товаров:</span>
                                                        <span class="font-medium">{{ order.total_items }} шт.</span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-muted-foreground">Сумма:</span>
                                                        <span class="font-bold">{{ order.total_price }} ₽</span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-muted-foreground">Создан:</span>
                                                        <span class="font-medium">{{ order.created_at }}</span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-muted-foreground">Обновлен:</span>
                                                        <span class="font-medium">{{ order.updated_at }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <tr v-if="filteredOrders.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-muted-foreground">
                                Заказы не найдены
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Пагинация -->
                <div v-if="props.orders.links.length > 3" class="flex items-center justify-between border-t px-4 py-3">
                    <div class="text-sm text-muted-foreground">
                        Страница {{ props.orders.meta.current_page }} из {{ props.orders.meta.last_page }}
                    </div>
                    <div class="flex gap-1">
                        <a
                            v-for="(link, index) in props.orders.links"
                            :key="index"
                            :href="link.url || '#'"
                            :class="[
                                'rounded-lg px-3 py-1 text-sm',
                                link.active
                                    ? 'bg-primary text-primary-foreground'
                                    : 'hover:bg-muted'
                            ]"
                        >
                            <span v-html="link.label"></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Добавьте скролл для маленьких экранов */
@media (max-width: 768px) {
    .overflow-x-auto {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
}
</style>
