<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Controllers\Web\Public;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Services\SeoService;
use Modules\Listings\Business\Services\HomePageQueryService;

final class HomeController extends Controller
{
    public function __construct(
        private readonly HomePageQueryService $home,
        private readonly SeoService $seo,
    ) {}

    public function __invoke(): Response
    {
        // WHY: Closures stay lazy so a partial reload does not run every query.
        return Inertia::render('Public/Home', [
            'latestListings' => fn (): array => $this->home->latestListings(),
            'categories' => fn (): array => $this->home->categories(),
            'governorates' => fn (): array => $this->home->governorates(),
            'verifiedOrganizations' => fn (): array => $this->home->verifiedOrganizations(),
            'stats' => fn (): array => $this->home->stats(),
            // WHY: Inertia replaces document.title on load. This keeps the same
            // string the Blade head already rendered for crawlers.
            'metaTitle' => fn (): string => $this->seo->defaults()['title'],
        ])->withViewData([
            'seo' => $this->seo->defaults(),
        ]);
    }
}
