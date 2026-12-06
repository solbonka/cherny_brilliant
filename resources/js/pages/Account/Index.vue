<script setup lang="ts">
import DefaultLayout from '@/pages/main/DefaultLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';

interface Customer {
    name: string;
    email: string;
    phone: string | null;
}

interface Address {
    id: number;
    label: string;
    recipient_name: string;
    phone: string;
    city: string;
    street: string;
    house: string;
    apartment: string | null;
    postal_code: string | null;
    comment: string | null;
    is_default: boolean;
}

interface OrderItem {
    title: string;
    variant_name?: string | null;
    quantity: number;
    price: number;
}

interface Order {
    id: number;
    status: string;
    total_price: number;
    total_items: number;
    items: OrderItem[];
    created_at: string;
    delivery_address: Record<string, string> | null;
}

const props = defineProps<{
    customer: Customer;
    addressesEnabled: boolean;
    addresses: Address[];
    orders: Order[];
    favoriteProductIds: number[];
    status?: string | null;
}>();

const newAddress = () => ({
    label: 'Дом',
    recipient_name: props.customer.name,
    phone: props.customer.phone ?? '',
    city: 'Улан-Удэ',
    street: '',
    house: '',
    apartment: '',
    postal_code: '',
    comment: '',
    is_default: props.addresses.length === 0,
});
const profile = useForm({ ...props.customer });
const addressForm = useForm(newAddress());
let editingAddressId: number | null = null;

const saveProfile = () => profile.put('/account/profile', { preserveScroll: true });

const resetAddressForm = () => {
    editingAddressId = null;
    addressForm.defaults(newAddress());
    addressForm.reset();
};

const saveAddress = () => {
    if (editingAddressId) {
        addressForm.put(`/account/addresses/${editingAddressId}`, { preserveScroll: true, onSuccess: resetAddressForm });
    } else {
        addressForm.post('/account/addresses', { preserveScroll: true, onSuccess: resetAddressForm });
    }
};

const editAddress = (address: Address) => {
    editingAddressId = address.id;
    addressForm.defaults({ ...address, apartment: address.apartment ?? '', postal_code: address.postal_code ?? '', comment: address.comment ?? '' });
    addressForm.reset();
    document.getElementById('address-form')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
};

const deleteAddress = (address: Address) => {
    if (window.confirm(`Удалить адрес «${address.label}»?`)) {
        router.delete(`/account/addresses/${address.id}`, { preserveScroll: true });
    }
};

