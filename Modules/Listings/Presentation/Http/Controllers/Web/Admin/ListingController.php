<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Enums\Permission;
use Modules\Listings\Business\Actions\CreateListingAction;
use Modules\Listings\Business\Actions\DeleteListingAction;
use Modules\Listings\Business\Actions\ModerateListingAction;
use Modules\Listings\Business\Actions\RestoreListingAction;
use Modules\Listings\Business\Actions\UpdateListingAction;
use Modules\Listings\Business\DTOs\CreateListingData;
use Modules\Listings\Business\DTOs\ListingFiltersData;
use Modules\Listings\Business\DTOs\ModerateListingData;
use Modules\Listings\Business\DTOs\UpdateListingData;
use Modules\Listings\Business\Exceptions\ListingRuleException;
use Modules\Listings\Business\Services\ListingQueryService;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\Presentation\Http\Requests\ListingFiltersRequest;
use Modules\Listings\Presentation\Http\Requests\ModerateListingRequest;
use Modules\Listings\Presentation\Http\Requests\StoreListingRequest;
use Modules\Listings\Presentation\Http\Requests\UpdateListingRequest;
use Modules\Listings\Presentation\Http\Resources\ListingResource;

// WHY: Thin controller. Build the DTO, call one Action or Service, return a response.
final class ListingController extends Controller
{
    public function index(ListingFiltersRequest $request, ListingQueryService $listings): Response
    {
        $filters = ListingFiltersData::fromRequest($request);

        return Inertia::render('Admin/Listings/Index', [
            'listings' => ListingResource::collection($listings->paginateForAdmin($filters)),
            'filters' => $filters->toQuery(),
            'options' => $listings->formOptions(),
        ]);
    }

    public function create(ListingQueryService $listings): Response
    {
        $this->denyUnless(Permission::ListingsCreate);

        return Inertia::render('Admin/Listings/Create', [
            'options' => $listings->formOptions(),
        ]);
    }

    public function store(StoreListingRequest $request, CreateListingAction $create): RedirectResponse
    {
        try {
            $listing = $create->execute(CreateListingData::fromRequest($request));
        } catch (ListingRuleException $exception) {
            throw $this->validationError($exception);
        }

        // WHY: After a successful save the admin goes back to the list, where the flash message confirms it.
        return redirect()->route('admin.listings.index')->with('success', 'تم إنشاء الإعلان بنجاح.');
    }

    public function edit(EquipmentListing $listing, ListingQueryService $listings): Response
    {
        $this->denyUnless(Permission::ListingsEdit);

        return Inertia::render('Admin/Listings/Edit', [
            // WHY: resolve() gives the plain array, without the extra "data" wrapper a resource adds in a response.
            'listing' => (new ListingResource($listings->loadForEdit($listing)))->resolve(),
            'options' => $listings->formOptions(),
        ]);
    }

    public function update(
        UpdateListingRequest $request,
        EquipmentListing $listing,
        UpdateListingAction $update,
    ): RedirectResponse {
        $update->execute($listing, UpdateListingData::fromRequest($request));

        // WHY: Same as create: a saved edit returns to the list instead of staying on the form.
        return redirect()->route('admin.listings.index')->with('success', 'تم تحديث الإعلان بنجاح.');
    }

    public function moderate(
        ModerateListingRequest $request,
        EquipmentListing $listing,
        ModerateListingAction $moderate,
    ): RedirectResponse {
        try {
            $moderate->execute($listing, ModerateListingData::fromRequest($request));
        } catch (ListingRuleException $exception) {
            throw $this->validationError($exception);
        }

        return redirect()->back()->with('success', 'تم تحديث حالة الإعلان.');
    }

    public function destroy(EquipmentListing $listing, DeleteListingAction $delete): RedirectResponse
    {
        $this->denyUnless(Permission::ListingsDelete);

        $delete->execute($listing);

        return redirect()->back()->with('success', 'تم حذف الإعلان.');
    }

    public function restore(EquipmentListing $listing, RestoreListingAction $restore): RedirectResponse
    {
        $this->denyUnless(Permission::ListingsDelete);

        $restore->execute($listing);

        return redirect()->back()->with('success', 'تمت استعادة الإعلان.');
    }

    public function searchAccounts(Request $request, ListingQueryService $listings): JsonResponse
    {
        $this->denyUnless(Permission::ListingsCreate);

        return response()->json([
            'data' => $listings->searchAccounts((string) $request->query('q', '')),
        ]);
    }

    private function denyUnless(Permission $permission): void
    {
        abort_unless(request()->user('admin')?->can($permission->value) ?? false, 403);
    }

    private function validationError(ListingRuleException $exception): ValidationException
    {
        return ValidationException::withMessages([
            $exception->field => $exception->getMessage(),
        ]);
    }
}
