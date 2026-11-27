<template>
    <!-- Built from cz-input's own markup and classes, so it's the same height, label and error list as every other
         field - with a list of matches under it, fetched from url as you type -->
    <div class="cz-form-input cz-search-select"
        :class="{ 'form-floating': hasLabel, 'cz-no-label': !hasLabel }">
        <input
            v-model="text"
            type="text"
            :id="id"
            class="form-control cz-form-control"
            :class="[{
                'is-invalid': errorList.length > 0,
                'empty': text === '',
                'cz-form-control--has-toggle': showClear,
            }, inputClass]"
            :disabled="disabled"
            :placeholder="placeholder"
            autocomplete="off"
            role="combobox"
            :aria-expanded="open ? 'true' : 'false'"
            :aria-controls="id+'-list'"
            @focus="onFocus"
            @input="onInput"
            @blur="onBlur"
            @keydown.down.prevent="move(1)"
            @keydown.up.prevent="move(-1)"
            @keydown.enter.prevent="pickActive"
            @keydown.esc="close">
        <button
            v-if="showClear"
            type="button"
            class="cz-form-input-toggle"
            tabindex="-1"
            :aria-label="'Clear '+(label || 'selection')"
            @mousedown.prevent
            @click="clear">
            <span class="material-icons">close</span>
        </button>
        <label v-if="hasLabel" :for="id" class="cz-form-label">{{ label }}</label>
        <ul v-if="open" :id="id+'-list'" class="cz-search-select-menu" role="listbox">
            <li v-if="loading" class="cz-search-select-note">{{ loadingText }}</li>
            <li v-else-if="!items.length" class="cz-search-select-note">{{ emptyText }}</li>
            <li
                v-for="(item, index) in items"
                v-else
                :key="valueOf(item)"
                role="option"
                class="cz-search-select-option"
                :class="{ active: index === activeIndex }"
                :aria-selected="index === activeIndex ? 'true' : 'false'"
                @mouseenter="activeIndex = index"
                @mousedown.prevent="pick(item)">
                <div>{{ textOf(item) }}</div>
                <div v-if="itemSubtext && item[itemSubtext]" class="cz-search-select-subtext">{{ item[itemSubtext] }}</div>
            </li>
        </ul>
        <div v-if="!hideDetails" class="cz-form-input-footer">
            <ul class="form-errors cz-form-errors mb-2">
                <li v-for="(error, i) in errorList" :key="id+'-error-'+i" class="form-error cz-form-error">{{ error }}</li>
            </ul>
        </div>
    </div>
</template>
<script>
/**
 * A field that searches as you type and picks one result - e.g. a user by name or email.
 *
 * v-model is the picked item (as the url returned it), or null. url is called with ?{searchParam}=what's typed, and its
 * results are read from response.data[resultsKey] (or the response itself when that's already a list). itemText is
 * what's shown, itemSubtext an optional second line, itemValue what tells items apart.
 */
