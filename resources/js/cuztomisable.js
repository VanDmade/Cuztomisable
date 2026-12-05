import './bootstrap';
import '../sass/cuztomisable.scss';
import * as axiosModule from 'axios';
import { createApp, h, reactive, defineComponent, Fragment } from 'vue';
import { createInertiaApp, Link, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import store from './store';
import Table from './components/UI/Table.vue';
import Loading from './components/UI/Loading.vue';
import Upload from './components/UI/Upload.vue';
import ColumnChart from './components/UI/ColumnChart.vue';
import StatTile from './components/UI/StatTile.vue';
import Address from './components/UI/Address.vue';
import Delete from './components/UI/Delete.vue';
import Carousel from './components/UI/Carousel.vue';
import Phone from './components/UI/Phone.vue';
import Input from './components/UI/Input.vue';
import Radio from './components/UI/Radio.vue';
import Multi from './components/UI/Multi.vue';
import Image from './components/UI/Image.vue';
import Select from './components/UI/Select.vue';
import Checkbox from './components/UI/Checkbox.vue';
import Textarea from './components/UI/Textarea.vue';
import Tags from './components/UI/Tags.vue';
import Form from './components/UI/Form.vue';
import Autofill from './components/UI/Autofill.vue';
import SearchSelect from './components/UI/SearchSelect.vue';
import Modal from './components/UI/Modal.vue';
import Message from './components/UI/Message.vue';
import TermsGate from './components/UI/TermsGate.vue';
import CookieConsent from './components/UI/CookieConsent.vue';
import DateTime from './components/UI/Datetime.vue';
import notify from './utils/notify';
import loading from './utils/loading';
import LoginLayout from './views/layouts/LoginLayout.vue';
import PortalLayout from './views/layouts/PortalLayout.vue';

const Axios = axiosModule.default ?? axiosModule;
const LOGIN_LAYOUT_PAGES = new Set([
    'authentication/Login',
    'authentication/Registration',
    'authentication/Forgot',
    'authentication/Reset',
    'authentication/MFA',
    'Message',
]);
const AUTH_GUEST_ROUTE_NAMES = new Set([
    'login',
    'registration',
    'forgot',
    'reset',
    'mfa',
]);
const ROUTES = {
    login: '/',
    registration: '/registration/:code?',
    forgot: '/forgot',
    reset: '/reset/:token',
    mfa: '/mfa/:token',
    portal: '/portal',
    'user.form': '/user/:id',
    profile: '/profile',
    users: '/users',
    invites: '/invites',
    roles: '/roles',
    permissions: '/permissions',
    'error-logs': '/logs/error',
    settings: '/settings',
    questionnaire: '/questionnaire',
    message: '/message',
};
const ROUTE_META = {
    login: { authentication: false, layout: 'login-layout' },
    registration: { authentication: false, layout: 'login-layout' },
    forgot: { authentication: false, layout: 'login-layout' },
    reset: { authentication: false, layout: 'login-layout' },
    mfa: { authentication: false, layout: 'login-layout' },
    portal: { authentication: true },
    'user.form': { authentication: true, permissions: 'view-users|manage-users' },
    profile: { authentication: true },
    users: { authentication: true, permissions: 'view-users|manage-users' },
    invites: { authentication: true, permissions: 'invite-users' },
    roles: { authentication: true, permissions: 'manage-roles-permissions' },
    permissions: { authentication: true, permissions: 'manage-roles-permissions' },
    'error-logs': { authentication: true, permissions: 'view-logs' },
    settings: { authentication: true, permissions: 'manage-settings' },
    questionnaire: { authentication: true, permissions: 'manage-questionnaire' },
    message: { authentication: false, layout: 'login-layout' },
};
function normalizePath(pathname = '/') {
    if (!pathname) {
        return '/';
    }
    if (pathname.length > 1 && pathname.endsWith('/')) {
        return pathname.slice(0, -1);
    }
    return pathname;
}
function normalizeBaseUrl(url = '/') {
    if (!url) {
        return '/';
    }
    return url.endsWith('/') ? url : `${url}/`;
}
function appendQuery(path, query = {}) {
    const params = new URLSearchParams();
    Object.entries(query ?? {}).forEach(([key, value]) => {
        if (value === null || typeof value === 'undefined' || value === '') {
            return;
        }
        params.set(key, String(value));
    });
    const queryString = params.toString();
    return queryString ? `${path}?${queryString}` : path;
}
function buildPath(name, params = {}) {
    switch (name) {
        case 'login': return '/';
        case 'registration': return params.code ? `/registration/${params.code}` : '/registration';
        case 'forgot': return '/forgot';
        case 'reset': return `/reset/${params.token ?? ''}`;
        case 'mfa': return `/mfa/${params.token ?? ''}`;
        case 'portal': return '/portal';
        case 'user.form': return `/user/${params.id ?? ''}`;
        case 'profile': return '/profile';
        case 'users': return '/users';
        case 'invites': return '/invites';
        case 'roles': return '/roles';
        case 'permissions': return '/permissions';
        case 'error-logs': return '/logs/error';
        case 'settings': return '/settings';
        case 'questionnaire': return '/questionnaire';
        case 'message': return '/message';
        default: return ROUTES[name] ?? '/';
    }
}
function resolveToHref(to) {
    if (typeof to === 'string') {
        return to;
    }
    if (to?.path) {
        return appendQuery(to.path, to.query);
    }
    if (to?.name) {
        return appendQuery(buildPath(to.name, to.params ?? {}), to.query);
    }
    return '/';
}
function parseRouteFromUrl(url) {
    const parsed = new URL(url, window.location.origin);
    const path = normalizePath(parsed.pathname);
    const query = Object.fromEntries(parsed.searchParams.entries());
    const route = {
        name: null,
        path,
        params: {},
        query,
        meta: {},
    };

    if (path === '/' || path === '/login') {
        route.name = 'login';
    } else if (path.startsWith('/registration')) {
        route.name = 'registration';
        const code = path.split('/')[2];
        if (code) {
            route.params.code = code;
        }
    } else if (path === '/forgot') {
        route.name = 'forgot';
    } else if (path.startsWith('/reset/')) {
        route.name = 'reset';
        route.params.token = path.split('/')[2] ?? null;
    } else if (path.startsWith('/mfa/')) {
        route.name = 'mfa';
        route.params.token = path.split('/')[2] ?? null;
    } else if (path === '/portal') {
        route.name = 'portal';
    } else if (path.startsWith('/user/')) {
        route.name = 'user.form';
        route.params.id = path.split('/')[2] ?? null;
    } else if (path === '/profile') {
        route.name = 'profile';
    } else if (path === '/users') {
        route.name = 'users';
    } else if (path === '/invites') {
        route.name = 'invites';
    } else if (path === '/roles') {
        route.name = 'roles';
    } else if (path === '/permissions') {
        route.name = 'permissions';
    } else if (path === '/logs/error') {
        route.name = 'error-logs';
    } else if (path === '/settings') {
        route.name = 'settings';
    } else if (path === '/questionnaire') {
        route.name = 'questionnaire';
    } else if (path === '/message') {
        route.name = 'message';
    }

    // The app's own pages (activities, teams...) aren't named here - they open in the portal layout, so they're portal
    // pages: signed in, and moving between them shows the full-page loader the same as the package's own
    route.meta = route.name ? (ROUTE_META[route.name] ?? {}) : { authentication: true };
    return route;
}
function visit(to, replace = false) {
    const href = resolveToHref(to);
    return router.visit(href, { replace });
}
const routeState = reactive(parseRouteFromUrl(window.location.pathname + window.location.search));
let routeTransitionLoading = false;
router.on('start', (event) => {
    const currentRoute = parseRouteFromUrl(window.location.pathname + window.location.search);
    const targetUrl = event?.detail?.visit?.url ?? currentRoute.path;
    const nextRoute = parseRouteFromUrl(targetUrl);
    const isPortalToPortal = !!currentRoute?.meta?.authentication && !!nextRoute?.meta?.authentication;
    if (!isPortalToPortal) {
        routeTransitionLoading = false;
        return;
    }
    routeTransitionLoading = true;
    store.commit('SET_LOADING', true);
});
router.on('finish', () => {
    // Every finished visit leaves the route matching the address bar - the start-up redirect from /login to the home
    // page doesn't always fire 'navigate', which left $route on the login page
    Object.assign(routeState, parseRouteFromUrl(window.location.pathname + window.location.search));
    if (!routeTransitionLoading) {
        return;
    }
    routeTransitionLoading = false;
    // Held a moment longer (half a second on top of the fade) - so the new page has drawn and loaded its first data
    // before the loader lifts
    setTimeout(() => {
        store.commit('SET_LOADING', false);
    }, 620);
});
router.on('navigate', (event) => {
    Object.assign(routeState, parseRouteFromUrl(event.detail.page.url));
});
const RouterLink = defineComponent({
    name: 'RouterLinkCompat',
    props: {
        to: {
            type: [String, Object],
            required: true,
        },
    },
    setup(props, { slots, attrs }) {
        return () => h(
            Link,
            { ...attrs, href: resolveToHref(props.to) },
            {
                default: () => (slots.default ? slots.default() : []),
            },
        );
    },
});
const axios = Axios.create({
    baseURL: import.meta.env.VITE_API_URL,
    withCredentials: true,
});
const TIMEZONE_SYNC_STORAGE_KEY = 'cuztomisable_timezone_synced_at';
const TIMEZONE_SYNC_INTERVAL_MS = 24 * 60 * 60 * 1000;
async function syncTimezoneIfStale() {
    const lastSynced = Number(localStorage.getItem(TIMEZONE_SYNC_STORAGE_KEY) ?? 0);
    if (Date.now() - lastSynced < TIMEZONE_SYNC_INTERVAL_MS) {
        return;
    }
    try {
        await axios.patch('/settings/timezone', {
            timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
        });
        localStorage.setItem(TIMEZONE_SYNC_STORAGE_KEY, String(Date.now()));
    } catch (err) {
        // Not critical to app boot - just try again next load
        console.warn('[Cuztomisable] Failed to sync timezone:', err);
    }
}
export async function loadCuztomisableApp() {
    let settings = {};
    try {
        const settingsUrl = import.meta.env.VITE_CUZTOMISABLE_SETTINGS || 'cuztomisable/settings';
        const res = await axios.get('/' + settingsUrl.replace(/^\/+/, ''));
        settings = res.data ?? {};
    } catch (err) {
        console.warn('[Cuztomisable] Failed to load settings:', err);
    }
    await createInertiaApp({
        resolve: async (name) => {
            const page = await resolvePageComponent(
                `./views/${name}.vue`,
                import.meta.glob('./views/**/*.vue'),
            );
            if (!page.default.layout) {
                page.default.layout = LOGIN_LAYOUT_PAGES.has(name) ? LoginLayout : PortalLayout;
            }
            return page;
        },
        async setup({ el, App, props, plugin }) {
            Object.assign(routeState, parseRouteFromUrl(props.initialPage.url));
            const app = createApp({
                render: () => h(Fragment, [
                    h(Message),
                    h(TermsGate),
                    h(CookieConsent),
                    h(App, props),
                ]),
            });
            app.use(plugin);
            app.use(store);
            const globalComponents = {
                'cz-table': Table,
                'cz-loading': Loading,
                'cz-form': Form,
                'cz-carousel': Carousel,
                'cz-input': Input,
                'cz-address': Address,
                'cz-phone': Phone,
                'cz-radio': Radio,
                'cz-multi': Multi,
                'cz-checkbox': Checkbox,
                'cz-upload': Upload,
                'cz-column-chart': ColumnChart,
                'cz-stat-tile': StatTile,
                'cz-select': Select,
                'cz-tags': Tags,
                'cz-textarea': Textarea,
                'cz-message': Message,
                'cz-modal': Modal,
                'cz-image': Image,
                'cz-autofill': Autofill,
                'cz-search-select': SearchSelect,
                'cz-delete': Delete,
                'cz-datetime': DateTime,
            };
            Object.entries(globalComponents).forEach(([name, comp]) => {
                app.component(name, comp);
            });
            app.component('router-link', RouterLink);
            Object.defineProperty(app.config.globalProperties, '$route', {
                get: function() {
                    return routeState;
                },
            });
            app.config.globalProperties.$router = {
                push: function(to) {
                    return visit(to, false);
                },
                replace: function(to) {
                    return visit(to, true);
                },
                back: function() {
                    if (window.history.length > 1) {
                        window.history.back();
                        return;
                    }
                    visit('/');
                },
            };
            app.config.globalProperties.$notify = notify;
            app.config.globalProperties.$message = notify;
            app.provide('notify', notify);
            app.provide('message', notify);
            app.config.globalProperties.$loading = loading;
            app.provide('loading', loading);
            store.$cuztomisable = app.config.globalProperties.$cuztomisable = settings;
            app.config.globalProperties.$url = normalizeBaseUrl(import.meta.env.VITE_URL);
            app.config.globalProperties.$timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
            app.mixin({
                data: function() {
                    return {
                        width: window.innerWidth,
                        yesOrNo: [{ value: '1', text: 'Yes'}, { value: '0', text: 'No'}],
                    };
                },
                created: function() {
                    window.addEventListener('resize', this.onResize);
                },
                unmounted: function() {
                    window.removeEventListener('resize', this.onResize);
                },
                methods: {
                    copyToClipboard: function(text) {
                        navigator.clipboard.writeText(text).then(() => {
                            console.log('Copied to clipboard:', text)
                        }).catch(err => {
                            console.error('Failed to copy:', err)
                        });
                    },
                    breakpoint: function(type) {
                        return (type === 'lg' && this.width >= 992)
                            || (type === 'md' && this.width >= 768)
                            || (type === 'sm' && this.width < 768);
                    },
                    onResize: function() {
                        this.width = window.innerWidth;
                    },
                    clone: function(value) {
                        return JSON.parse(JSON.stringify(value));
                    },
                    usernameLabel: function() {
                        try {
                            const loginWith = this.$cuztomisable?.login_with ?? [];
                            return loginWith.phone
                                ? (loginWith.email ? 'Email Address or Phone Number' : 'Phone Number')
                                : (loginWith.email ? 'Email Address' : 'Username');
                        } catch {
                            return 'Email Address';
                        }
                    },
                    formatPhone: function(value, code = '') {
                        if (code === '' && value?.includes('+')) {
                            const parts = value.split(' ');
                            code = parts[0].replace('+', '');
                            value = parts[1];
                        }
                        const format = '(XXX) XXX-XXXX';
                        if (!value) {
                            return value;
                        }
                        const digits = value.replace(/\D/g, '');
                        let formatted = '', i = 0;
                        for (const c of format) {
                            formatted += c === 'X' ? (digits[i++] ?? '') : c;
                            if (i >= digits.length) {
                                break;
                            }
                        }
                        return (code ? `+${code} ` : '') + formatted;
                    },
                    formatDate: function(input, type = 'en-US', options = {}) {
                        if (!input) {
                            return '';
                        }
                        const normalized = input.replace(' ', 'T').replace('Z', '') + 'Z';
                        const date = new Date(normalized);
                        if (isNaN(date.getTime())) {
                            return input;
                        }
                        const hasTime = /\d{2}:\d{2}/.test(input);
                        const defaults = hasTime
                            ? { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', timeZoneName: 'short' }
                            : { year: 'numeric', month: 'short', day: 'numeric' };
                        return new Intl.DateTimeFormat(type, { ...defaults, ...options }).format(date);
                    },
                    appendIndexedValues: function(fd, list, field) {
                        let i = 0;
                        for (const [key, val] of Object.entries(list)) {
                            if (val !== false) fd.append(`${field}[${i++}]`, key);
                        }
                        return fd;
                    },
                    cleanFormData: function(fd) {
                        const cleaned = new FormData();
                        for (const [k, v] of fd.entries()) {
                            const val = (typeof v === 'string' && ['null', 'undefined'].includes(v.toLowerCase())) || v == null ? '' : v;
                            cleaned.append(k, val);
                        }
                        return cleaned;
                    },
                    goBack: function() {
                        window.history.length > 1 ? window.history.back() : visit('/');
                    },
                },
            });
            await store.dispatch('checkAuth');
            // A manual override (timezone_auto === false) sticks until reset back to Automatic -
            // the periodic sync must not silently overwrite that choice.
            if (store.state.authenticated && store.state.user?.timezone_auto !== false) {
                // Fire-and-forget - a stale timezone shouldn't block the app from mounting
                syncTimezoneIfStale();
            }
            app.mount(el);
            if (store.state.authenticated && AUTH_GUEST_ROUTE_NAMES.has(routeState.name)) {
                // Must happen after mount - router.visit() reads Inertia's page state,
                // which is only initialized once the App component has been mounted.
                // Signed-in users landing on login/registration go to the app's home page (VITE_APP_HOME)
                await visit(import.meta.env.VITE_APP_HOME ?? '/portal', true);
            }
            return { app, store };
        },
    });
}

loadCuztomisableApp();