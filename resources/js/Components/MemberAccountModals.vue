<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    passwordMember: {
        type: Object,
        default: null,
    },
    activationMember: {
        type: Object,
        default: null,
    },
    deleteMember: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['closePassword', 'closeActivation', 'closeDelete']);

const showPasswords = ref(false);
const passwordForm = useForm({
    password: '',
    password_confirmation: '',
});
const actionForm = useForm({});

watch(
    () => props.passwordMember,
    (member) => {
        if (member) {
            showPasswords.value = false;
            passwordForm.reset();
            passwordForm.clearErrors();
        }
    },
);

const submitPasswordChange = () => {
    if (!props.passwordMember) {
        return;
    }

    passwordForm.patch(`/members/${props.passwordMember.id}/password`, {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
            emit('closePassword');
        },
    });
};

const submitActivationToggle = () => {
    if (!props.activationMember) {
        return;
    }

    const endpoint = props.activationMember.is_deactivated
        ? `/members/${props.activationMember.id}/activate`
        : `/members/${props.activationMember.id}/deactivate`;

    actionForm.patch(endpoint, {
        preserveScroll: true,
        onSuccess: () => {
            emit('closeActivation');
        },
    });
};

const submitDeleteAccount = () => {
    if (!props.deleteMember) {
        return;
    }

    actionForm.delete(`/members/${props.deleteMember.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            emit('closeDelete');
        },
    });
};
</script>

<template>
    <div
        v-if="passwordMember"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
    >
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Change Account Password</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ passwordMember.name }} · {{ passwordMember.member_code }}
                    </p>
                </div>
                <button
                    type="button"
                    class="text-slate-500 hover:text-slate-800 text-xs font-semibold uppercase tracking-wide cursor-pointer"
                    @click="emit('closePassword')"
                >
                    Close
                </button>
            </div>

            <form class="p-6 space-y-4" @submit.prevent="submitPasswordChange">
                <div class="rounded-lg border border-sky-200 bg-sky-50/70 px-3.5 py-2.5 text-xs text-sky-900">
                    Account email: <span class="font-semibold">{{ passwordMember.email }}</span>. Saving a new password revokes active login sessions for this user.
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                            New Password *
                        </label>
                        <button
                            type="button"
                            class="text-[11px] font-medium text-sky-700 hover:underline cursor-pointer"
                            @click="showPasswords = !showPasswords"
                        >
                            {{ showPasswords ? 'Hide' : 'Show' }}
                        </button>
                    </div>
                    <input
                        v-model="passwordForm.password"
                        :type="showPasswords ? 'text' : 'password'"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Minimum 8 characters"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                    <div v-if="passwordForm.errors.password" class="text-xs text-rose-700 mt-1">
                        {{ passwordForm.errors.password }}
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">
                        Confirm New Password *
                    </label>
                    <input
                        v-model="passwordForm.password_confirmation"
                        :type="showPasswords ? 'text' : 'password'"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Re-enter new password"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                    <button
                        type="button"
                        class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                        @click="emit('closePassword')"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="passwordForm.processing"
                        class="px-4 py-2 rounded-lg bg-[#0B1324] text-white text-xs font-semibold hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                    >
                        Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div
        v-if="activationMember"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
    >
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <h2 class="text-base font-semibold text-slate-900">
                    {{ activationMember.is_deactivated ? 'Reactivate Account' : 'Deactivate Account' }}
                </h2>
                <button
                    type="button"
                    class="text-slate-500 hover:text-slate-800 text-xs font-semibold uppercase tracking-wide cursor-pointer"
                    @click="emit('closeActivation')"
                >
                    Close
                </button>
            </div>

            <div class="p-6 space-y-4">
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-3 text-xs space-y-1">
                    <div class="font-semibold text-slate-900 text-sm">{{ activationMember.name }}</div>
                    <div class="text-slate-600 font-mono">{{ activationMember.member_code }} · {{ activationMember.email }}</div>
                </div>

                <p
                    v-if="!activationMember.is_deactivated"
                    class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3.5 py-2.5 leading-relaxed"
                >
                    Deactivating this account signs the patron out immediately, prevents logging in or requesting books, and keeps existing loan history intact until reactivated.
                </p>

                <p
                    v-else
                    class="text-xs text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3.5 py-2.5 leading-relaxed"
                >
                    Reactivating restores <span class="font-semibold">Active</span> standing and allows the patron to sign in and borrow books again.
                </p>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                    <button
                        type="button"
                        class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                        @click="emit('closeActivation')"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        :disabled="actionForm.processing"
                        class="px-4 py-2 rounded-lg text-white text-xs font-semibold disabled:opacity-50 cursor-pointer"
                        :class="
                            activationMember.is_deactivated
                                ? 'bg-emerald-700 hover:bg-emerald-800'
                                : 'bg-amber-600 hover:bg-amber-700'
                        "
                        @click="submitActivationToggle"
                    >
                        {{ activationMember.is_deactivated ? 'Reactivate Account' : 'Deactivate Account' }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div
        v-if="deleteMember"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-4"
    >
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <h2 class="text-base font-semibold text-rose-800">Delete Member Account</h2>
                <button
                    type="button"
                    class="text-slate-500 hover:text-slate-800 text-xs font-semibold uppercase tracking-wide cursor-pointer"
                    @click="emit('closeDelete')"
                >
                    Close
                </button>
            </div>

            <div class="p-6 space-y-4">
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-3 text-xs space-y-1">
                    <div class="font-semibold text-slate-900 text-sm">{{ deleteMember.name }}</div>
                    <div class="text-slate-600 font-mono">{{ deleteMember.member_code }} · {{ deleteMember.email }}</div>
                </div>

                <p class="text-xs text-rose-800 bg-rose-50 border border-rose-200 rounded-lg px-3.5 py-2.5 leading-relaxed">
                    This permanently removes the member profile and linked client login account. Accounts with active or pending unreturned books cannot be deleted.
                </p>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                    <button
                        type="button"
                        class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                        @click="emit('closeDelete')"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        :disabled="actionForm.processing"
                        class="px-4 py-2 rounded-lg bg-rose-700 text-white text-xs font-semibold hover:bg-rose-800 disabled:opacity-50 cursor-pointer"
                        @click="submitDeleteAccount"
                    >
                        Delete Account
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
