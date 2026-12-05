<template>
    <transition name="fade">
        <div v-if="loading" :class="['cz-loading', { large, 'cz-loading-full': full }, full ? 'cz-loading-bg-'+background : null]">
            <!-- The site's loading image (image, under $url), spinning - the spinner when it has none. Only a picture:
                 the message under it says it (an alt would say it twice while the picture loads) -->
            <img
                v-if="image && !imageFailed"
                :src="$url + image"
                alt=""
                aria-hidden="true"
                class="cz-loading-image"
                :class="{ 'cz-loading-image--small': !large }"
                @error="imageFailed = true">
            <div v-else class="cz-spinner spinner-border cz-bootstrap-spinner text-primary" :class="{ 'spinner-border-sm': !large }" role="status" aria-live="polite">
                <span class="visually-hidden">{{ message }}</span>
            </div>
            <p class="cz-loading-text" role="status" aria-live="polite">{{ message }}</p>
        </div>
    </transition>
</template>
<script>
export default {
    data: function() {
        return {
            // No such image on the site - the spinner instead
            imageFailed: false,
        }
    },
    methods: {

    },
    props: {
        loading: { type: Boolean, required: true },
        full: { type: Boolean, default: true },
        large: { type: Boolean, default: true },
        message: { type: String, default: 'Loading...' },
        // The loading image, under the site's $url (public/<site>/default/loading.png); null for the spinner
        image: { type: String, default: 'default/loading.png' },
        // Only relevant when full is true - a contextual (non-full) loading indicator always
        // stays transparent so it blends into whatever modal/card it's sitting in.
        background: {
            type: String,
            default: 'white',
            validator: (value) => ['white', 'color', 'overlay'].includes(value),
        },
    }
}
</script>