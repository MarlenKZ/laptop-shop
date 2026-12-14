<script setup>
defineProps({
    open: Boolean,
    imageUrl: String,
    whatsappUrl: String,
});

const emit = defineEmits(['close', 'download']);
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-lg text-gray-900">Чек сформирован</h3>
                <button @click="emit('close')" class="text-gray-400 hover:text-gray-700 cursor-pointer">✕</button>
            </div>

            <div class="border border-gray-200 rounded-xl overflow-hidden max-h-72 overflow-y-auto bg-gray-50 p-2">
                <img :src="imageUrl" alt="Чек заказа" class="w-full rounded-lg">
            </div>

            <div class="flex flex-col gap-2">
                <button @click="emit('download')"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-xl text-sm font-medium transition cursor-pointer">
                    Скачать картинку-чек (PNG)
                </button>

                <a v-if="whatsappUrl"
                   :href="whatsappUrl"
                   target="_blank"
                   class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-2.5 rounded-xl text-sm font-medium text-center transition">
                    Отправить продавцу в WhatsApp
                </a>
            </div>
        </div>
    </div>
</template>

<style scoped>

</style>
