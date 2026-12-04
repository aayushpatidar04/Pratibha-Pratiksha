<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import Badge from '@/Components/Badge.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { MessageCircle, Send, Phone, Users, CheckCircle2, Copy, FileText } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps({ recentMessages: Array, setting: Object, metaTemplate: Object });

const form = useForm({ recipient_type: 'individual', recipient_phone: '', content: '' });

const send = () => form.post('/whatsapp', { onSuccess: () => { form.reset('content', 'recipient_phone'); } });

const statusColor = { sent: 'green', delivered: 'green', read: 'blue', failed: 'red', scheduled: 'amber' };

const copied = ref('');
const copyText = async (text, key) => {
    try {
        await navigator.clipboard.writeText(text);
        copied.value = key;
        setTimeout(() => { copied.value = ''; }, 2000);
    } catch (e) { /* clipboard unavailable */ }
};
</script>

<template>
    <Head title="WhatsApp" />
    <AuthenticatedLayout>
        <template #header>WhatsApp Communication</template>

        <div class="space-y-5">
            <div>
                <h1 class="text-2xl font-bold text-clay-900 flex items-center gap-2">
                    <MessageCircle class="h-6 w-6 text-brand-blue-600" /> WhatsApp Communication
                </h1>
                <p class="text-sm text-clay-700 mt-0.5">Send messages to residents and parents via WhatsApp</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <div class="lg:col-span-2 clay-card p-5">
                    <h2 class="text-sm font-semibold text-clay-900 mb-4 flex items-center gap-2">
                        <Send class="h-4 w-4 text-brand-blue-600" /> Send Message
                    </h2>

                    <form @submit.prevent="send" class="space-y-4">
                        <div>
                            <InputLabel value="Recipient Type" />
                            <div class="flex gap-2">
                                <button type="button" @click="form.recipient_type = 'individual'"
                                    class="px-3 py-1.5 text-sm rounded-clay-lg border flex items-center gap-1.5"
                                    :class="form.recipient_type === 'individual' ? 'clay-btn-primary' : 'clay-btn-secondary'">
                                    <Phone class="h-3.5 w-3.5" /> Individual
                                </button>
                                <button type="button" @click="form.recipient_type = 'all_residents'"
                                    class="px-3 py-1.5 text-sm rounded-clay-lg border flex items-center gap-1.5"
                                    :class="form.recipient_type === 'all_residents' ? 'clay-btn-primary' : 'clay-btn-secondary'">
                                    <Users class="h-3.5 w-3.5" /> All Residents
                                </button>
                                <button type="button" @click="form.recipient_type = 'all_parents'"
                                    class="px-3 py-1.5 text-sm rounded-clay-lg border flex items-center gap-1.5"
                                    :class="form.recipient_type === 'all_parents' ? 'clay-btn-primary' : 'clay-btn-secondary'">
                                    <Users class="h-3.5 w-3.5" /> All Parents
                                </button>
                            </div>
                        </div>

                        <div v-if="form.recipient_type === 'individual'">
                            <InputLabel value="Phone Number *" />
                            <TextInput v-model="form.recipient_phone" placeholder="+91 98765 43210" />
                        </div>

                        <div>
                            <InputLabel value="Message *" />
                            <textarea v-model="form.content" rows="5" required
                                class="w-full rounded-clay-sm border-clay-300 text-sm clay-input"
                                placeholder="Type your message..."></textarea>
                        </div>

                        <PrimaryButton :disabled="form.processing" type="submit">
                            {{ form.processing ? 'Sending...' : 'Send Message' }}
                        </PrimaryButton>
                    </form>
                </div>

                <div class="space-y-5">
                    <div class="clay-card p-5">
                        <h2 class="text-sm font-semibold text-clay-900 mb-4">Gateway Status</h2>
                        <div v-if="setting" class="space-y-2 text-sm">
                            <p class="flex items-center gap-2 text-brand-green-600">
                                <CheckCircle2 class="h-4 w-4" /> {{ setting.status }}
                            </p>
                            <p class="text-clay-700">{{ setting.phone_number }}</p>
                            <p class="text-xs text-clay-600">{{ setting.messages_sent_today }} messages sent today</p>
                        </div>
                        <p v-else class="text-sm text-clay-600">No WhatsApp gateway connected yet. Configure the Meta WhatsApp provider in <code>.env</code> to enable live sending.</p>
                    </div>

                    <div v-if="metaTemplate" class="clay-card p-5">
                        <h2 class="text-sm font-semibold text-clay-900 mb-1 flex items-center gap-2">
                            <FileText class="h-4 w-4 text-brand-blue-600" /> Meta Leave Template
                        </h2>
                        <p class="text-xs text-clay-600 mb-3">Create this template in Meta WhatsApp Manager (Utility category).</p>

                        <dl class="space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-clay-600">Template name</dt>
                                <dd class="flex items-center gap-1">
                                    <code class="px-1.5 py-0.5 bg-clay-100 rounded">{{ metaTemplate.template_name }}</code>
                                    <button type="button" @click="copyText(metaTemplate.template_name, 'name')" class="text-brand-blue-600 hover:underline">
                                        {{ copied === 'name' ? 'Copied' : 'Copy' }}
                                    </button>
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-clay-600">Language</dt>
                                <dd><code class="px-1.5 py-0.5 bg-clay-100 rounded">{{ metaTemplate.template_language }}</code></dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-clay-600">Category</dt>
                                <dd><Badge color="blue">{{ metaTemplate.category }}</Badge></dd>
                            </div>
                        </dl>

                        <div class="mt-3 pt-3 border-t border-clay-200">
                            <p class="text-xs text-clay-600 mb-1">URL button input (both buttons):</p>
                            <div class="flex items-center gap-1">
                                <code class="flex-1 px-1.5 py-1 bg-clay-100 rounded text-[10px] break-all">{{ metaTemplate.button_url_input }}</code>
                                <button type="button" @click="copyText(metaTemplate.button_url_input, 'url')" class="text-brand-blue-600 hover:underline text-xs shrink-0">
                                    {{ copied === 'url' ? 'Copied' : 'Copy' }}
                                </button>
                            </div>
                            <p class="text-[10px] text-clay-500 mt-2">Approve: <code>{{ metaTemplate.approve_route }}</code></p>
                            <p class="text-[10px] text-clay-500">Reject: <code>{{ metaTemplate.reject_route }}</code></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="clay-card overflow-hidden">
                <div class="px-5 py-3 border-b border-clay-200">
                    <h2 class="text-sm font-semibold text-clay-900">Recent Messages</h2>
                </div>
                <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-sm">
                    <thead class="bg-clay-50 text-clay-700 text-xs uppercase">
                        <tr>
                            <th class="text-left px-4 py-2">To</th>
                            <th class="text-left px-4 py-2">Message</th>
                            <th class="text-left px-4 py-2">Status</th>
                            <th class="text-left px-4 py-2">Sent</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-clay-200">
                        <tr v-for="m in recentMessages" :key="m.id">
                            <td class="px-4 py-2 text-clay-700">{{ m.recipient_phone }}</td>
                            <td class="px-4 py-2 text-clay-700 truncate max-w-xs">{{ m.content }}</td>
                            <td class="px-4 py-2">
                                <Badge :color="statusColor[m.status]">{{ m.status }}</Badge>
                            </td>
                            <td class="px-4 py-2 text-xs text-clay-600">{{ m.sent_at ? new Date(m.sent_at).toLocaleString() : '—' }}</td>
                        </tr>
                        <tr v-if="!recentMessages.length">
                            <td colspan="4" class="px-4 py-8 text-center text-clay-600">No messages sent yet</td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>