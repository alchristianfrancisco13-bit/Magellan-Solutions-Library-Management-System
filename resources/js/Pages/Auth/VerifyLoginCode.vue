<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import ThemeToggle from '../../Components/ThemeToggle.vue';
import magellanIcon from '../../../images/magellan-icon.png';

const props = defineProps({
    email: {
        type: String,
        required: true,
    },
    expiresAt: {
        type: Number,
        required: true,
    },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashError = computed(() => page.props.flash?.error ?? null);

const secondsRemaining = ref(Math.max(0, props.expiresAt - Math.floor(Date.now() / 1000)));
const resendCooldown = ref(0);
let timerId = null;

const updateTimers = () => {
    secondsRemaining.value = Math.max(0, props.expiresAt - Math.floor(Date.now() / 1000));
    if (resendCooldown.value > 0) {
        resendCooldown.value -= 1;
    }
};

watch(
    () => props.expiresAt,
    (next) => {
        secondsRemaining.value = Math.max(0, next - Math.floor(Date.now() / 1000));
    },
);

onMounted(() => {
    timerId = window.setInterval(updateTimers, 1000);
});

onBeforeUnmount(() => {
    if (timerId !== null) {
        window.clearInterval(timerId);
    }
});

const formattedCountdown = computed(() => {
    const mins = Math.floor(secondsRemaining.value / 60);
    const secs = secondsRemaining.value % 60;

    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

const form = useForm({
    code: '',
});

const resendForm = useForm({});

const sanitizeCode = (event) => {
    form.code = event.target.value.replace(/\D+/g, '').slice(0, 6);
};

const submit = () => {
    form.post('/login/code', {
        onError: () => form.reset('code'),
    });
};

const resendCode = () => {
    if (resendCooldown.value > 0 || resendForm.processing) {
        return;
    }

    resendForm.post('/login/code/resend', {
        preserveScroll: true,
        onSuccess: () => {
            resendCooldown.value = 30;
            form.clearErrors();
        },
    });
};

const cancelChallenge = () => {
    router.post('/login/code/cancel');
};
</script>

<template>
    <div class="min-h-screen bg-[#050C18] relative flex items-center justify-center p-4 sm:p-6 lg:p-10 overflow-hidden">
        <Head title="Enter Login Code" />

        <div
            class="pointer-events-none fixed inset-0 opacity-25"
            style="background-image: radial-gradient(rgba(56, 189, 248, 0.28) 1px, transparent 1px); background-size: 28px 28px;"
        />
        <div class="pointer-events-none fixed -top-40 -left-32 w-[34rem] h-[34rem] rounded-full bg-sky-500/20 blur-[120px]" />
        <div class="pointer-events-none fixed -bottom-40 -right-32 w-[34rem] h-[34rem] rounded-full bg-cyan-400/15 blur-[120px]" />

        <div class="relative z-10 w-full max-w-5xl rounded-3xl overflow-hidden shadow-[0_30px_90px_rgba(0,0,0,0.55)] ring-1 ring-white/15 grid grid-cols-1 md:grid-cols-12 bg-white">
            <div class="md:col-span-5 bg-gradient-to-br from-[#071426] via-[#0C2342] to-[#08172E] text-white p-7 sm:p-9 flex flex-col justify-between relative overflow-hidden">
                <div class="pointer-events-none absolute -right-24 -bottom-24 w-80 h-80 rounded-full border border-sky-400/15" />
                <img
                    :src="magellanIcon"
                    alt=""
                    aria-hidden="true"
                    class="pointer-events-none select-none absolute -right-16 -bottom-16 w-72 h-72 opacity-[0.11]"
                />

                <div class="relative z-10 flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-full bg-white p-1.5 shadow-[0_0_24px_rgba(56,189,248,0.35)] ring-2 ring-sky-400/50 flex items-center justify-center shrink-0">
                        <img
                            :src="magellanIcon"
                            alt="Magellan Solutions"
                            class="w-full h-full object-contain"
                        />
                    </div>
                    <div>
                        <div class="text-base font-bold tracking-tight">
                            <span class="text-sky-400">magellan</span> <span class="text-white">solutions</span>
                        </div>
                        <div class="text-[11px] text-slate-300/80 italic">See The Future Your Way</div>
                    </div>
                </div>

                <div class="relative z-10 my-8 md:my-0 space-y-4">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-400/10 border border-sky-400/30 text-[11px] font-semibold tracking-wide uppercase text-sky-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-400 animate-pulse" />
                        2-Step Verification
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight leading-tight">
                        <span class="bg-gradient-to-r from-white via-sky-100 to-cyan-300 bg-clip-text text-transparent">
                            Check your inbox for your login code.
                        </span>
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-300/90 leading-relaxed">
                        To keep your borrowing history and member profile secure, every client sign-in requires a one-time 6-digit email code.
                    </p>
                </div>

                <div class="relative z-10 text-[11px] text-slate-400 flex items-center justify-between border-t border-white/10 pt-4">
                    <span>Magellan Solutions</span>
                    <span>Email OTP Security</span>
                </div>
            </div>

            <div class="md:col-span-7 bg-white p-7 sm:p-10 flex flex-col justify-center">
                <div class="max-w-md w-full mx-auto space-y-6">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-sky-700 bg-sky-50 border border-sky-200 px-3 py-1 rounded-full whitespace-nowrap">
                            Email Code Verification
                        </span>
                        <ThemeToggle compact />
                    </div>

                    <div>
                        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Enter 6-Digit Code</h2>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            We sent a one-time sign-in code to
                            <span class="font-semibold text-slate-800">{{ email }}</span>.
                            <span class="ml-1 font-mono text-sky-700">
                                ({{ secondsRemaining > 0 ? `Expires in ${formattedCountdown}` : 'Expired' }})
                            </span>
                        </p>
                    </div>

                    <div
                        v-if="flashSuccess"
                        class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-900"
                    >
                        {{ flashSuccess }}
                    </div>

                    <div
                        v-if="flashError"
                        class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-900"
                    >
                        {{ flashError }}
                    </div>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div>
                            <label for="code" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                6-Digit Verification Code *
                            </label>
                            <input
                                id="code"
                                :value="form.code"
                                type="text"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                maxlength="6"
                                required
                                autofocus
                                placeholder="000000"
                                class="w-full rounded-xl border border-slate-300 bg-slate-50/50 px-4 py-3 text-center font-mono text-2xl font-bold tracking-[0.45em] text-slate-900 placeholder:text-slate-300 focus:bg-white"
                                @input="sanitizeCode"
                            />
                            <div v-if="form.errors.code" class="text-xs text-rose-700 mt-1.5">
                                {{ form.errors.code }}
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing || form.code.length !== 6 || secondsRemaining === 0"
                            class="w-full px-4 py-3 rounded-xl bg-gradient-to-r from-[#0A1628] via-[#0F2A4D] to-sky-700 text-white text-sm font-semibold hover:brightness-110 disabled:opacity-50 cursor-pointer transition-all shadow-[0_8px_22px_rgba(12,74,110,0.32)]"
                        >
                            {{ form.processing ? 'Verifying...' : 'Verify Code & Sign In' }}
                        </button>
                    </form>

                    <div class="pt-4 border-t border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <button
                            type="button"
                            :disabled="resendCooldown > 0 || resendForm.processing"
                            class="font-semibold text-sky-700 hover:underline disabled:text-slate-400 disabled:no-underline cursor-pointer text-left"
                            @click="resendCode"
                        >
                            <span v-if="resendForm.processing">Sending new code...</span>
                            <span v-else-if="resendCooldown > 0">Resend code in {{ resendCooldown }}s</span>
                            <span v-else>Didn't receive a code? Resend</span>
                        </button>

                        <button
                            type="button"
                            class="font-semibold text-slate-500 hover:text-slate-900 hover:underline cursor-pointer text-left sm:text-right"
                            @click="cancelChallenge"
                        >
                            &larr; Use a different account
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
