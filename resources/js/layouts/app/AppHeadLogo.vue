<template>
    <span class="logo-badge">
        <img
            src="/app/logo.png"
            alt="Черный Бриллиант"
            class="logo logo-full"
        />
    </span>
    <img
        src="/app/logo_diamond.png"
        alt="Черный Бриллиант"
        class="logo logo-icon"
    />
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

.logo-icon {
    display: none;
    height: 34px;
    width: auto;
    filter: invert(1);
}

@media (max-width: 768px) {
    .logo-full {
        display: none;
    }

    .logo-icon {
        display: block;
    }
}
</style>
