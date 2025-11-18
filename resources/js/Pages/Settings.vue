<template>
    <AppLayout title="Settings">
        <div class="py-12">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-indigo-500 to-purple-600">
                        <h3 class="text-xl font-semibold text-white flex items-center">
                            <svg class="h-6 w-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            Настройки Яндекс.Карт
                        </h3>
                        <p class="mt-1 text-sm text-indigo-100">
                            Настройте интеграцию с Яндекс.Картами
                        </p>
                    </div>

                    <form @submit.prevent="submit" class="p-6">
                        <!-- Success Message -->
                        <div v-if="$page.props.flash?.success" class="mb-6 rounded-md bg-green-50 p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-green-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm font-medium text-green-800">
                                        {{ $page.props.flash.success }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Instructions -->
                        <div class="mb-6 bg-blue-50 border-l-4 border-blue-400 p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-blue-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                            <p class="text-sm text-blue-700">
                                <strong>Как получить URL Яндекс.Карт:</strong>
                            </p>
                            <ol class="mt-2 text-sm text-blue-700 list-decimal list-inside space-y-1">
                                <li>Перейдите на Яндекс.Карты и найдите вашу организацию</li>
                                <li>Нажмите на вкладку "Отзывы"</li>
                                <li>Скопируйте полный URL из адресной строки</li>
                                <li>Пример: https://yandex.ru/maps/org/samoye_populyarnoye_kafe/1010501395/reviews/</li>
                            </ol>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-6">
                            <div>
                                <label for="yandex_url" class="block text-sm font-medium text-gray-700 mb-2">
                                    URL Яндекс.Карт
                                </label>
                                <div class="mt-1 relative rounded-md shadow-sm">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
                                        </svg>
                                    </div>
                                    <input
                                        id="yandex_url"
                                        v-model="form.yandex_url"
                                        type="url"
                                        name="yandex_url"
                                        class="block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                        :class="{ 'border-red-500': form.errors.yandex_url }"
                                        placeholder="https://yandex.ru/maps/org/your_org_name/123456789/reviews/"
                                    />
                                </div>
                                <p v-if="form.errors.yandex_url" class="mt-2 text-sm text-red-600">
                                    {{ form.errors.yandex_url }}
                                </p>
                                <p v-else class="mt-2 text-sm text-gray-500">
                                    Введите полный URL страницы с отзывами вашей организации на Яндекс.Картах
                                </p>
                            </div>

                            <div class="pt-5 border-t border-gray-200">
                                <div class="flex justify-end space-x-3">
                                    <a
                                        :href="route('dashboard')"
                                        class="inline-flex justify-center py-2 px-4 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                                    >
                                        Отмена
                                    </a>
                                    <button
                                        type="submit"
                                        :disabled="form.processing"
                                        class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        {{ form.processing ? 'Сохранение...' : 'Сохранить настройки' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Current Settings Display -->
                <div v-if="settings" class="mt-6 bg-white shadow-lg rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h4 class="text-lg font-medium text-gray-900">Текущие настройки</h4>
                    </div>
                    <div class="px-6 py-4">
                        <dl class="grid grid-cols-1 gap-4">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Настроенный URL</dt>
                                <dd class="mt-1 text-sm text-gray-900 break-all">{{ settings.yandex_url || 'Не указан' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">ID организации</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ settings.organization_id || 'Не извлечен' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Последнее обновление</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ formatDate(settings.updated_at) }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    settings: {
        type: Object,
        default: null,
    },
});

const form = useForm({
    yandex_url: props.settings?.yandex_url || '',
});

const submit = () => {
    form.post(route('settings.update'));
};

const formatDate = (dateString) => {
    if (!dateString) return 'N/A';
    return new Date(dateString).toLocaleString();
};
</script>

