<template>
    <div class="cz-form-input"
        :class="{ 'cz-no-label': (label == null || label == '') && !dense, 'form-floating': !notFloating }">
        <select
            v-model="value"
            :id="id"
            class="form-control form-select cz-form-control cz-form-select"
            :class="[{ 'is-invalid': errorList.length > 0, 'empty': isEmpty }, inputClass]"
            :disabled="disabled"
            :readonly="readonly"
            @input="errorList = []">
            <option v-if="newEntry" :value="newEntryValue">{{ newEntryText }}</option>
            <option v-if="!newEntry && getItems().length == 0" value="no no no! You cannot select me!" disabled>{{ emptyText }}</option>
            <option
                v-if="!required || isEmpty"
                value=""
                :hidden="required && (!isEmpty || placeholder === null)">{{ placeholder }}</option>
            <option v-for="(item, itemIndex) in getItems()"
                :value="yesNo ? item.value : (typeof(item[inputValue]) == 'undefined' ? item : item[inputValue])">{{ yesNo ? item.text : (typeof(item[inputText]) == 'undefined' ? item : item[inputText]) }}</option>
        </select>
        <label v-if="label != null && label != ''" :for="id" class="form-label cz-form-label" :class="{ 'empty': isEmpty }">{{ label }}</label>
        <!-- clearable: an X to empty it, the same as the date pickers' - rather than a blank option in the list -->
        <button
            v-if="clearable && !isEmpty && !disabled && !readonly"
            type="button"
            class="cz-select-clear"
            tabindex="-1"
            aria-label="Clear"
            @click="value = ''">
            <span class="material-icons">close</span>
        </button>
        <ul v-if="!hideDetails" class="form-errors cz-form-errors mb-2">
            <li v-for="(error, i) in errorList" :key="id+'-error-'+i" class="form-error cz-form-error">{{ error }}</li>
            <li v-if="details && errorList.length == 0" class="form-detail cz-form-detail">{{ details }}</li>
        </ul>
    </div>
</template>
<script>
export default {
    data: function() {
        return {
            id: 'cz-select_'+Math.random().toString(16).slice(2),
            yesOrNo: [{ value: '1', text: 'Yes'}, { value: '0', text: 'No'}],
            boolOrNo: [{ value: true, text: 'Yes'}, { value: false, text: 'No'}],
            errorList: [],
        }
    },
    methods: {
        getItems: function() {
            if (this.boolean) {
                return this.boolOrNo;
            }
            return this.yesNo ? this.yesOrNo : this.items;
        },
        isValueEmpty: function(value) {
            if (value == null) {
                return true;
            }
            if (typeof value === 'string') {
                const normalized = value.trim().toLowerCase();
                return normalized === '' || normalized === 'null' || normalized === 'undefined';
            }
            return false;
        }
    },
    computed: {
        isEmpty: function() {
            return this.isValueEmpty(this.value);
        },
        value: {
            get: function () {
                return this.isValueEmpty(this.modelValue) ? '' : this.modelValue;
            },
            set: function (value) {
                if (this.isValueEmpty(value)) {
                    value = '';
                }
                // Allows for ease of creation of method if a new entry is selected and it'll trigger functionality in parent component
                if (this.newEntry && value == this.newEntryValue) {
                    this.$emit('newEntrySelected');
                }
                this.$emit('update:modelValue', value);
            }
        }
    },
    watch: {
        errors: {
            immediate: true,
            handler: function(errors) {
                this.errorList = errors;
            },
        },
        items: {
            immediate: true,
            handler: function(items) {
                if (!this.isEmpty) {
                    return;
                }
                const list = this.yesNo ? this.yesOrNo : (items ?? []);
                if (this.newEntry && list.length === 0) {
                    if (this.autoSelectFirst) {
                        this.$emit('update:modelValue', this.newEntryValue);
                    }
                    return;
                }
                if (!this.autoSelectFirst || !list.length) {
                    return;
                }
                const first = list[0];
                const val = typeof first[this.inputValue] === 'undefined' ? first : first[this.inputValue];
                this.$emit('update:modelValue', val);
            },
        },
    },
    props: {
        modelValue: { type: [String, Number], default: '' },
        items: { type: [Array, Object], default: [] },
        inputValue: { type: String, default: 'value' },
        inputText: { type: String, default: 'text' },
        label: { type: String, default: null },
        inputClass: { type: String, default: '' },
        errors: { type: [Array, Object], default: [] },
        // A note under it, where its errors go (grey, not red) - shown while there are no errors
        details: { type: String, default: null },
        disabled: { type: Boolean, default: false },
        required: { type: Boolean, default: true },
        readonly: { type: Boolean, default: false },
        hideDetails: { type: Boolean, default: false },
        yesNo: { type: Boolean, default: false },
        boolean: { type: Boolean, default: false },
        notFloating: { type: Boolean, default: false },
        newEntry: { type: Boolean, default: false },
        newEntryText: { type: String, default: 'New Entry' },
        newEntryValue: { type: [String, Number], default: '0' },
        emptyText: { type: String, default: 'Hmm... Something is missing...' },
        placeholder: { type: String, default: null },
        dense: { type: Boolean, default: false },
        autoSelectFirst: { type: Boolean, default: true },
        // Shows an X that empties it (only once something's picked)
        clearable: { type: Boolean, default: false },
    }
}
</script>
