<script setup lang="ts">
defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-header">
                <span class="auth-brandmark">
                    <img
                        src="/app/logo_diamond.png"
                        alt=""
                        class="auth-symbol"
                    />
                    <img
                        src="/app/logo.png"
                        alt="Черный Бриллиант"
                        class="auth-logo"
                    />
                </span>
                <h1 v-if="title" class="auth-title">{{ title }}</h1>
                <p v-if="description" class="auth-description">
                    {{ description }}
                </p>
            </div>
            <div class="auth-body">
                <slot />
            </div>
        </div>
    </div>
</template>

<style scoped>
.auth-page {
    min-height: 100svh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px 16px;
    background: #faf9f6;
}

.auth-card {
    width: 100%;
    max-width: 420px;
    padding: clamp(24px, 5vw, 40px);
    background: #fffdfa;
    border: 1px solid #e8e1d6;
    border-radius: 18px;
    box-shadow: 0 16px 42px rgba(36, 29, 20, 0.055);
    animation: auth-card-in 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.auth-header {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    margin-bottom: 28px;
    text-align: center;
}

.auth-brandmark {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    animation: auth-brandmark-in 0.9s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.auth-symbol {
    width: 44px;
    height: auto;
    object-fit: contain;
    filter: brightness(0);
    animation: auth-symbol-breathe 2.4s ease-in-out 0.9s infinite;
}

.auth-logo {
    width: min(52vw, 200px);
    height: auto;
    display: block;
}

.auth-title {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    line-height: 1.25;
    color: #211d18;
    animation: auth-fade-up 0.7s ease 0.35s both;
}

.auth-description {
    margin: 0;
    font-size: 14px;
    line-height: 1.5;
    color: #6b645a;
    animation: auth-fade-up 0.7s ease 0.45s both;
}

.auth-body {
    animation: auth-fade-up 0.7s ease 0.55s both;
}

@keyframes auth-card-in {
    from {
        opacity: 0;
        transform: translateY(18px) scale(0.98);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@keyframes auth-brandmark-in {
    from {
        opacity: 0;
        transform: translateY(10px) scale(0.92);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@keyframes auth-symbol-breathe {
    0%, 100% {
        opacity: 0.75;
        transform: scale(0.96);
    }
    50% {
        opacity: 1;
        transform: scale(1);
    }
}

@keyframes auth-fade-up {
    from {
        opacity: 0;
        transform: translateY(8px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (prefers-reduced-motion: reduce) {
    .auth-card,
    .auth-brandmark,
    .auth-symbol,
    .auth-title,
    .auth-description,
    .auth-body {
        animation: none;
    }
}
</style>
