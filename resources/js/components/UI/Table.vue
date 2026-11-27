<template>
    <div class="cz-table-page">
        <div class="row mb-4">
            <div class="col col-12" :class="{ 'col-xl-6 col-lg-5': !disableSearch }">
                <slot name="header"></slot>
            </div>
            <div v-if="!disableSearch" class="col col-xl-6 col-lg-7 col-12">
                <div class="input-group cz-form-input cz-table-search-group">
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
    </div>
</template>
<script>
export default {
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
    },
    props: {
        headers: { type: Array, default: [] },
        initialSortColumn: { type: String, default: 'id' },
        initialSortDirection: { type: String, default: 'desc' },
        disableSearch: { type: Boolean, default: false },
        url: { type: String, required: true },
        wait: { type: Boolean, default: false },
    }
}
</script>