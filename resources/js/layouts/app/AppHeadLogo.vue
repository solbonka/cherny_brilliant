<template>
    <span class="logo-badge">
        <img
            src="/app/logo.png"
            alt="Черный Бриллиант"
            class="logo logo-full"
        />
    </span>
</template>

<script lang="ts">
export default {
    name: 'AppHeadLogo',
};
</script>

<style scoped>
.logo {
    display: block;
    height: auto;
}

.logo-badge {
    display: inline-flex;
    align-items: center;
}

.logo-full {
    width: min(34vw, 460px);
}

@media (max-width: 768px) {
    .logo-full {
        width: min(30vw, 140px);
    }
}
</style>
