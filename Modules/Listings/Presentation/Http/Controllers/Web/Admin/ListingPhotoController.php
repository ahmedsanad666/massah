<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Modules\Core\Enums\Permission;
use Modules\Listings\Business\Actions\AddListingPhotosAction;
use Modules\Listings\Business\Actions\RemoveListingPhotoAction;
use Modules\Listings\Business\Actions\ReorderListingPhotosAction;
use Modules\Listings\Business\DTOs\AddListingPhotosData;
use Modules\Listings\Business\DTOs\ReorderListingPhotosData;
use Modules\Listings\Business\Exceptions\ListingRuleException;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\Presentation\Http\Requests\ReorderListingPhotosRequest;
use Modules\Listings\Presentation\Http\Requests\StoreListingPhotosRequest;

// WHY: Photos get their own controller, so ListingController stays about the listing itself.
final class ListingPhotoController extends Controller
{
    public function store(
        StoreListingPhotosRequest $request,
        EquipmentListing $listing,
        AddListingPhotosAction $add,
    ): RedirectResponse {
        try {
            $add->execute($listing, AddListingPhotosData::fromRequest($request));
        } catch (ListingRuleException $exception) {
            throw $this->validationError($exception);
        }

        return redirect()->back()->with('success', 'تمت إضافة الصور.');
    }

    public function reorder(
        ReorderListingPhotosRequest $request,
        EquipmentListing $listing,
        ReorderListingPhotosAction $reorder,
    ): RedirectResponse {
        try {
            $reorder->execute($listing, ReorderListingPhotosData::fromRequest($request));
        } catch (ListingRuleException $exception) {
            throw $this->validationError($exception);
        }

        return redirect()->back()->with('success', 'تم تحديث ترتيب الصور.');
    }

    public function destroy(
        EquipmentListing $listing,
        string $photo,
        RemoveListingPhotoAction $remove,
    ): RedirectResponse {
        abort_unless(request()->user('admin')?->can(Permission::ListingsEdit->value) ?? false, 403);

        $remove->execute($listing, $photo);

        return redirect()->back()->with('success', 'تم حذف الصورة.');
    }

    private function validationError(ListingRuleException $exception): ValidationException
    {
        return ValidationException::withMessages([
            $exception->field => $exception->getMessage(),
        ]);
    }
}
