<!--
    The questionnaire page's Answers tab - everyone who's answered anything, newest first, searched by name or email.
    A card each, with every question and what they said, which drops to one column on a phone. Answers read the way
    they were picked (a choice's label, Yes / No); "-" for a question they haven't answered.
-->
<template>
    <div class="cz-answers">
        <div class="cz-answers-toolbar mb-4">
            <div class="input-group cz-form-input cz-answers-search">
                <input
                    v-model="search"
                    placeholder="Search by name or email"
                    class="form-control cz-form-input"
                    type="search"
                    aria-label="Search answers" />
            </div>
            <span v-if="!loading" class="note">{{ total.toLocaleString() }} {{ total === 1 ? 'person' : 'people' }}</span>
        </div>

        <cz-loading v-if="loading && !users.length" :loading="true" :large="false" :full="false" />
        <div v-else-if="!users.length" class="cz-settings-list">
            <div class="cz-settings-row">
                <div class="cz-settings-row-info">
                    <h6 class="card-title mb-1">{{ search ? 'Nobody matches that search' : 'No answers yet' }}</h6>
                    <p class="note mb-0">{{ search ? 'Try a different name or email.' : "They'll show here once people start answering." }}</p>
                </div>
            </div>
        </div>
        <div v-else class="cz-answers-list" :class="{ 'cz-answers-list--loading': loading }">
            <div v-for="user in users" :key="user.id" class="cz-answers-card">
                <div class="cz-answers-card-head">
                    <div class="cz-answers-who">
                        <a href="#" class="cz-answers-name" @click.prevent="$router.push('/user/' + user.id)">{{ user.name }}</a>
                        <div class="note cz-answers-email">{{ user.email }}</div>
                    </div>
                    <div class="cz-answers-meta">
                        <span class="cz-questionnaire-badge" :class="user.completed ? 'cz-questionnaire-badge--on' : ''">
                            {{ user.completed ? 'Finished' : 'Not finished' }}
                        </span>
                        <span v-if="user.answered_at" class="note">{{ date(user.answered_at) }}</span>
                    </div>
                </div>
                <dl class="cz-answers-grid">
                    <div v-for="question in shown(user)" :key="question.id" class="cz-answers-item">
                        <dt class="note">{{ question.title }}</dt>
                        <dd :class="{ 'cz-answers-none': answer(user, question) === null }">{{ answer(user, question) ?? '-' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div v-if="lastPage > 1" class="cz-answers-pager mt-4">
            <button type="button" class="button button--secondary" :disabled="page <= 1 || loading" @click="go(page - 1)">Previous</button>
            <span class="note">Page {{ page }} of {{ lastPage }}</span>
            <button type="button" class="button button--secondary" :disabled="page >= lastPage || loading" @click="go(page + 1)">Next</button>
        </div>
    </div>
</template>
<script>
export default {
    data: function() {
        return {
            questions: [],
            users: [],
            search: '',
            page: 1,
            lastPage: 1,
            total: 0,
            loading: true,
            searchTimeout: null,
            // Each load's number - an older answer arriving late is ignored
            request: 0,
        };
    },
    created: function() {
        this.load();
    },
    watch: {
        search: function() {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => this.go(1), 300);
        },
    },
    methods: {
        load: function() {
            const request = ++this.request;
            this.loading = true;
            axios.get('/questionnaire/answers', { params: { search: this.search || null, page: this.page } }).then(({ data }) => {
                if (request !== this.request) {
                    return;
                }
                this.questions = data.questions ?? [];
                this.users = data.users ?? [];
                this.page = data.page ?? 1;
                this.lastPage = data.last_page ?? 1;
                this.total = data.total ?? 0;
            }).catch(({ response }) => {
                this.$message.push({ text: response?.data?.message ?? "The answers couldn't be loaded.", color: 'danger' });
            }).finally(() => {
                if (request === this.request) {
                    this.loading = false;
                }
            });
        },
        go: function(page) {
            this.page = page;
            this.load();
        },
        // The questions in use, and any switched off that they answered before
        shown: function(user) {
            return this.questions.filter((question) => question.active || this.answer(user, question) !== null);
        },
        answer: function(user, question) {
            const value = user.answers?.[question.id];
            return value === undefined || value === null || value === '' ? null : value;
        },
        date: function(value) {
            return new Date(value).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
        },
    },
};
</script>
<style>
.cz-answers-toolbar {
    display: flex;
    align-items: center;
    gap: 16px;
}
.cz-answers-search {
    flex: 1;
    max-width: 420px;
}
.cz-answers-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
    transition: opacity 0.15s ease;
}
.cz-answers-list--loading {
    opacity: 0.5;
}
.cz-answers-card {
    border: 1px solid rgba(0, 0, 0, 0.08);
    border-radius: 12px;
    padding: 16px 20px;
    background: rgba(255, 255, 255, 0.6);
}
.cz-answers-card-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 12px;
    margin-bottom: 12px;
    border-bottom: 1px solid rgba(0, 0, 0, 0.08);
}
.cz-answers-who {
    min-width: 0;
}
.cz-answers-name {
    font-weight: 700;
}
.cz-answers-email {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.cz-answers-meta {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 4px;
    flex-shrink: 0;
}
/* As many columns as fit - one on a phone */
.cz-answers-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 12px 24px;
    margin: 0;
}
.cz-answers-item dt {
    font-weight: 400;
    margin-bottom: 2px;
    line-height: 1.3;
}
.cz-answers-item dd {
    margin: 0;
    font-weight: 600;
    overflow-wrap: anywhere;
}
.cz-answers-none {
    opacity: 0.45;
}
.cz-answers-pager {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 16px;
}
@media (max-width: 576px) {
    .cz-answers-toolbar {
        flex-direction: column;
        align-items: stretch;
        gap: 8px;
    }
    .cz-answers-search {
        max-width: none;
    }
    .cz-answers-card {
        padding: 14px;
    }
    .cz-answers-card-head {
        flex-direction: column;
    }
    .cz-answers-meta {
        flex-direction: row;
        align-items: center;
    }
    .cz-answers-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    .cz-answers-pager {
        gap: 8px;
    }
}
</style>
