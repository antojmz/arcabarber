<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { distributeDiscount } from '@/lib/discount';
import { formatMoney } from '@/lib/money';
import { index, store, update } from '@/routes/admin/promotions';
import type { DiscountType } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Promociones', href: index() },
            { title: 'Formulario', href: '#' },
        ],
    },
});

const props = defineProps<{
    promotion: {
        id: number;
        name: string;
        discount_type: DiscountType;
        discount_value: string;
        starts_on: string | null;
        ends_on: string | null;
        is_active: boolean;
    } | null;
}>();

const form = useForm({
    name: props.promotion?.name ?? '',
    discount_type:
        props.promotion?.discount_type ?? ('percentage' as DiscountType),
    discount_value: props.promotion
        ? Number(props.promotion.discount_value)
        : (undefined as number | undefined),
    starts_on: props.promotion?.starts_on ?? '',
    ends_on: props.promotion?.ends_on ?? '',
    is_active: props.promotion?.is_active ?? true,
});

const isPercentage = computed(() => form.discount_type === 'percentage');

const exampleDiscount = computed(
    () =>
        distributeDiscount([20000], {
            discount_type: form.discount_type,
            discount_value: form.discount_value ?? 0,
        })[0],
);

function submit() {
    form.transform((data) => ({
        ...data,
        starts_on: data.starts_on || null,
        ends_on: data.ends_on || null,
    })).submit(props.promotion ? update(props.promotion.id) : store());
}
</script>

<template>
    <Head :title="promotion ? `Editar ${promotion.name}` : 'Nueva promoción'" />

    <div class="max-w-2xl p-4 md:p-6">
        <Heading
            :title="promotion ? `Editar ${promotion.name}` : 'Nueva promoción'"
            description="Modificar la promoción no altera los servicios ya registrados."
        />

        <form class="space-y-6" @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="name">Nombre</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        required
                        maxlength="50"
                        placeholder="Ej: Lunes de corte"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="discount_type">Tipo de descuento</Label>
                    <NativeSelect
                        id="discount_type"
                        v-model="form.discount_type"
                    >
                        <option value="percentage">Porcentaje</option>
                        <option value="fixed">Monto fijo</option>
                    </NativeSelect>
                    <InputError :message="form.errors.discount_type" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="discount_value">
                        {{ isPercentage ? 'Descuento (%)' : 'Descuento ($)' }}
                    </Label>
                    <Input
                        id="discount_value"
                        v-model.number="form.discount_value"
                        type="number"
                        inputmode="decimal"
                        min="0"
                        :max="isPercentage ? 100 : undefined"
                        :step="isPercentage ? 0.01 : 100"
                        required
                    />
                    <p class="text-xs text-muted-foreground">
                        Ej: un servicio de {{ formatMoney(20000) }} queda en
                        {{ formatMoney(20000 - exampleDiscount) }}.
                    </p>
                    <InputError :message="form.errors.discount_value" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="starts_on">
                        Desde
                        <span class="font-normal text-muted-foreground"
                            >(opcional)</span
                        >
                    </Label>
                    <Input
                        id="starts_on"
                        v-model="form.starts_on"
                        type="date"
                    />
                    <InputError :message="form.errors.starts_on" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="ends_on">
                        Hasta
                        <span class="font-normal text-muted-foreground"
                            >(opcional)</span
                        >
                    </Label>
                    <Input
                        id="ends_on"
                        v-model="form.ends_on"
                        type="date"
                        :min="form.starts_on || undefined"
                    />
                    <InputError :message="form.errors.ends_on" />
                </div>
                <div class="flex items-center gap-3 sm:col-span-2">
                    <Checkbox id="is_active" v-model="form.is_active" />
                    <Label for="is_active">Disponible para registrar</Label>
                </div>
            </div>

            <div class="flex gap-3">
                <Button type="submit" :disabled="form.processing"
                    >Guardar</Button
                >
                <Button variant="outline" as-child>
                    <Link :href="index()">Cancelar</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
