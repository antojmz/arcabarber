<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import type { RouteDefinition } from '@/wayfinder';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { distributeDiscount, formatDiscount } from '@/lib/discount';
import { formatMoney, formatPercent } from '@/lib/money';
import { calculateRevenueSplit } from '@/lib/revenueSplit';
import { calculateTip, tipPercentages } from '@/lib/tip';
import type {
    BarberOption,
    PaymentMethodOption,
    PromotionOption,
    ServiceOption,
    Transaction,
} from '@/types';

const props = defineProps<{
    action: RouteDefinition<'post' | 'put'>;
    services: ServiceOption[];
    paymentMethods: PaymentMethodOption[];
    promotions: PromotionOption[];
    barbers: BarberOption[];
    currentBarber: BarberOption | null;
    transaction?: Transaction;
    submitLabel: string;
}>();

const isAdmin = computed(() => props.currentBarber === null);

type ServiceLine = { service_id: number; amount: number | undefined };

// Service amounts are edited before the promotion discount.
const form = useForm({
    barber_id: props.transaction?.barber_id ?? (null as number | null),
    services: (props.transaction?.items.map((item) => ({
        service_id: item.service_id,
        amount: item.amount + item.discount_amount,
    })) ?? []) as ServiceLine[],
    payment_method_id:
        props.transaction?.payment_method_id ?? (null as number | null),
    promotion_id: props.transaction?.promotion_id ?? (null as number | null),
    tip: props.transaction?.tip ?? (undefined as number | undefined),
    notes: props.transaction?.notes ?? '',
    performed_at: props.transaction?.performed_at.slice(0, 16) ?? '',
});

// Chosen tip percentage; null when the tip is "Sin propina" or a manual amount.
const tipPercentage = ref<number | null>(null);

function chooseTipPercentage(percentage: number | null) {
    tipPercentage.value = percentage;
    form.tip =
        percentage === null ? 0 : calculateTip(netAmount.value, percentage);
}

const lines = computed(() =>
    form.services.flatMap((line) => {
        const service = props.services.find(
            (service) => service.id === line.service_id,
        );

        return service ? [{ line, service }] : [];
    }),
);
const selectedMethod = computed(() =>
    props.paymentMethods.find((method) => method.id === form.payment_method_id),
);
const selectedPromotion = computed(() =>
    props.promotions.find((promotion) => promotion.id === form.promotion_id),
);
const selectedBarber = computed(() =>
    isAdmin.value
        ? props.barbers.find((barber) => barber.id === form.barber_id)
        : props.currentBarber,
);

function isSelected(serviceId: number): boolean {
    return form.services.some((line) => line.service_id === serviceId);
}

// The amount starts at the base price of the chosen service.
function toggleService(service: ServiceOption) {
    const line = { service_id: service.id, amount: service.base_price };

    if (isSelected(service.id)) {
        form.services = form.services.filter(
            (selected) => selected.service_id !== service.id,
        );
    } else {
        form.services = [...form.services, line];
    }
}

function amountOf(line: ServiceLine, service: ServiceOption): number {
    return isAdmin.value ? Number(line.amount ?? 0) : service.base_price;
}

const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const servicesError = computed(
    () =>
        errors.value.services ??
        Object.entries(errors.value).find(([field]) =>
            /^services\.\d+\.service_id$/.test(field),
        )?.[1],
);

function amountError(index: number): string | undefined {
    return errors.value[`services.${index}.amount`];
}

// Services total before the promotion discount.
const amount = computed(() =>
    lines.value.reduce(
        (total, { line, service }) => total + amountOf(line, service),
        0,
    ),
);

// When editing, an unchanged promotion keeps the discount it had when registered.
const discountRule = computed(() => {
    if (
        props.transaction?.discount_type &&
        form.promotion_id === props.transaction.promotion_id
    ) {
        return {
            discount_type: props.transaction.discount_type,
            discount_value: props.transaction.discount_value ?? 0,
        };
    }

    return selectedPromotion.value;
});

const discounts = computed(() =>
    distributeDiscount(
        lines.value.map(({ line, service }) => amountOf(line, service)),
        discountRule.value,
    ),
);
const discount = computed(() =>
    discounts.value.reduce((total, lineDiscount) => total + lineDiscount, 0),
);
const netAmount = computed(() => amount.value - discount.value);