const logout = () => router.post('/logout');
const formatPrice = (value: number) => `${new Intl.NumberFormat('ru-RU').format(value)} ₽`;
const formatDate = (value: string) => new Intl.DateTimeFormat('ru-RU', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
const statusLabels: Record<string, string> = { new: 'Новый', processing: 'В обработке', confirmed: 'Подтверждён', cancelled: 'Отменён' };
const statusLabel = (status: string) => statusLabels[status] ?? status;
</script>

<template>
    <DefaultLayout>
        <Head title="Личный кабинет — Чёрный бриллиант" />
        <section class="account-page">
            <div class="account-container">
                <header class="account-heading">
                    <div><span class="eyebrow">ЧЁРНЫЙ БРИЛЛИАНТ</span><h1>Личный кабинет</h1></div>
                    <button class="logout-button" type="button" @click="logout">Выйти</button>
                </header>

                <p v-if="status" class="status-message">{{ status }}</p>

                <section class="account-section">
                    <h2>Мои данные</h2>
                    <form class="profile-grid" @submit.prevent="saveProfile">
                        <label>Имя<input v-model="profile.name" required autocomplete="name" /><small v-if="profile.errors.name">{{ profile.errors.name }}</small></label>
                        <label>Электронная почта<input v-model="profile.email" type="email" required autocomplete="email" /><small v-if="profile.errors.email">{{ profile.errors.email }}</small></label>
                        <label>Телефон<input v-model="profile.phone" type="tel" placeholder="7XXXXXXXXXX" autocomplete="tel" /><small v-if="profile.errors.phone">{{ profile.errors.phone }}</small></label>
                        <button class="primary-button" :disabled="profile.processing">Сохранить данные</button>
                    </form>
                </section>

                <section v-if="addressesEnabled" class="account-section">
                    <div class="section-heading"><h2>Адреса доставки</h2><span>{{ addresses.length }}</span></div>
                    <div v-if="addresses.length" class="address-grid">
                        <article v-for="address in addresses" :key="address.id" class="address-card">
                            <div class="address-card-heading"><h3>{{ address.label }}</h3><span v-if="address.is_default" class="default-badge">По умолчанию</span></div>
                            <p>{{ address.recipient_name }} · {{ address.phone }}</p>
                            <p>{{ [address.postal_code, address.city, address.street, `д. ${address.house}`, address.apartment ? `кв. ${address.apartment}` : null].filter(Boolean).join(', ') }}</p>
                            <p v-if="address.comment" class="muted">{{ address.comment }}</p>
                            <div class="card-actions"><button type="button" @click="editAddress(address)">Изменить</button><button type="button" class="danger-button" @click="deleteAddress(address)">Удалить</button></div>
                        </article>
                    </div>
                    <p v-else class="empty-message">Сохраните адрес, чтобы быстрее оформлять следующие заказы.</p>

                    <form id="address-form" class="address-form" @submit.prevent="saveAddress">
                        <h3>{{ editingAddressId ? 'Изменить адрес' : 'Добавить адрес' }}</h3>
                        <div class="profile-grid">
                            <label>Название<input v-model="addressForm.label" required placeholder="Дом, Работа" /><small v-if="addressForm.errors.label">{{ addressForm.errors.label }}</small></label>
                            <label>Получатель<input v-model="addressForm.recipient_name" required autocomplete="name" /><small v-if="addressForm.errors.recipient_name">{{ addressForm.errors.recipient_name }}</small></label>
                            <label>Телефон<input v-model="addressForm.phone" required type="tel" placeholder="7XXXXXXXXXX" autocomplete="tel" /><small v-if="addressForm.errors.phone">{{ addressForm.errors.phone }}</small></label>
                            <label>Город<input v-model="addressForm.city" required /><small v-if="addressForm.errors.city">{{ addressForm.errors.city }}</small></label>
                            <label>Улица<input v-model="addressForm.street" required autocomplete="street-address" /><small v-if="addressForm.errors.street">{{ addressForm.errors.street }}</small></label>
                            <label>Дом<input v-model="addressForm.house" required /><small v-if="addressForm.errors.house">{{ addressForm.errors.house }}</small></label>
                            <label>Квартира / офис<input v-model="addressForm.apartment" /><small v-if="addressForm.errors.apartment">{{ addressForm.errors.apartment }}</small></label>
                            <label>Индекс<input v-model="addressForm.postal_code" autocomplete="postal-code" /><small v-if="addressForm.errors.postal_code">{{ addressForm.errors.postal_code }}</small></label>
                            <label class="wide-field">Комментарий курьеру<textarea v-model="addressForm.comment" rows="2" /><small v-if="addressForm.errors.comment">{{ addressForm.errors.comment }}</small></label>
                        </div>
                        <label class="checkbox-label"><input v-model="addressForm.is_default" type="checkbox" /> Сделать адресом по умолчанию</label>
                        <div class="form-actions"><button class="primary-button" :disabled="addressForm.processing">{{ editingAddressId ? 'Сохранить адрес' : 'Добавить адрес' }}</button><button v-if="editingAddressId" type="button" class="secondary-button" @click="resetAddressForm">Отмена</button></div>
                    </form>
                </section>

                <section class="account-section">
                    <div class="section-heading"><h2>Избранное</h2><span>{{ favoriteProductIds.length }}</span></div>
                    <p class="empty-message">Избранные товары синхронизируются с аккаунтом. <Link href="/favorites">Открыть избранное →</Link></p>
                </section>

                <section class="account-section">
                    <div class="section-heading"><h2>История заказов</h2><span>{{ orders.length }}</span></div>
                    <div v-if="orders.length" class="orders-list">
                        <article v-for="order in orders" :key="order.id" class="order-card">
                            <div class="order-heading"><div><strong>Заказ №{{ order.id }}</strong><time>{{ formatDate(order.created_at) }}</time></div><span class="order-status">{{ statusLabel(order.status) }}</span></div>
                            <ul><li v-for="(item, index) in order.items" :key="`${order.id}-${index}`">{{ item.title }}<span v-if="item.variant_name"> · {{ item.variant_name }}</span> — {{ item.quantity }} шт. × {{ formatPrice(item.price) }}</li></ul>
                            <p v-if="order.delivery_address" class="muted">Доставка: {{ [order.delivery_address.city, order.delivery_address.street, `д. ${order.delivery_address.house}`, order.delivery_address.apartment ? `кв. ${order.delivery_address.apartment}` : null].filter(Boolean).join(', ') }}</p>
                            <strong class="order-total">{{ formatPrice(order.total_price) }}</strong>
                        </article>
                    </div>
                    <p v-else class="empty-message">Заказы, оформленные после входа в аккаунт, появятся здесь.</p>
                </section>

                <section class="account-section bonus-section">
                    <h2>Бонусы</h2>
                    <p>Бонусную программу настроим после выбора правил начисления и списания.</p>
                </section>
            </div>
        </section>
    </DefaultLayout>
</template>

<style scoped>
.account-page { min-height: 70vh; padding: 48px 24px 80px; background: #f7f7f7; color: #161616; }
.account-container { max-width: 1100px; margin: 0 auto; }
.account-heading, .section-heading, .address-card-heading, .order-heading, .card-actions, .form-actions { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
.account-heading { margin-bottom: 30px; }
.eyebrow { color: #92784b; font-size: 12px; letter-spacing: .16em; }
h1 { margin: 4px 0 0; font-size: clamp(32px, 5vw, 46px); }
.account-section { margin: 20px 0; padding: 26px; background: #fff; border: 1px solid #e6e3dd; }
.account-section h2 { margin: 0 0 20px; font-size: 23px; }
.profile-grid, .address-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
label { display: flex; flex-direction: column; gap: 7px; color: #444; font-size: 14px; }
input:not([type=checkbox]), textarea { width: 100%; padding: 11px 12px; border: 1px solid #d5d2cc; background: #fff; color: #111; font: inherit; }
input:focus, textarea:focus { outline: 2px solid #b49a68; outline-offset: 1px; }
small { color: #b42318; }
.primary-button, .secondary-button, .logout-button { min-height: 42px; padding: 10px 16px; border: 0; cursor: pointer; font: inherit; }
.primary-button { align-self: end; background: #111; color: #fff; }
.primary-button:disabled { opacity: .6; }
.secondary-button, .logout-button { border: 1px solid #ccc; background: #fff; color: #222; }
.address-grid { margin-bottom: 24px; }
.address-card, .order-card { padding: 18px; border: 1px solid #e6e3dd; background: #fff; }
.address-card h3, .address-form h3 { margin: 0; font-size: 17px; }
.address-card p { margin: 8px 0; line-height: 1.5; }
.default-badge, .order-status { padding: 4px 9px; background: #f4efe5; color: #735a2f; font-size: 12px; }
.card-actions { justify-content: flex-start; margin-top: 12px; }
.card-actions button { padding: 4px 0; border: 0; background: none; color: #755b31; cursor: pointer; }
.card-actions .danger-button { color: #b42318; }
.address-form { padding-top: 22px; border-top: 1px solid #eee; }
.address-form h3 { margin-bottom: 16px; }
.wide-field { grid-column: 1 / -1; }
.checkbox-label { flex-direction: row; align-items: center; margin: 16px 0; }
.form-actions { justify-content: flex-start; }
.orders-list { display: grid; gap: 12px; }
.order-heading time { display: block; margin-top: 4px; color: #777; font-size: 13px; }
.order-card ul { padding-left: 18px; color: #444; line-height: 1.7; }
.order-total { display: block; margin-top: 10px; text-align: right; }
.muted, .empty-message { color: #777; }
.empty-message a { color: #785c32; }
.bonus-section { background: #fbf8f0; }
.status-message { padding: 12px 16px; background: #edf7ed; color: #286b35; }
@media (max-width: 650px) { .account-page { padding: 30px 14px 55px; } .account-section { padding: 18px; } .profile-grid, .address-grid { grid-template-columns: 1fr; } .account-heading { align-items: flex-start; } }
</style>
