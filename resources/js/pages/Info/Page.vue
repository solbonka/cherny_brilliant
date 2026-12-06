<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DefaultLayout from '@/pages/main/DefaultLayout.vue';

const props = defineProps<{
    meta: {
        title: string;
        blocks: { heading: string; text: string }[];
    };
}>();
</script>

<template>
    <DefaultLayout>
        <Head :title="`${meta.title} — ЧЕРНЫЙ БРИЛЛИАНТ`" />

        <div class="info-page">
            <div class="container">
                <nav class="breadcrumbs" aria-label="Хлебные крошки">
                    <a href="/" class="link">Главная</a>
                    <span class="sep">/</span>
                    <span class="current">{{ meta.title }}</span>
                </nav>

                <h1 class="page-title">{{ meta.title }}</h1>

                <div class="info-content">
                    <section v-for="block in meta.blocks" :key="block.heading" class="info-block">
                        <h2>{{ block.heading }}</h2>
                        <p v-for="(paragraph, index) in block.text.split('\n\n')" :key="index" class="info-text">
                            {{ paragraph }}
                        </p>
                    </section>
                </div>
            </div>
        </div>
    </DefaultLayout>
</template>

<style scoped>
.info-page {
    padding: 140px 0 100px;
    background: #f8f8f8;
    min-height: 70vh;
}

.container {
    max-width: 900px;
    margin: 0 auto;
    padding: 0 40px;
}

.breadcrumbs {
    margin-bottom: 24px;
    font-size: 14px;
    color: #888;
    display: flex;
    align-items: center;
}

.breadcrumbs .link {
    color: #555;
    text-decoration: none;
    transition: color 0.2s;
}

.breadcrumbs .link:hover {
    color: #8b6b35;
}

.breadcrumbs .sep {
    margin: 0 10px;
    color: #ccc;
}

.breadcrumbs .current {
    font-weight: 600;
    color: #111111;
}

.page-title {
    font-size: 36px;
    font-weight: 700;
    color: #111111;
    margin-bottom: 40px;
}

.info-block {
    background: #ffffff;
    border: 1px solid #ececec;
    border-radius: 14px;
    padding: 32px;
    margin-bottom: 24px;
}

.info-block h2 {
    font-size: 20px;
    font-weight: 700;
    color: #111111;
    margin-bottom: 16px;
}

.info-text {
    font-size: 15px;
    line-height: 1.7;
    color: #555;
    margin-bottom: 12px;
    white-space: pre-line;
}

.info-text:last-child {
    margin-bottom: 0;
}

@media (max-width: 640px) {
    .container {
        padding: 0 20px;
    }

    .page-title {
        font-size: 22px;
    }

    .info-block {
        padding: 24px 20px;
    }
}
</style>