const promotionName = computed(() =>
    props.transaction && form.promotion_id === props.transaction.promotion_id
        ? props.transaction.promotion_name
        : selectedPromotion.value?.name,
);

// Keep a percentage tip in sync when services, amounts or the promotion change.
watch(netAmount, (total) => {
    if (tipPercentage.value !== null) {
        form.tip = calculateTip(total, tipPercentage.value);
    }
});

const ivaRate = computed(() => {
    if (
        props.transaction &&
        form.payment_method_id === props.transaction.payment_method_id
    ) {
        return props.transaction.iva_rate;
    }

    return Number(selectedMethod.value?.iva_rate ?? 0);
});

const commissionRate = computed(() => {
    if (props.transaction && form.barber_id === props.transaction.barber_id) {
        return props.transaction.barber_commission_rate;
    }

    return Number(selectedBarber.value?.commission_rate ?? 0);
});

// Each service is stored with its own split of its discounted amount, so the split is rounded per service.
const split = computed(() =>
    lines.value.reduce(
        (total, { line, service }, index) => {
            const lineSplit = calculateRevenueSplit(
                amountOf(line, service) - discounts.value[index],
                ivaRate.value,
                commissionRate.value,
            );

            return {
                iva: total.iva + lineSplit.iva,
                barber: total.barber + lineSplit.barber,
                shop: total.shop + lineSplit.shop,
            };
        },
        { iva: 0, barber: 0, shop: 0 },
    ),
);

const canPreview = computed(
    () =>
        lines.value.length > 0 &&
        !!selectedMethod.value &&
        !!selectedBarber.value,
);

function submit() {
    form.transform((data) => ({
        ...data,
        tip: data.tip || 0,
        performed_at: data.performed_at || undefined,
    })).submit(props.action, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            if (!props.transaction) {
                tipPercentage.value = null;
                form.reset(
                    'services',
                    'payment_method_id',
                    'promotion_id',
                    'tip',
                    'notes',
                    'performed_at',
                );
            }
        },
    });
}

const chip =
    'rounded-lg border px-3 py-3 text-left text-sm transition-colors hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none';
const chipActive =
    'border-primary bg-primary text-primary-foreground hover:bg-primary/90';
</script>

