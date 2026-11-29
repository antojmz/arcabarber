<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import ConfirmDeleteButton from '@/components/ConfirmDeleteButton.vue';
import EmptyState from '@/components/EmptyState.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate, formatRange, nowForInput } from '@/lib/dates';
import { formatDiscount } from '@/lib/discount';
import {
    create,
    destroy,
    edit,
    index,
    restore,
} from '@/routes/admin/promotions';
import type { PromotionOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Promociones', href: index() }],
    },
});

type Promotion = PromotionOption & {
    starts_on: string | null;
    ends_on: string | null;
    is_active: boolean;
};

defineProps<{
    promotions: Promotion[];
    trashedPromotions: (Promotion & { deleted_at: string })[];
}>();

const today = nowForInput().slice(0, 10);

function validity(promotion: Promotion): string {
    if (promotion.starts_on && promotion.ends_on) {
        return formatRange(promotion.starts_on, promotion.ends_on);
    }

    if (promotion.starts_on) {
        return `Desde ${formatDate(promotion.starts_on)}`;
    }

    if (promotion.ends_on) {
        return `Hasta ${formatDate(promotion.ends_on)}`;
    }

    return 'Sin fecha de término';
}

/**
 * Whether the promotion is offered today, mirroring Promotion::available().
 */
function status(promotion: Promotion): {
    label: string;
    available: boolean;
} {
    if (!promotion.is_active) {
        return { label: 'Inactiva', available: false };
    }

    if (promotion.starts_on && promotion.starts_on > today) {
        return { label: 'Programada', available: false };
    }

    if (promotion.ends_on && promotion.ends_on < today) {
        return { label: 'Vencida', available: false };
    }

    return { label: 'Activa', available: true };
}
</script>

<template>
    <Head title="Promociones" />

    <div class="space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Promociones"
                description="El descuento se aplica al total de los servicios antes de repartir entre barbero y barbería. Solo las promociones activas y vigentes aparecen al registrar."
            />
            <Button as-child>
                <Link :href="create()"><Plus /> Nueva promoción</Link>
            </Button>
        </div>

        <EmptyState
            v-if="promotions.length === 0 && trashedPromotions.length === 0"
            title="Aún no hay promociones"
        />

        <div
            v-else-if="promotions.length > 0"
            class="overflow-x-auto rounded-xl border"
        >
            <table class="w-full text-sm">
                <thead
                    class="bg-muted/50 text-left text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="px-4 py-2.5 font-medium">Promoción</th>
                        <th class="px-4 py-2.5 text-right font-medium">
                            Descuento
                        </th>
                        <th
                            class="hidden px-4 py-2.5 font-medium sm:table-cell"
                        >
                            Vigencia
                        </th>
                        <th class="px-4 py-2.5 font-medium">Estado</th>
                        <th class="px-4 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="promotion in promotions" :key="promotion.id">
                        <td class="px-4 py-2.5">
                            <span class="font-medium">{{
                                promotion.name
                            }}</span>
                        </td>
                        <td class="px-4 py-2.5 text-right tabular-nums">
                            {{ formatDiscount(promotion) }}
                        </td>
                        <td
                            class="hidden px-4 py-2.5 text-muted-foreground sm:table-cell"
                        >
                            {{ validity(promotion) }}
                        </td>
                        <td class="px-4 py-2.5">
                            <Badge
                                :variant="
                                    status(promotion).available
                                        ? 'secondary'
                                        : 'outline'
                                "
                            >
                                {{ status(promotion).label }}
                            </Badge>
                        </td>
                        <td class="px-4 py-2.5">
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="sm" as-child>
                                    <Link :href="edit(promotion.id)"
                                        >Editar</Link
                                    >
                                </Button>
                                <ConfirmDeleteButton
                                    :action="destroy(promotion.id)"
                                    :title="`¿Eliminar ${promotion.name}?`"
                                    description="Dejará de aparecer al registrar servicios. Las transacciones ya registradas conservan su descuento."
                                />
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <section v-if="trashedPromotions.length > 0" class="space-y-3">
            <Heading
                variant="small"
                title="Eliminadas"
                description="No aparecen al registrar servicios. Reactívalas para volver a usarlas."
            />
            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead
                        class="bg-muted/50 text-left text-xs text-muted-foreground uppercase"
                    >
                        <tr>
                            <th class="px-4 py-2.5 font-medium">Promoción</th>
                            <th class="px-4 py-2.5 text-right font-medium">
                                Descuento
                            </th>
                            <th
                                class="hidden px-4 py-2.5 font-medium sm:table-cell"
                            >
                                Eliminada
                            </th>
                            <th class="px-4 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-muted-foreground">
                        <tr
                            v-for="promotion in trashedPromotions"
                            :key="promotion.id"
                        >
                            <td class="px-4 py-2.5 font-medium">
                                {{ promotion.name }}
                            </td>
                            <td class="px-4 py-2.5 text-right tabular-nums">
                                {{ formatDiscount(promotion) }}
                            </td>
                            <td class="hidden px-4 py-2.5 sm:table-cell">
                                {{ formatDate(promotion.deleted_at) }}
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="flex justify-end">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        :data-test="`restore-promotion-${promotion.id}`"
                                        @click="
                                            router.visit(
                                                restore(promotion.id),
                                                { preserveScroll: true },
                                            )
                                        "
                                    >
                                        Reactivar
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