export default {
    data: function() {
        return {
            id: 'cz-search-select_'+Math.random().toString(16).slice(2),
            text: '',
            items: [],
            open: false,
            loading: false,
            activeIndex: -1,
            errorList: [],
            timer: null,
            requestId: 0,
        };
    },
    beforeUnmount: function() {
        clearTimeout(this.timer);
    },
    methods: {
        textOf: function(item) {
            return item ? String(item[this.itemText] ?? '') : '';
        },
        valueOf: function(item) {
            return item ? item[this.itemValue] : null;
        },
        // Selects what's there, so typing replaces the current choice instead of adding to it
        onFocus: function(event) {
            event.target.select();
            if (this.minChars === 0) {
                this.search();
            }
        },
        onInput: function() {
            this.errorList = [];
            clearTimeout(this.timer);
            if (this.text.trim().length < this.minChars) {
                this.items = [];
                this.open = false;
                return;
            }
            this.timer = setTimeout(this.search, this.debounce);
        },
        search: function() {
            const requestId = ++this.requestId;
            this.loading = true;
            this.open = true;
            this.activeIndex = -1;
            // The chosen item's own text isn't a search - focusing a filled field lists everything, not just that one
            const query = this.text === this.textOf(this.modelValue) ? '' : this.text.trim();
            const params = { ...this.params, [this.searchParam]: query || undefined };
            axios.get(this.url, { params }).then(({ data }) => {
                // Only the newest search counts - an older one finishing late would show the wrong results
                if (requestId !== this.requestId) {
                    return;
                }
                const results = Array.isArray(data) ? data : data?.[this.resultsKey];
                this.items = Array.isArray(results) ? results : [];
            }).catch(() => {
                if (requestId === this.requestId) {
                    this.items = [];
                }
            }).finally(() => {
                if (requestId === this.requestId) {
                    this.loading = false;
                }
            });
        },
        move: function(step) {
            if (!this.open || !this.items.length) {
                return;
            }
            this.activeIndex = (this.activeIndex + step + this.items.length) % this.items.length;
        },
        pickActive: function() {
            if (this.open && this.items[this.activeIndex]) {
                this.pick(this.items[this.activeIndex]);
            }
        },
        pick: function(item) {
            this.$emit('update:modelValue', item);
            this.text = this.textOf(item);
            this.close();
        },
        clear: function() {
            this.$emit('update:modelValue', null);
            this.text = '';
            this.items = [];
            this.close();
        },
        close: function() {
            clearTimeout(this.timer);
            this.open = false;
            this.activeIndex = -1;
        },
        // Typing without picking anything leaves the field showing what's actually chosen
        onBlur: function() {
            this.close();
            this.text = this.textOf(this.modelValue);
        },
    },
    computed: {
        hasLabel: function() {
            return this.label != null && this.label !== '';
        },
        showClear: function() {
            return this.clearable && !this.disabled && !!this.modelValue;
        },
    },
    watch: {
        modelValue: {
            immediate: true,
            handler: function(item) {
                this.text = this.textOf(item);
            },
        },
        errors: {
            immediate: true,
            handler: function(errors) {
                this.errorList = Array.isArray(errors) ? errors : (errors ? Object.values(errors).flat() : []);
            },
        },
    },
    emits: ['update:modelValue'],
    props: {
        modelValue: { type: Object, default: null },
        url: { type: String, required: true },
        params: { type: Object, default: () => ({}) },
        searchParam: { type: String, default: 'search' },
        resultsKey: { type: String, default: 'data' },
        itemValue: { type: String, default: 'id' },
        itemText: { type: String, default: 'name' },
        itemSubtext: { type: String, default: null },
        label: { type: String, default: null },
        placeholder: { type: String, default: '' },
        inputClass: { type: String, default: '' },
        errors: { type: [Array, Object], default: () => [] },
        disabled: { type: Boolean, default: false },
        hideDetails: { type: Boolean, default: false },
        clearable: { type: Boolean, default: true },
        // 0 searches as soon as the field is focused, showing the first results before anything's typed
        minChars: { type: Number, default: 1 },
        debounce: { type: Number, default: 300 },
        emptyText: { type: String, default: 'No matches' },
        loadingText: { type: String, default: 'Searching...' },
    },
}
</script>
<style>
.cz-search-select {
    position: relative;
}
.cz-search-select-menu {
    position: absolute;
    top: calc(3.5rem + 4px);
    left: 0;
    right: 0;
    z-index: 1070;
    max-height: 260px;
    margin: 0;
    padding: 4px 0;
    overflow-y: auto;
    list-style: none;
    background: var(--bs-body-bg, #fff);
    border: var(--bs-border-width, 1px) solid var(--bs-border-color, #dee2e6);
    border-radius: var(--bs-border-radius, 0.375rem);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
}
.cz-search-select.cz-no-label .cz-search-select-menu {
    top: calc(100% + 2px);
}
.cz-search-select-option {
    padding: 8px 12px;
    cursor: pointer;
}
.cz-search-select-option.active {
    background: rgba(0, 0, 0, 0.06);
}
.cz-search-select-subtext {
    font-size: 12px;
    color: #6B7280;
}
.cz-search-select-note {
    padding: 8px 12px;
    color: #6B7280;
}
</style>
