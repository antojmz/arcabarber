<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PromotionRequest;
use App\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class PromotionController extends Controller
{
    /**
     * Columns shown in the list and in the form.
     */
    private const array COLUMNS = ['id', 'name', 'discount_type', 'discount_value', 'starts_on', 'ends_on', 'is_active'];

    public function index(): Response
    {
        return Inertia::render('admin/promotions/Index', [
            'promotions' => Promotion::ordered()->get(self::COLUMNS),
            'trashedPromotions' => Promotion::onlyTrashed()->ordered()->get([...self::COLUMNS, 'deleted_at']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/promotions/Form', ['promotion' => null]);
    }

    public function store(PromotionRequest $request): RedirectResponse
    {
        Promotion::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Promoción creada.')]);

        return to_route('admin.promotions.index');
    }

    /**
     * Read the attributes through toArray() so the dates keep their Y-m-d
     * format, which is what the date inputs of the form expect.
     */
    public function edit(Promotion $promotion): Response
    {
        return Inertia::render('admin/promotions/Form', [
            'promotion' => Arr::only($promotion->toArray(), self::COLUMNS),
        ]);
    }

    public function update(PromotionRequest $request, Promotion $promotion): RedirectResponse
    {
        $promotion->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Promoción actualizada. Las transacciones ya registradas conservan su descuento original.')]);

        return to_route('admin.promotions.index');
    }

    public function destroy(Promotion $promotion): RedirectResponse
    {
        $promotion->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Promoción eliminada.')]);

        return to_route('admin.promotions.index');
    }

    /**
     * Bring back a soft deleted promotion, keeping its previous settings.
     */
    public function restore(Promotion $promotion): RedirectResponse
    {
        $promotion->restore();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Promoción reactivada.')]);

        return to_route('admin.promotions.index');
    }
}