<template>
    <form class="grid gap-6 lg:grid-cols-[1fr_320px]" @submit.prevent="submit">
        <div class="space-y-6">
            <section v-if="isAdmin" class="space-y-2">
                <Label>1. Barbero</Label>
                <div
                    class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-4"
                >
                    <button
                        v-for="barber in barbers"
                        :key="barber.id"
                        type="button"
                        :class="[
                            chip,
                            form.barber_id === barber.id && chipActive,
                        ]"
                        @click="form.barber_id = barber.id"
                    >
                        <span class="block font-medium">{{ barber.name }}</span>
                        <span class="text-xs opacity-75">
                            Comisión {{ formatPercent(barber.commission_rate) }}
                        </span>
                    </button>
                </div>
                <p
                    v-if="barbers.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    No hay barberos activos. Créalos en Catálogos → Barberos.
                </p>
                <InputError :message="form.errors.barber_id" />
            </section>

            <section class="space-y-2">
                <Label>
                    {{ isAdmin ? '2.' : '1.' }} Servicios
                    <span class="font-normal text-muted-foreground"
                        >(puedes elegir varios)</span
                    >
                </Label>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <button
                        v-for="service in services"
                        :key="service.id"
                        type="button"
                        :aria-pressed="isSelected(service.id)"
                        :class="[chip, isSelected(service.id) && chipActive]"
                        @click="toggleService(service)"
                    >
                        <span class="block font-medium">{{
                            service.name
                        }}</span>
                        <span class="text-xs tabular-nums opacity-75">
                            {{ formatMoney(service.base_price) }}
                        </span>
                    </button>
                </div>
                <InputError :message="servicesError" />
            </section>

            <section class="grid gap-4 sm:grid-cols-2">
                <div class="grid content-start gap-2">
                    <Label>{{
                        lines.length > 1
                            ? 'Monto de los servicios'
                            : 'Monto del servicio'
                    }}</Label>
                    <div
                        v-if="lines.length === 0"
                        class="flex h-9 items-center rounded-md border border-dashed px-3 text-sm text-muted-foreground"
                    >
                        Elige un servicio
                    </div>
                    <div
                        v-for="({ line, service }, index) in lines"
                        :key="service.id"
                        class="grid gap-1"
                    >
                        <div class="flex items-center gap-2">
                            <Label
                                :for="`amount-${service.id}`"
                                class="min-w-0 flex-1 truncate font-normal"
                            >
                                {{ service.name }}
                            </Label>
                            <Input
                                v-if="isAdmin"
                                :id="`amount-${service.id}`"
                                v-model.number="line.amount"
                                class="w-32"
                                type="number"
                                inputmode="numeric"
                                min="0"
                                step="100"
                            />
                            <div
                                v-else
                                class="flex h-9 w-32 items-center justify-end rounded-md border bg-muted/50 px-3 text-sm tabular-nums"
                            >
                                {{ formatMoney(service.base_price) }}
                            </div>
                        </div>
                        <p
                            v-if="
                                isAdmin &&
                                amountOf(line, service) !== service.base_price
                            "
                            class="text-xs text-amber-600 dark:text-amber-400"
                        >
                            Precio base:
                            {{ formatMoney(service.base_price) }}. Indica el
                            motivo en las notas.
                        </p>
                        <InputError :message="amountError(index)" />
                    </div>
                </div>

                <div class="grid content-start gap-4">
                    <div v-if="promotions.length > 0" class="grid gap-2">
                        <Label>Promoción (opcional)</Label>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                type="button"
                                class="rounded-md border px-2 py-1 text-xs transition-colors hover:bg-accent"
                                :class="{
                                    'border-primary bg-primary/10':
                                        form.promotion_id === null,
                                }"
                                @click="form.promotion_id = null"
                            >
                                Sin promoción
                            </button>
                            <button
                                v-for="promotion in promotions"
                                :key="promotion.id"
                                type="button"
                                class="rounded-md border px-2 py-1 text-xs transition-colors hover:bg-accent"
                                :class="{
                                    'border-primary bg-primary/10':
                                        form.promotion_id === promotion.id,
                                }"
                                :aria-pressed="
                                    form.promotion_id === promotion.id
                                "
                                @click="form.promotion_id = promotion.id"
                            >
                                {{ promotion.name }}
                                <span
                                    class="text-muted-foreground tabular-nums"
                                >
                                    · {{ formatDiscount(promotion) }}
                                </span>
                            </button>
                        </div>
                        <InputError :message="form.errors.promotion_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="tip">Propina (opcional)</Label>
                        <Input
                            id="tip"
                            v-model.number="form.tip"
                            type="number"
                            inputmode="numeric"
                            min="0"
                            step="100"
                            placeholder="0"
                            @update:model-value="tipPercentage = null"
                        />
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                type="button"
                                class="rounded-md border px-2 py-1 text-xs transition-colors hover:bg-accent"
                                :class="{
                                    'border-primary bg-primary/10':
                                        tipPercentage === null && !form.tip,
                                }"
                                @click="chooseTipPercentage(null)"
                            >
                                Sin propina
                            </button>
                            <button
                                v-for="percentage in tipPercentages"
                                :key="percentage"
                                type="button"
                                class="rounded-md border px-2 py-1 text-xs tabular-nums transition-colors hover:bg-accent disabled:pointer-events-none disabled:opacity-50"
                                :class="{
                                    'border-primary bg-primary/10':
                                        tipPercentage === percentage,
                                }"
                                :disabled="netAmount === 0"
                                @click="chooseTipPercentage(percentage)"
                            >
                                {{ formatPercent(percentage) }}
                                <span
                                    v-if="netAmount > 0"
                                    class="text-muted-foreground"
                                >
                                    ·
                                    {{
                                        formatMoney(
                                            calculateTip(netAmount, percentage),
                                        )
                                    }}
                                </span>
                            </button>
                        </div>
                        <InputError :message="form.errors.tip" />
                    </div>
                </div>
            </section>

            <section class="space-y-2">
                <Label>{{ isAdmin ? '3.' : '2.' }} Método de pago</Label>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    <button
                        v-for="method in paymentMethods"
                        :key="method.id"
                        type="button"
                        :class="[
                            chip,
                            'text-center',
                            form.payment_method_id === method.id && chipActive,
                        ]"
                        @click="form.payment_method_id = method.id"
                    >
                        <span class="block font-medium">{{ method.name }}</span>
                        <span class="text-xs opacity-75">
                            IVA {{ formatPercent(method.iva_rate) }}
                        </span>
                    </button>
                </div>
                <InputError :message="form.errors.payment_method_id" />
            </section>

            <section class="grid gap-4 sm:grid-cols-2">
                <div v-if="isAdmin" class="grid gap-2">
                    <Label for="performed_at">
                        Fecha y hora
                        <span
                            v-if="!transaction"
                            class="font-normal text-muted-foreground"
                            >(vacío = ahora)</span
                        >
                    </Label>
                    <Input
                        id="performed_at"
                        v-model="form.performed_at"
                        type="datetime-local"
                        :required="!!transaction"
                    />
                    <InputError :message="form.errors.performed_at" />
                </div>
                <div class="grid gap-2" :class="{ 'sm:col-span-2': !isAdmin }">
                    <Label for="notes">Notas (opcional)</Label>
                    <Input
                        id="notes"
                        v-model="form.notes"
                        maxlength="255"
                        placeholder="Ej: descuento cliente frecuente"
                    />
                    <InputError :message="form.errors.notes" />
                </div>
            </section>
            <InputError v-if="!isAdmin" :message="form.errors.performed_at" />
        </div>

        <aside class="lg:sticky lg:top-4 lg:self-start">
            <div class="space-y-4 rounded-xl border bg-card p-5 shadow-xs">
                <h3 class="font-semibold">Resumen</h3>

                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Barbero</dt>
                        <dd class="font-medium">
                            {{ selectedBarber?.name ?? '—' }}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Pago</dt>
                        <dd class="font-medium">
                            {{ selectedMethod?.name ?? '—' }}
                        </dd>
                    </div>
                </dl>

                <dl class="space-y-2 border-t pt-4 text-sm tabular-nums">
                    <div
                        v-for="{ line, service } in lines"
                        :key="service.id"
                        class="flex justify-between gap-4"
                    >
                        <dt class="min-w-0 truncate">{{ service.name }}</dt>
                        <dd>{{ formatMoney(amountOf(line, service)) }}</dd>
                    </div>
                    <div v-if="lines.length === 0" class="flex justify-between">
                        <dt class="text-muted-foreground">Servicio</dt>
                        <dd>—</dd>
                    </div>
                    <div
                        v-if="lines.length > 1 || discount > 0"
                        class="flex justify-between font-medium"
                    >
                        <dt>
                            Subtotal
                            <template v-if="lines.length > 1"
                                >({{ lines.length }} servicios)</template
                            >
                        </dt>
                        <dd>{{ formatMoney(amount) }}</dd>
                    </div>
                    <div
                        v-if="discountRule"
                        class="flex justify-between gap-4 text-emerald-700 dark:text-emerald-400"
                    >
                        <dt class="min-w-0 truncate">
                            Descuento ({{ promotionName }})
                        </dt>
                        <dd>− {{ formatMoney(discount) }}</dd>
                    </div>
                    <div class="flex justify-between text-muted-foreground">
                        <dt>IVA ({{ formatPercent(ivaRate) }})</dt>
                        <dd>− {{ formatMoney(canPreview ? split.iva : 0) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt>Barbero ({{ formatPercent(commissionRate) }})</dt>
                        <dd>
                            {{ formatMoney(canPreview ? split.barber : 0) }}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt>Barbería</dt>
                        <dd>{{ formatMoney(canPreview ? split.shop : 0) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt>Propina (100 % barbero)</dt>
                        <dd>{{ formatMoney(form.tip ?? 0) }}</dd>
                    </div>
                </dl>

                <div class="flex items-baseline justify-between border-t pt-4">
                    <span class="text-sm text-muted-foreground"
                        >Total a cobrar</span
                    >
                    <span class="text-2xl font-semibold tabular-nums">
                        {{ formatMoney(netAmount + Number(form.tip ?? 0)) }}
                    </span>
                </div>

                <Button
                    type="submit"
                    size="lg"
                    class="w-full"
                    :disabled="form.processing"
                    data-test="submit-transaction"
                >
                    <Spinner v-if="form.processing" />
                    {{ submitLabel }}
                </Button>
            </div>
        </aside>
    </form>
</template>
