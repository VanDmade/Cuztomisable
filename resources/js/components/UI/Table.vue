<template>
    <div class="cz-table-page">
        <!-- title / description: what the table is, on the left - above the header slot's buttons when there are any,
             with the search lined up with the buttons (the bottom of the row) -->
        <div class="row mb-4" :class="{ 'align-items-end': title || description }">
            <div class="col col-12" :class="{ 'col-xl-6 col-lg-5': !disableSearch }">
                <!-- The same as a card's (Recent Login History, Availability) -->
                <div v-if="title || description" :class="{ 'mb-4': $slots.header }">
                    <h3 v-if="title" class="card-title">{{ title }}</h3>
                    <h6 v-if="description" class="card-subtitle mb-0 text-muted">{{ description }}</h6>
                </div>
                <slot name="header"></slot>
            </div>
            <div v-if="!disableSearch" class="col col-xl-6 col-lg-7 col-12">
                <div class="input-group cz-form-input cz-table-search-group">
                    <!-- filter-fields: the table's own Filters button, attached to the front of the search - it opens a
                         modal to set them, sent with the request as filters[i][key] / filters[i][value] -->
                    <div v-if="filterFields.length" class="cz-filter-wrap">
                        <button
                            type="button"
                            class="button button--secondary cz-filter-toggle"
                            :class="{ 'cz-filter-toggle--active': chosenFilters.length }"
                            @click="openFilters">
                            <span class="material-icons">filter_list</span>
                            Filters<span v-if="chosenFilters.length" class="cz-filter-badge">{{ chosenFilters.length }}</span>
                        </button>
                    </div>
                    <slot name="filters"></slot>
                    <input placeholder="Search" class="form-control cz-form-input" v-model="search" type="input" id="search" :disabled="disabled" />
                    <button type="button" class="button button--primary" @click="query">Refresh</button>
                </div>
            </div>
        </div>
        <table class="table cz-table mb-4" cellpadding="0" cellspacing="0">
            <thead v-if="headersList.length != 0">
                <tr>
                    <th v-for="(header, headerIndex) in headersList" :key="'header-'+headerIndex"
                        class="cz-table-header"
                        :class="{
                            'cz-table-sortable': typeof(header.sortable) == 'undefined' || header.sortable,
                            'd-none': typeof(header.hide) != 'undefined' ? header.hide : false
                        }"
                        :width="typeof(header.width) != 'undefined' ? header.width : 'auto'"
                        @click="sort(headerIndex)">
                        <span class="cz-table-header-text">{{ header.name }}</span>
                        <!-- headers: [{ name, value, tooltip: 'What this column means' }] - shown on hovering the icon -->
                        <span
                            v-if="header.tooltip"
                            class="material-icons cz-table-header-help"
                            :title="header.tooltip"
                            :aria-label="header.tooltip"
                            style="font-size: 14px; vertical-align: middle; margin-left: 4px; cursor: help;"
                            @click.stop>help_outline</span>
                        <span class="cz-table-sorter" v-if="typeof(header.sortable) == 'undefined' || header.sortable">
                            <i class="material-icons sort-icon" v-if="header.sort === 'asc'">expand_less</i>
                            <i class="material-icons sort-icon" v-else-if="header.sort === 'desc'">expand_more</i>
                            <i class="material-icons sort-icon cz-table-sort-hover" v-else>unfold_more</i>
                        </span>
                    </th>
                </tr>
            </thead>
            <tbody v-if="loading"><tr><td :colspan="headersList.length" class="text-center"><b>Loading...</b></td></tr></tbody>
            <tbody v-else-if="error != null"><tr><td :colspan="headersList.length" class="text-center text-danger"><b>{{ error }}</b></td></tr></tbody>
            <tbody v-else-if="data?.length == 0 || data?.length == null"><tr><td :colspan="headersList.length" class="text-center"><b>No Results Found...</b></td></tr></tbody>
            <tbody v-else>
                <tr v-for="(row, rowIndex) in data" :key="'row-'+rowIndex" class="cz-table-row">
                    <td
                        v-for="(item, index) in headersList"
                        :key="'item-'+index"
                        class="cz-table-column"
                        :class="{
                            'pa-0': item.value == 'image',
                            // headers: [{ ..., flush: true }] - no padding above or below the cell's content (an image)
                            'cz-table-column--flush': !!item.flush,
                            'd-none': typeof(item.hide) != 'undefined' ? item.hide : false
                        }">
                        <label class="cz-table-header-text">{{ item.name }}</label>
                        <slot v-bind="row" :name="item.value"><div class="cz-table-data">{{ typeof(row[item.value]) !== 'undefined' && row[item.value] != null ? (row[item.value] + '') : '' }}</div></slot>
                    </td>
                </tr>
            </tbody>
        </table>
        <div class="row cz-table-pagination">
            <div class="col col-md-2 col-12">
                <cz-select
                    v-model="size"
                    :disabled="disabled"
                    :items="countOptions"
                    @change="query"
                    class="cz-table-count"
                    not-floating
                    dense />
            </div>
            <div v-if="totalPages > 0" class="col col-md-9 offset-md-1 col-12" :class="{ 'text-right': !breakpoint('sm'), 'text-center mt-4': breakpoint('sm') }">
                <button type="button"
                    :disabled="page <= 1 || disabled"
                    @click="page--; query();"
                    class="button button--ternary mr-1 cz-table-button cz-table-pagination-button"><i style="font-size: 16px;" class="material-icons">arrow_back</i></button>
                <span v-for="number in totalPages">
                    <button type="button"
                        v-if="showButton(number)"
                        :disabled="disabled"
                        class="mr-1 cz-table-button button"
                        :class="{ 'button--primary': page == number, 'button--light': page != number }"
                        @click="changePage(number);"
                        style="vertical-align: top;">{{ number }}</button>
                    <span v-else-if="!showButton(number) && showButton(number+1)" :class="{'mx-3': !breakpoint('sm'), 'mx-2': breakpoint('sm') }">...</span>
                </span>
                <button type="button"
                    :disabled="page == totalPages || totalPages == 0 || disabled"
                    @click="page++; query();"
                    class="button button--ternary cz-table-button cz-table-pagination-button"><i style="font-size: 16px;" class="material-icons">arrow_forward</i></button>
            </div>
        </div>
    <cz-modal v-if="filterFields.length" ref="filterModal" :modal-width="filterModalWidth">
            <h3 class="card-title mb-4">Filters</h3>
            <!-- The package's own fields - a select clears with its X (nothing picked: not filtered on) -->
            <div v-for="field in filterFields" :key="field.key">
                <cz-select
                    v-if="!field.type || field.type === 'select'"
                    :label="field.label"
                    v-model="filterDraft[field.key]"
                    :items="field.items ?? []"
                    :auto-select-first="false"
                    clearable />
                <cz-input
                    v-else
                    :label="field.label"
                    :type="field.type"
                    v-model="filterDraft[field.key]" />
            </div>
            <div class="cz-button-row mt-6">
                <button type="button" class="button button--primary button-width mb-0" @click="applyFilters">Apply</button>
                <button type="button" class="button button--secondary button-width mb-0" @click="clearFilters">Clear Filters</button>
            </div>
        </cz-modal>
    </div>
