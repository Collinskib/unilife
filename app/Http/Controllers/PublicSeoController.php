<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Listing;
use App\Models\University;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PublicSeoController extends Controller
{
    public function universities()
    {
        $slugs = array_keys(config('university_profiles', []));
        $universities = University::with(['county', 'campuses'])
            ->withCount([
                'events' => fn ($q) => $q->where('status', 'active')->where('starts_at', '>=', now()->subDay()),
                'listings' => fn ($q) => $q->where('status', 'active'),
                'studyGroups' => fn ($q) => $q->where('is_public', true),
            ])
            ->whereIn('slug', $slugs)
            ->get()
            ->sortBy(fn ($u) => array_search($u->slug, $slugs, true))
            ->values();

        return view('public.universities.index', [
            'title' => 'Kenyan University Student Communities | UniLife',
            'metaDescription' => 'Explore university-specific student guides, campus events, study groups and marketplace communities across major Kenyan universities.',
            'canonical' => route('public.universities.index'),
            'breadcrumbs' => [['label' => 'Home', 'url' => url('/')], ['label' => 'Universities']],
            'schema' => [
                $this->breadcrumbSchema([['Home', url('/')], ['Universities', route('public.universities.index')]]),
                $this->itemListSchema($universities->map(fn ($u) => ['name' => $u->name, 'url' => route('public.universities.show', $u), 'type' => 'CollegeOrUniversity'])->all(), route('public.universities.index'), 'Kenyan universities on UniLife'),
            ],
            'universities' => $universities,
        ]);
    }

    public function university(University $university)
    {
        $university->load(['county', 'campuses']);
        $profile = config('university_profiles.'.$university->slug);
        $events = $university->events()->where('status', 'active')->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->limit(6)->get();
        $listings = $university->listings()->where('status', 'active')->latest()->limit(6)->get();
        $groups = $university->studyGroups()->where('is_public', true)->withCount('members')->latest()->limit(6)->get();
        $name = $university->displayName();
        $crumbs = [['label' => 'Home', 'url' => url('/')], ['label' => 'Universities', 'url' => route('public.universities.index')], ['label' => $name]];
        $schema = [
            $this->breadcrumbSchema([['Home', url('/')], ['Universities', route('public.universities.index')], [$name, route('public.universities.show', $university)]]),
            [
                '@context' => 'https://schema.org',
                '@type' => 'CollegeOrUniversity',
                'name' => $university->name,
                'alternateName' => $university->short_name,
                'url' => route('public.universities.show', $university),
                'sameAs' => $profile['official_site'] ?? null,
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressRegion' => $university->county?->name,
                    'addressCountry' => 'KE',
                ],
            ],
        ];
        if (! ($profile['official_site'] ?? null)) {
            unset($schema[1]['sameAs']);
        }

        return view('public.universities.show', [
            'title' => ($profile['meta_title'] ?? "{$name} Student Community, Events & Housing").' | UniLife',
            'metaDescription' => $profile['meta_description'] ?? "Student life, campus events, study groups, accommodation guidance and marketplace activity for {$university->name} students.",
            'canonical' => route('public.universities.show', $university),
            'robots' => $profile ? 'index,follow,max-image-preview:large' : 'noindex,follow',
            'breadcrumbs' => $crumbs,
            'schema' => $schema,
            'university' => $university,
            'profile' => $profile,
            'events' => $events,
            'listings' => $listings,
            'groups' => $groups,
        ]);
    }

    public function universityEvents(University $university)
    {
        $events = $university->events()->with('university')->withCount('attendees')->where('status', 'active')->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->paginate(12);
        $name = $university->displayName();

        return view('public.universities.events', [
            'title' => "{$name} Events This Week | UniLife",
            'metaDescription' => "Browse genuine upcoming campus events for {$university->name}: academic sessions, clubs, sports, entertainment, networking and student activities.",
            'canonical' => route('public.universities.events', $university),
            'robots' => $events->total() ? 'index,follow,max-image-preview:large' : 'noindex,follow',
            'breadcrumbs' => [['label' => 'Home', 'url' => url('/')], ['label' => 'Universities', 'url' => route('public.universities.index')], ['label' => $name, 'url' => route('public.universities.show', $university)], ['label' => 'Events']],
            'schema' => [$this->breadcrumbSchema([['Home', url('/')], ['Universities', route('public.universities.index')], [$name, route('public.universities.show', $university)], ['Events', route('public.universities.events', $university)]])],
            'university' => $university,
            'events' => $events,
        ]);
    }

    public function universityMarketplace(University $university)
    {
        $listings = $university->listings()->with('university')->where('status', 'active')->latest()->paginate(12);
        $name = $university->displayName();

        return view('public.universities.marketplace', [
            'title' => "{$name} Student Marketplace | UniLife",
            'metaDescription' => "Browse active student marketplace listings near {$university->name}: textbooks, electronics, services, housing and campus essentials.",
            'canonical' => route('public.universities.marketplace', $university),
            'robots' => $listings->total() ? 'index,follow,max-image-preview:large' : 'noindex,follow',
            'breadcrumbs' => [['label' => 'Home', 'url' => url('/')], ['label' => 'Universities', 'url' => route('public.universities.index')], ['label' => $name, 'url' => route('public.universities.show', $university)], ['label' => 'Marketplace']],
            'schema' => [$this->breadcrumbSchema([['Home', url('/')], ['Universities', route('public.universities.index')], [$name, route('public.universities.show', $university)], ['Marketplace', route('public.universities.marketplace', $university)]])],
            'university' => $university,
            'listings' => $listings,
        ]);
    }

    public function events(Request $request)
    {
        $category = $request->query('category');
        $query = Event::with(['university', 'venuePlace'])->withCount('attendees')
            ->where('status', 'active')->where('starts_at', '>=', now()->subDay())
            ->where('visibility', 'public');
        if ($category && in_array($category, Event::CATEGORIES, true)) {
            $query->where('category', $category);
        }
        $events = $query->orderBy('starts_at')->paginate(15)->withQueryString();

        return view('public.events.index', [
            'title' => 'Campus Events in Kenya | University Events on UniLife',
            'metaDescription' => 'Find genuine upcoming university events in Kenya: academic talks, club meetups, sports, cultural festivals, career networking and student activities.',
            'canonical' => route('public.events.index'),
            'robots' => $events->total() ? 'index,follow,max-image-preview:large' : 'noindex,follow',
            'breadcrumbs' => [['label' => 'Home', 'url' => url('/')], ['label' => 'Campus events']],
            'schema' => [
                $this->breadcrumbSchema([['Home', url('/')], ['Campus events', route('public.events.index')]]),
                $this->itemListSchema($events->map(fn ($event) => ['name' => $event->title, 'url' => route('public.events.show', $event), 'type' => 'Event'])->all(), route('public.events.index'), 'Campus events in Kenya'),
            ],
            'events' => $events,
            'categories' => Event::CATEGORIES,
            'activeCategory' => $category,
        ]);
    }

    public function event(Event $event)
    {
        abort_if(($event->visibility ?? 'public') === 'invite', 404);
        $event->load(['university', 'venuePlace'])->loadCount('attendees');
        $expired = $event->starts_at < now()->subDay() || $event->status !== 'active';
        $usefulDescription = mb_strlen(trim((string) $event->description)) >= 100;
        $duplicate = Event::where('id', '!=', $event->id)
            ->where('university_id', $event->university_id)
            ->where('title', $event->title)
            ->where('starts_at', $event->starts_at)
            ->exists();
        $indexable = ! $expired && $usefulDescription && ! $duplicate;
        $uni = $event->university?->displayName() ?: 'Kenyan university students';
        $description = Str::limit(trim((string) $event->description) ?: "A student event at {$event->venue} for {$uni}.", 155, '');
        $crumbs = [['label' => 'Home', 'url' => url('/')], ['label' => 'Campus events', 'url' => route('public.events.index')], ['label' => $event->title]];
        $schema = [[
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event->title,
            'description' => Str::limit((string) $event->description, 500, '') ?: $description,
            'startDate' => $event->starts_at->toIso8601String(),
            'endDate' => $event->ends_at?->toIso8601String(),
            'eventStatus' => $event->status === 'cancelled' ? 'https://schema.org/EventCancelled' : 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => [
                '@type' => 'Place',
                'name' => $event->venue,
                'address' => trim(($event->location ?: '').' '.($event->university?->county?->name ?: 'Kenya')),
            ],
            'image' => array_filter([$event->coverUrl()]),
        ], $this->breadcrumbSchema([['Home', url('/')], ['Campus events', route('public.events.index')], [$event->title, route('public.events.show', $event)]])];
        if (empty($schema[0]['image'])) {
            unset($schema[0]['image']);
        }
        if (! $event->is_paid) {
            $schema[0]['isAccessibleForFree'] = true;
        }
        if ($event->is_paid && $event->price !== null) {
            $schema[0]['offers'] = [
                '@type' => 'Offer',
                'price' => (float) $event->price,
                'priceCurrency' => 'KES',
                'availability' => $expired ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
                'url' => route('public.events.show', $event),
            ];
        }

        return view('public.events.show', [
            'title' => $event->title.' | '.$uni.' Event | UniLife',
            'metaDescription' => $description,
            'canonical' => route('public.events.show', $event),
            'robots' => $indexable ? 'index,follow,max-image-preview:large' : 'noindex,follow',
            'ogImage' => $event->coverUrl(),
            'breadcrumbs' => $crumbs,
            'schema' => $schema,
            'event' => $event,
            'expired' => $expired,
        ]);
    }

    public function marketplace(Request $request)
    {
        $type = $request->query('type', 'product');
        if (! isset(Listing::TYPES[$type])) {
            $type = 'product';
        }
        $listings = Listing::with('university')->where('status', 'active')->where('type', $type)->latest()->paginate(15)->withQueryString();
        $typeName = Listing::TYPES[$type];

        return view('public.marketplace.index', [
            'title' => "Student {$typeName} in Kenya | UniLife Marketplace",
            'metaDescription' => "Browse genuine active student {$typeName} listings across Kenyan universities: textbooks, electronics, services, housing and campus essentials.",
            'canonical' => route('public.marketplace.index', ['type' => $type === 'product' ? null : $type]),
            'robots' => $listings->total() ? 'index,follow,max-image-preview:large' : 'noindex,follow',
            'breadcrumbs' => [['label' => 'Home', 'url' => url('/')], ['label' => 'Marketplace']],
            'schema' => [
                $this->breadcrumbSchema([['Home', url('/')], ['Marketplace', route('public.marketplace.index')]]),
                $this->itemListSchema($listings->map(fn ($listing) => ['name' => $listing->title, 'url' => route('public.marketplace.show', $listing), 'type' => 'Product'])->all(), route('public.marketplace.index'), 'Student marketplace listings'),
            ],
            'listings' => $listings,
            'type' => $type,
            'types' => Listing::TYPES,
            'category' => null,
            'university' => null,
        ]);
    }

    public function marketplaceCategory(string $category)
    {
        $category = str_replace('-', ' ', $category);
        $all = collect(Listing::CATEGORIES)->merge(Listing::SERVICE_CATEGORIES)->merge(Listing::HOUSING_CATEGORIES)->unique()->values();
        $match = $all->first(fn ($c) => Str::lower($c) === Str::lower($category));
        abort_unless($match, 404);
        $listings = Listing::with('university')->where('status', 'active')->where('category', $match)->latest()->paginate(15);

        return view('public.marketplace.index', [
            'title' => "Student {$match} Listings in Kenya | UniLife",
            'metaDescription' => "Browse active student {$match} listings from Kenyan university communities on UniLife. Compare prices, locations and details before contacting sellers.",
            'canonical' => route('public.marketplace.category', Str::slug($match)),
            'robots' => $listings->total() >= 3 ? 'index,follow,max-image-preview:large' : 'noindex,follow',
            'breadcrumbs' => [['label' => 'Home', 'url' => url('/')], ['label' => 'Marketplace', 'url' => route('public.marketplace.index')], ['label' => $match]],
            'schema' => [$this->breadcrumbSchema([['Home', url('/')], ['Marketplace', route('public.marketplace.index')], [$match, route('public.marketplace.category', Str::slug($match))]])],
            'listings' => $listings,
            'type' => null,
            'types' => Listing::TYPES,
            'category' => $match,
            'university' => null,
        ]);
    }

    public function marketplaceListing(Listing $listing)
    {
        $listing->load('university');
        $descriptionLength = mb_strlen(trim((string) $listing->description));
        $duplicate = Listing::where('id', '!=', $listing->id)
            ->where('university_id', $listing->university_id)
            ->where('status', 'active')
            ->whereRaw('lower(title) = ?', [mb_strtolower($listing->title)])
            ->exists();
        $indexable = $listing->status === 'active' && $descriptionLength >= 120 && ! $duplicate;
        $uni = $listing->university?->displayName() ?: 'Kenyan students';
        $schema = [[
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $listing->title,
            'description' => Str::limit((string) $listing->description, 500, ''),
            'image' => $listing->imageUrls(),
            'category' => $listing->category,
            'offers' => [
                '@type' => 'Offer',
                'price' => (float) $listing->price,
                'priceCurrency' => 'KES',
                'availability' => $listing->status === 'active' ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
                'itemCondition' => ($listing->condition ?: 'used') === 'new' ? 'https://schema.org/NewCondition' : 'https://schema.org/UsedCondition',
                'url' => route('public.marketplace.show', $listing),
            ],
        ], $this->breadcrumbSchema([['Home', url('/')], ['Marketplace', route('public.marketplace.index')], [$listing->title, route('public.marketplace.show', $listing)]])];
        if (empty($schema[0]['image'])) {
            unset($schema[0]['image']);
        }

        return view('public.marketplace.show', [
            'title' => $listing->title.' for Sale | '.$uni.' | UniLife',
            'metaDescription' => Str::limit(trim((string) $listing->description) ?: "{$listing->title} listed for KSh ".number_format((float) $listing->price).' on the UniLife student marketplace.', 155, ''),
            'canonical' => route('public.marketplace.show', $listing),
            'robots' => $indexable ? 'index,follow,max-image-preview:large' : 'noindex,follow',
            'ogImage' => $listing->imageUrl($listing->firstImage()),
            'breadcrumbs' => [['label' => 'Home', 'url' => url('/')], ['label' => 'Marketplace', 'url' => route('public.marketplace.index')], ['label' => $listing->title]],
            'schema' => $schema,
            'listing' => $listing,
            'indexable' => $indexable,
        ]);
    }

    public function guides()
    {
        $guides = collect(config('student_guides'))->map(fn ($g, $slug) => $g + ['slug' => $slug])->values();

        return view('public.guides.index', [
            'title' => 'Student Guides for Kenyan University Life | UniLife',
            'metaDescription' => 'Practical, Kenya-specific guides on making friends, study partners, budgeting, accommodation, events, study techniques and student entrepreneurship.',
            'canonical' => route('public.guides.index'),
            'breadcrumbs' => [['label' => 'Home', 'url' => url('/')], ['label' => 'Student guides']],
            'schema' => [$this->breadcrumbSchema([['Home', url('/')], ['Student guides', route('public.guides.index')]])],
            'guides' => $guides,
        ]);
    }

    public function guide(string $slug)
    {
        $guide = config('student_guides.'.$slug);
        abort_unless($guide, 404);
        $schema = [[
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $guide['title'],
            'description' => $guide['description'],
            'author' => ['@type' => 'Organization', 'name' => 'UniLife Editorial Team'],
            'publisher' => ['@type' => 'Organization', 'name' => 'UniLife', 'logo' => ['@type' => 'ImageObject', 'url' => asset('favicon.png')]],
            'datePublished' => '2026-12-10',
            'dateModified' => '2026-12-10',
            'mainEntityOfPage' => route('public.guides.show', $slug),
            'inLanguage' => 'en-KE',
        ], $this->breadcrumbSchema([['Home', url('/')], ['Student guides', route('public.guides.index')], [$guide['title'], route('public.guides.show', $slug)]])];

        return view('public.guides.show', [
            'title' => $guide['meta_title'],
            'metaDescription' => $guide['description'],
            'canonical' => route('public.guides.show', $slug),
            'breadcrumbs' => [['label' => 'Home', 'url' => url('/')], ['label' => 'Student guides', 'url' => route('public.guides.index')], ['label' => $guide['title']]],
            'schema' => $schema,
            'guide' => $guide,
            'slug' => $slug,
        ]);
    }

    public function tools()
    {
        return view('public.tools.index', [
            'title' => 'Free Student Tools for Kenyan Universities | UniLife',
            'metaDescription' => 'Use free UniLife student tools: budget calculator, study timetable generator, campus event planner and accommodation comparison worksheet.',
            'canonical' => route('public.tools.index'),
            'breadcrumbs' => [['label' => 'Home', 'url' => url('/')], ['label' => 'Student tools']],
            'schema' => [$this->breadcrumbSchema([['Home', url('/')], ['Student tools', route('public.tools.index')]])],
        ]);
    }

    public function tool(string $tool)
    {
        $tools = [
            'student-budget-calculator' => ['view' => 'public.tools.budget', 'title' => 'Student Budget Calculator Kenya | UniLife', 'description' => 'Plan your monthly student budget in KSh: rent, food, transport, data, personal care, savings and emergency costs.'],
            'study-timetable-generator' => ['view' => 'public.tools.timetable', 'title' => 'University Study Timetable Generator | UniLife', 'description' => 'Build a realistic weekly university study timetable around lectures, assignments, revision, work and rest.'],
            'campus-event-planner' => ['view' => 'public.tools.event-planner', 'title' => 'Campus Event Planner for Kenyan Students | UniLife', 'description' => 'Plan a student event with a practical checklist for venue, budget, promotion, safety, tickets and day-of logistics.'],
            'student-accommodation-comparison' => ['view' => 'public.tools.accommodation', 'title' => 'Student Accommodation Comparison Tool | UniLife', 'description' => 'Compare hostels, rentals and shared housing near campus using cost, distance, safety, water, power and contract factors.'],
        ];
        abort_unless(isset($tools[$tool]), 404);
        $meta = $tools[$tool];
        $schema = [[
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => Str::before($meta['title'], ' |'),
            'description' => $meta['description'],
            'url' => route('public.tools.show', $tool),
            'applicationCategory' => 'EducationalApplication',
            'operatingSystem' => 'Web',
            'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'KES'],
        ], $this->breadcrumbSchema([['Home', url('/')], ['Student tools', route('public.tools.index')], [Str::before($meta['title'], ' |'), route('public.tools.show', $tool)]])];

        return view($meta['view'], [
            'title' => $meta['title'],
            'metaDescription' => $meta['description'],
            'canonical' => route('public.tools.show', $tool),
            'breadcrumbs' => [['label' => 'Home', 'url' => url('/')], ['label' => 'Student tools', 'url' => route('public.tools.index')], ['label' => Str::before($meta['title'], ' |')]],
            'schema' => $schema,
        ]);
    }

    public function sitemap()
    {
        $xml = Cache::remember('public-sitemap-xml', now()->addMinutes(30), fn () => $this->buildSitemapXml());

        return response($xml)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    private function buildSitemapXml(): string
    {
        $urls = [
            ['loc' => url('/'), 'priority' => '1.0'],
            ['loc' => route('public.universities.index'), 'priority' => '0.9'],
            ['loc' => route('public.guides.index'), 'priority' => '0.9'],
            ['loc' => route('public.events.index'), 'priority' => '0.8'],
            ['loc' => route('public.marketplace.index'), 'priority' => '0.8'],
            ['loc' => route('public.tools.index'), 'priority' => '0.8'],
            ['loc' => route('privacy'), 'priority' => '0.2'],
            ['loc' => route('terms'), 'priority' => '0.2'],
        ];
        foreach (array_keys(config('university_profiles', [])) as $slug) {
            if ($u = University::where('slug', $slug)->first()) {
                $urls[] = ['loc' => route('public.universities.show', $u), 'priority' => '0.9'];
                if ($u->events()->where('status', 'active')->where('starts_at', '>=', now()->subDay())->exists()) {
                    $urls[] = ['loc' => route('public.universities.events', $u), 'priority' => '0.7'];
                }
                if ($u->listings()->where('status', 'active')->count() >= 3) {
                    $urls[] = ['loc' => route('public.universities.marketplace', $u), 'priority' => '0.7'];
                }
            }
        }
        foreach (array_keys(config('student_guides', [])) as $slug) {
            $urls[] = ['loc' => route('public.guides.show', $slug), 'priority' => '0.8'];
        }
        foreach (['student-budget-calculator', 'study-timetable-generator', 'campus-event-planner', 'student-accommodation-comparison'] as $tool) {
            $urls[] = ['loc' => route('public.tools.show', $tool), 'priority' => '0.8'];
        }
        foreach (Event::where('status', 'active')->where('starts_at', '>=', now()->subDay())->whereNotNull('description')->limit(500)->get() as $event) {
            if (mb_strlen(trim((string) $event->description)) >= 100) {
                $urls[] = ['loc' => route('public.events.show', $event), 'lastmod' => $event->updated_at->toAtomString(), 'priority' => '0.7'];
            }
        }
        foreach (Listing::where('status', 'active')->whereNotNull('description')->limit(500)->get() as $listing) {
            if (mb_strlen(trim((string) $listing->description)) >= 120) {
                $urls[] = ['loc' => route('public.marketplace.show', $listing), 'lastmod' => $listing->updated_at->toAtomString(), 'priority' => '0.6'];
            }
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach (array_unique(array_column($urls, 'loc')) as $loc) {
            $row = collect($urls)->firstWhere('loc', $loc);
            $xml .= '  <url><loc>'.e($loc).'</loc>'.(isset($row['lastmod']) ? "<lastmod>{$row['lastmod']}</lastmod>" : '')."<priority>{$row['priority']}</priority></url>\n";
        }
        $xml .= '</urlset>';

        return $xml;
    }

    /**
     * @param  array<int, array{name: string, url: string, type: string}>  $items
     */
    private function itemListSchema(array $items, string $url, string $name): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => $name,
            'url' => $url,
            'numberOfItems' => count($items),
            'itemListElement' => array_map(fn ($index, $item) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'url' => $item['url'],
                'name' => $item['name'],
                'item' => [
                    '@type' => $item['type'],
                    '@id' => $item['url'],
                    'name' => $item['name'],
                    'url' => $item['url'],
                ],
            ], array_keys($items), $items),
        ];
    }

    private function breadcrumbSchema(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($i, $item) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item[0],
                'item' => $item[1],
            ], array_keys($items), $items),
        ];
    }
}
