<?php

namespace App\Http\Controllers;

use App\Models\BookableSpace;
use App\Models\ListingRate;
use App\Support\BookingWindow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListingRateController extends Controller
{
    private const AMOUNT_RULES = ['numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'];

    public function publicPage(Request $request): View
    {
        $slug = $request->route()->getName();
        $page = config('resort.pages.'.$slug);
        $categories = $slug === 'facilities' ? ['cottage', 'event'] : ['room'];
        $listings = ListingRate::whereIn('category', $categories)->where('status', 'published')
            ->orderBy('position')->orderBy('name')->get();
        $rates = $listings->where('category', $categories[0]);
        $eventRates = $listings->where('category', 'event');
        $hasBookableEventVenue = $slug === 'facilities'
            && BookableSpace::where('type', 'event venue')->where('is_active', true)->exists();
        $today = now(BookingWindow::TIMEZONE)->toDateString();

        $admissionRates = $slug === 'facilities' ? DB::table('admission_rates')->orderBy('code')->get() : collect();

        return view('resort-page', compact('slug', 'page', 'rates', 'eventRates', 'hasBookableEventVenue', 'today', 'admissionRates'));
    }

    public function index(Request $request): View
    {
        $archived = $request->boolean('archived');
        $groups = ListingRate::where('status', $archived ? '=' : '!=', 'archived')
            ->orderBy('position')->orderBy('name')->get()->groupBy('category');

        $admissionRates = DB::table('admission_rates')->orderBy('code')->get();

        return view('staff.listing-rates', compact('groups', 'archived', 'admissionRates'));
    }

    public function updateAdmission(Request $request, string $code): RedirectResponse
    {
        $rate = DB::table('admission_rates')->where('code', $code);
        abort_unless($rate->exists(), 404);
        $rules = ['required', ...self::AMOUNT_RULES];
        $rate->update($request->validate(['adult' => $rules, 'child' => $rules]));

        return to_route('staff.listing-rates.index')->with('status', 'Entrance and pool rates updated.');
    }

    public function create(): View
    {
        return $this->edit(new ListingRate(['category' => 'room', 'status' => 'draft']));
    }

    public function store(Request $request): RedirectResponse
    {
        $listing = new ListingRate;
        $listing->key = (string) Str::uuid();
        $listing->position = (ListingRate::max('position') ?? 0) + 1;
        $listing->published = true;
        $listing->fill($this->details($request, creating: true) + ['status' => 'draft'])->save();

        return to_route('staff.listing-rates.edit', $listing)->with('status', 'Draft listing created.');
    }

    public function edit(ListingRate $listingRate): View
    {
        return view('staff.listing-edit', ['listing' => $listingRate]);
    }

    public function updateDetails(Request $request, ListingRate $listingRate): RedirectResponse
    {
        $imageRules = ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=10000,max_height=10000'];
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ListingRate::STATUSES))],
            'photo_version' => ['required', 'string'],
            'photos' => ['sometimes', 'array'],
            'photos.*' => ['array:alt,caption,order,remove'],
            'photos.*.alt' => ['nullable', 'string', 'max:180'],
            'photos.*.caption' => ['nullable', 'string', 'max:180'],
            'photos.*.order' => ['required', 'integer', 'min:1', 'max:12'],
            'photos.*.remove' => ['sometimes', 'accepted'],
            'image' => ['nullable', ...$imageRules],
            'images' => ['sometimes', 'array', 'max:12'],
            'images.*' => ['required', ...$imageRules],
            'image_alt' => ['nullable', 'string', 'max:180'],
            'image_caption' => ['nullable', 'string', 'max:180'],
        ]);
        $details = $this->details($request);
        $disk = Storage::disk('local');
        $uploads = $data['images'] ?? [];
        if (isset($data['image'])) {
            $uploads[] = $data['image'];
        }
        $uploadedPaths = [];

        try {
            $removed = DB::transaction(function () use ($uploads, $listingRate, $data, $details, &$uploadedPaths): array {
                $current = ListingRate::lockForUpdate()->findOrFail($listingRate->key);
                if ($details['category'] !== 'cottage') {
                    $details['price_on_request'] = false;
                }
                if ($current->price_on_request && ($details['price_on_request'] ?? true) === false
                    && ($details['regular_rate'] ?? $current->regular_rate) === null) {
                    throw ValidationException::withMessages(['regular_rate' => 'Enter a regular price to switch to fixed pricing.']);
                }
                if (isset($details['regular_rate'], $current->promo_rate) && $details['regular_rate'] <= $current->promo_rate) {
                    throw ValidationException::withMessages(['regular_rate' => 'The regular rate must be higher than the saved promo rate. Edit or remove the promo first.']);
                }
                $photos = $current->photos ?? [];
                if ($data['photo_version'] !== $current->photoVersion()) {
                    throw ValidationException::withMessages(['photos' => 'The photos changed. Reload this listing before editing them again.']);
                }

                $ordered = [];
                $removed = [];
                $fallbackAlt = Str::limit($details['name'], 180);
                foreach ($photos as $index => $photo) {
                    $edit = $data['photos'][$index] ?? null;
                    if (isset($edit['remove'])) {
                        $removed[] = $photo['file'] ?? null;
                        continue;
                    }
                    if ($edit) {
                        $photo['alt'] = $edit['alt'] ?? $fallbackAlt;
                        $photo['caption'] = $edit['caption'] ?? null;
                    }
                    $ordered[] = ['order' => $edit['order'] ?? $index + 1, 'photo' => $photo];
                }
                $photos = collect($ordered)->sortBy('order')->pluck('photo')->all();
                if (count($photos) + count($uploads) > 12) {
                    throw ValidationException::withMessages(['images' => 'A listing can have up to 12 photos. Select fewer files or remove existing photos.']);
                }
                foreach ($uploads as $image) {
                    $filename = Str::uuid().'.'.$image->extension();
                    $uploadedPath = 'listing-photos/'.$current->key.'/'.$filename;
                    $uploadedPaths[] = $uploadedPath;
                    abort_unless($image->storeAs('listing-photos/'.$current->key, $filename, 'local'), 500);
                    $photos[] = [
                        'path' => $uploadedPath, 'file' => $uploadedPath,
                        'alt' => $data['image_alt'] ?? $fallbackAlt,
                        'caption' => $data['image_caption'] ?? null,
                    ];
                }
                $current->was_published = $current->was_published || $data['status'] === 'published';
                $current->update($details + ['status' => $data['status'], 'photos' => $photos]);

                return array_filter($removed);
            });
        } catch (\Throwable $exception) {
            $disk->delete($uploadedPaths);
            throw $exception;
        }
        $disk->delete($removed);

        return to_route('staff.listing-rates.edit', $listingRate)->with('status', 'Listing updated.');
    }

    public function destroy(ListingRate $listingRate): RedirectResponse
    {
        $files = DB::transaction(function () use ($listingRate): array {
            $current = ListingRate::lockForUpdate()->findOrFail($listingRate->key);
            abort_unless($current->status === 'draft' && !$current->was_published, 403);
            $files = array_column($current->photos ?? [], 'file');
            $current->delete();

            return $files;
        });
        Storage::disk('local')->delete($files);

        return to_route('staff.listing-rates.index')->with('status', 'Draft deleted.');
    }

    public function photo(Request $request, ListingRate $listingRate, string $filename): StreamedResponse
    {
        abort_unless($listingRate->status === 'published' || $request->user()?->can('manage-spaces'), 404);
        $path = 'listing-photos/'.$listingRate->key.'/'.$filename;
        $disk = Storage::disk('local');
        abort_unless(in_array($path, array_column($listingRate->photos ?? [], 'file'), true) && $disk->exists($path), 404);

        return $disk->response($path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function details(Request $request, bool $creating = false): array
    {
        $priceOnRequest = $request->input('category') === 'cottage' && $request->boolean('price_on_request');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(ListingRate::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:3000'],
            'capacity' => ['nullable', 'regex:/\A[1-9][0-9]{0,9}(?:\s*[-–]\s*[1-9][0-9]{0,9})?\z/u'],
            'price_on_request' => ['sometimes', 'boolean'],
            'regular_rate' => [Rule::excludeIf($priceOnRequest), ...($creating ? [] : ['sometimes']), 'required', ...self::AMOUNT_RULES],
            'rate_unit' => ['nullable', 'string', 'max:80'],
        ], ['capacity.regex' => 'Enter a whole number or a guest range, such as 2 or 8-10.']);

        if (array_key_exists('price_on_request', $data)) {
            $data['price_on_request'] = $priceOnRequest;
        }

        if (array_key_exists('capacity', $data)) {
            $data['capacity_from'] = null;
            if ($data['capacity'] !== null) {
                $bounds = preg_split('/\s*[-–]\s*/u', (string) $data['capacity']);
                $upper = (int) end($bounds);
                if ($upper > 2147483647 || (int) $bounds[0] > $upper) {
                    throw ValidationException::withMessages(['capacity' => 'Enter a range from smallest to largest, within the supported guest limit.']);
                }
                $data['capacity'] = $upper;
                $data['capacity_from'] = (int) $bounds[0] < $upper ? (int) $bounds[0] : null;
            }
        }

        return $data;
    }

    public function update(Request $request, ListingRate $listingRate): RedirectResponse
    {
        $section = $request->validate(['section' => ['sometimes', Rule::in(['price', 'promo', 'remove-promo'])]])['section'] ?? null;
        $promo = ['promo_rate', 'promo_starts_on', 'promo_ends_on'];
        $fields = match ($section) {
            'price' => ['regular_rate', 'published'],
            'promo', 'remove-promo' => $promo,
            default => ['regular_rate', 'published', ...$promo],
        };
        $amount = self::AMOUNT_RULES;
        $filters = DB::transaction(function () use ($request, $listingRate, $section, $fields, $promo, $amount): array {
            $current = ListingRate::lockForUpdate()->findOrFail($listingRate->key);
            $changes = $section === 'remove-promo' ? array_fill_keys($promo, null) : $request->only($fields);
            $values = $current->only(array_diff(['regular_rate', 'published', ...$promo], $fields)) + $changes;
            $data = Validator::make($values, [
                'regular_rate' => ['present', 'nullable', 'required_with:promo_rate', ...$amount],
                'published' => ['required', 'boolean'],
                'promo_rate' => ['present', 'nullable', Rule::requiredIf($section === 'promo'), 'required_with:promo_starts_on,promo_ends_on', 'lt:regular_rate', ...$amount],
                'promo_starts_on' => ['present', 'nullable', 'required_with:promo_rate', 'date_format:Y-m-d'],
                'promo_ends_on' => ['present', 'nullable', 'required_with:promo_rate', 'date_format:Y-m-d', 'after_or_equal:promo_starts_on'],
            ], [
                'promo_rate.lt' => 'The promo rate must be lower than the regular rate.',
                'regular_rate.required_with' => 'Set a regular rate before saving a promotion.',
            ])->validate();
            $current->update(array_intersect_key($data, array_flip($fields)));

            return $current->status === 'archived' ? ['archived' => 1] : [];
        });

        $message = match ($section) {
            'promo' => 'Promotion saved.',
            'remove-promo' => 'Promotion removed.',
            default => 'Listing rate saved.',
        };

        return to_route('staff.listing-rates.index', $filters)->with('status', $message);
    }
}