</template>
<script>
export default {
    emits: ['filtered'],
    data: function() {
        return {
            loading: true,
            disabled: true,
            error: null,
            headersList: [],
            data: [],
            searchTimeout: null,
            column: this.initialSortColumn,
            direction: this.initialSortDirection,
            size: 10,
            search: '',
            page: 1,
            totalPages: 1,
            // What's set in the Filters modal ([{ key, value }]), and the modal's fields while it's open
            chosenFilters: [],
            filterDraft: {},
            countOptions: [
                { value: 5, text: '5' },
                { value: 10, text: '10' },
                { value: 25, text: '25' },
                { value: 'all', text: 'All' },
            ],
        }
    },
    created: function() {
        if (!this.wait) {
            this.query();
        }
    },
    methods: {
        query: function() {
            // Rows handed to it (items) are searched, filtered, sorted and paged here - nothing to fetch
            if (Array.isArray(this.items)) {
                this.localQuery();
                return;
            }
            // Resets values for the query to load correctly
            this.loading = true;
            this.disabled = false;
            this.error = null;
            this.data = [];
            // Sets up the query based on the inputs
            var query = {
                search: this.search,
                page: this.page,
                size: this.size,
                column: this.column,
                direction: this.direction,
            };
            // The filters ([{ key, value }]) the way TableRequest reads them - filters[0][key], filters[0][value]...
            // the fixed ones (the filters prop) and the ones set in the Filters modal. An empty value isn't sent
            [...(this.filters ?? []), ...this.chosenFilters].filter((filter) => filter && filter.key && filter.value !== '' && filter.value != null).forEach((filter, index) => {
                query[`filters[${index}][key]`] = filter.key;
                query[`filters[${index}][value]`] = filter.value;
            });
            axios.get(this.url, { params: query }).then(({ data }) => {
                this.data = data.data;
                this.page = data.page;
                this.totalPages = data.total_pages;
            }).catch((error) => {
                this.error = error.response.data.message ?? error;
            }).finally(() => {
                this.loading = false;
                this.disabled = false;
            });
        },
        // items: the same as the server would - the search across the columns shown, the filters (a row's key equal to
        // the value), the sort, then the page
        localQuery: function() {
            const term = String(this.search ?? '').trim().toLowerCase();
            const filters = [...(this.filters ?? []), ...this.chosenFilters].filter((filter) => filter && filter.key && filter.value !== '' && filter.value != null);
            let rows = this.items.filter((row) => (!term || this.headersList.some((header) => String(row[header.value] ?? '').toLowerCase().includes(term)))
                && filters.every((filter) => String(row[filter.key] ?? '') === String(filter.value)));
            const column = this.column;
            const order = this.direction === 'desc' ? -1 : 1;
            if (column && rows.some((row) => column in row)) {
                rows = rows.slice().sort((a, b) => {
                    const first = a[column];
                    const second = b[column];
                    const numbers = first !== '' && second !== '' && first != null && second != null && !isNaN(Number(first)) && !isNaN(Number(second));
                    return (numbers ? Number(first) - Number(second) : String(first ?? '').localeCompare(String(second ?? ''))) * order;
                });
            }
            const size = this.size === 'all' ? Math.max(rows.length, 1) : Number(this.size);
            this.totalPages = Math.max(1, Math.ceil(rows.length / size));
            this.page = Math.min(Math.max(1, parseInt(this.page) || 1), this.totalPages);
            this.data = rows.slice((this.page - 1) * size, this.page * size);
            this.error = null;
            this.loading = false;
            this.disabled = false;
        },
        // The Filters modal - opening it starts from what's applied; Apply sends them, from the first page
        openFilters: function() {
            this.filterDraft = Object.fromEntries(this.filterFields.map((field) => [field.key, this.chosenFilters.find((filter) => filter.key === field.key)?.value ?? '']));
            this.$refs.filterModal.open();
        },
        applyFilters: function() {
            this.chosenFilters = this.filterFields
                .map((field) => ({ key: field.key, value: this.filterDraft[field.key] ?? '' }))
                .filter((filter) => filter.value !== '' && filter.value != null);
            this.$refs.filterModal.close();
            this.page = 1;
            this.$emit('filtered', this.chosenFilters);
            this.query();
        },
        clearFilters: function() {
            this.chosenFilters = [];
            this.filterDraft = {};
            this.$refs.filterModal.close();
            this.page = 1;
            this.$emit('filtered', []);
            this.query();
        },
        sort: function(index) {
            if (typeof(this.headersList[index].sortable) != 'undefined' && !this.headersList[index].sortable) {
                return false;
            }
            // Iterates through the list of headers to allow for ease of sorting and prevention of multiple sorts at the same time.
            for (var i = 0; i < this.headersList.length; i++) {
                if (i != index) {
                    this.headersList[i].sort = '';
                }
            }
            var sort = this.headersList[index].sort;
            this.direction = this.headersList[index].sort = sort == '' ? 'asc' : (sort == 'asc' ? 'desc' : '');
            this.column = this.direction == '' ? this.initialSortColumn : this.headersList[index].value;
            if (this.column == this.initialSortColumn) {
                this.direction = this.initialSortDirection;
            }
            this.query();
        },
        showButton: function(number) {
            this.page = parseInt(this.page);
            number = parseInt(number);
            var totalAround = this.breakpoint('sm') ? 1 : 2;
            return this.totalPages <= 5 || number == 1 || number == this.totalPages ||
                (number <= (this.page + totalAround + (this.page == 1 ? 2 : (this.page == 2 ? 1 : 0))) &&
                 number >= this.page - totalAround - (this.page == this.totalPages ? 1 : (this.page == this.totalPages - 1 ? 1 : 0)));
        },
        changePage: function(page) {
            // Makes sure the user doesn't constantly reload the same data over and over
            if (page != this.page) {
                this.page = page;
                this.query();
            }
        },
    },
    watch: {
        headers: {
            immediate: true,
            handler: function(headers) {
                for (var i = 0; i < headers.length; i++) {
                    headers[i].sort = '';
                }
                this.headersList = JSON.parse(JSON.stringify(headers));
            },
            deep: true,
        },
        search: {
            handler: function(search) {
                clearTimeout(this.searchTimeout);
                this.searchTimeout = setTimeout(() => {
                    this.query();
                }, 500);
            },
            deep: true,
        },
        url: {
            handler: function(url) {
                this.query();
            }
        },
        // New rows handed to it - shown again, on the page it's on
        items: {
            deep: true,
            handler: function() {
                this.query();
            }
        },
        // New filters start from the first page
        filters: {
            deep: true,
            handler: function() {
                this.page = 1;
                this.query();
            }
        },
    },
    props: {
        headers: { type: Array, default: [] },
        // What the table is, above its buttons (the header slot) on the left
        title: { type: String, default: null },
        description: { type: String, default: null },
        initialSortColumn: { type: String, default: 'id' },
        initialSortDirection: { type: String, default: 'desc' },
        disableSearch: { type: Boolean, default: false },
        // Where its rows come from (TableService) - or items, rows it's handed
        url: { type: String, default: null },
        // Rows already loaded - searched, sorted and paged in the browser, the same as from url
        items: { type: Array, default: null },
        // [{ key, value }] - always sent as the table request's filters (e.g. one team's rows); the server applies the
        // plain columns it allows and handles any other key itself
        filters: { type: Array, default: () => [] },
        // The Filters button's fields - [{ key, label, type: 'select' | 'text' | 'number', items: [{ value, text }] }].
        // A select is cleared with its X; set ones are sent with the fixed filters - any number of them
        filterFields: { type: Array, default: () => [] },
        filterModalWidth: { type: String, default: '420px' },
        wait: { type: Boolean, default: false },
    }
}
</script>