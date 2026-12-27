<?php

namespace App\Http\Controllers\Api;

use App\Models\{Listing, LandDocument, OwnershipRecord, User};

use App\Http\Controllers\Controller;
use App\Services\OwnershipLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ListingController extends Controller
{
    public function search(Request $request)
    {
        $v = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'km'  => 'required|numeric|between:0.1,100',
        ]);
        return Listing::where('status', 'approved')
            ->whereRaw(['location' => ['$geoWithin' => ['$centerSphere' =>
            [[(float)$v['lng'], (float)$v['lat']], $v['km'] / 6378.1]]]])
            ->limit(200)->get(['title', 'price', 'area_sqm', 'location']);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'seller', 403);
        $v = $request->validate([
            'title' => 'required|string|max:150',
            'price' => 'required|numeric|min:1',
            'area_sqm' => 'required|numeric|min:1',
            'district' => 'required|string',
            'municipality' => 'required|string',
            'ward' => 'required|integer|min:1',
            'kitta_no' => 'required|string|max:30',
            'province' => 'nullable|string',
            'tole' => 'nullable|string|max:150',
            'roadFt' => 'nullable|numeric|min:4',
            'facing' => 'nullable|string|max:20',
            'documents' => 'nullable|array',
            'documents.*' => 'string|max:50',
            'description' => 'nullable|string|max:2000',
        ]);
        $listing = new Listing($v);
        $listing->plot_key = mb_strtolower(implode('|', array_map(
            'trim',
            [$v['district'], $v['municipality'], (string)$v['ward'], $v['kitta_no']]
        )));
        $listing->owner_id = (string)$request->user()->id;
        $listing->status = 'pending';
        $listing->save();
        return response()->json($listing, 201);
    }

    public function upload(Request $request, string $id)
    {
        $listing = Listing::findOrFail($id);
        abort_unless((string)$listing->owner_id === (string)$request->user()->id, 403);
        $request->validate(['document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120']);
        $file = $request->file('document');
        $doc = LandDocument::create([
            'listing_id' => (string)$listing->id,
            'sha256' => hash_file('sha256', $file->getRealPath()),
            'path' => $file->store('land-documents', 'local'), // private disk
        ]);
        $listing->status = 'pending'; // new evidence needs a new review
        $listing->save();
        return response()->json($doc, 201);
    }

    private function flags(Listing $l): array
    {
        $flags = [];
        if (Listing::where('plot_key', $l->plot_key)->where('_id', '!=', $l->id)->exists()) {
            $flags[] = 'Same kitta number appears in another listing';
        }
        $hashes = LandDocument::where('listing_id', (string)$l->id)->get()->pluck('sha256')->all();
        if (
            $hashes && LandDocument::whereIn('sha256', $hashes)
            ->where('listing_id', '!=', (string)$l->id)->exists()
        ) {
            $flags[] = 'A document file is reused from another listing';
        }
        if (!$hashes) $flags[] = 'No documents uploaded';
        return $flags;
    }

    private function admin(Request $r): void
    {
        abort_unless($r->user()->role === 'admin', 403);
    }

    public function queue(Request $request)
    {
        $this->admin($request);
        return Listing::where('status', 'pending')->get()
            ->map(fn($l) => [
                'listing' => $l,
                'flags' => $this->flags($l),
                'documents' => LandDocument::where('listing_id', (string)$l->id)->get()
            ]);
    }

    public function document(Request $request, string $id)
    {
        $this->admin($request);

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk =  Storage::disk('local');

        return $disk->download(LandDocument::findOrFail($id)->path);
    }

    public function review(Request $request, string $id)
    {
        $this->admin($request);
        $v = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'note' => 'required_if:decision,rejected|nullable|string|max:500'
        ]);
        $listing = Listing::findOrFail($id);
        abort_unless($listing->status === 'pending', 409, 'Not awaiting review');
        $listing->status = $v['decision'];
        $listing->review_note = $v['note'] ?? null;
        $listing->reviewed_by = (string)$request->user()->id;
        $listing->save();
        if ($listing->status === 'approved') {
            app(\App\Services\AlertMatcher::class)->run($listing);
        }
        return $listing;
    }

    public function transfer(Request $request, string $id, OwnershipLedger $ledger)
    {
        $this->admin($request);
        $v = $request->validate(['to_user_id' => 'required|string']);
        User::findOrFail($v['to_user_id']);
        $listing = Listing::findOrFail($id);
        abort_unless($listing->status === 'approved', 409, 'Listing is not approved');
        return $ledger->transfer($listing, $v['to_user_id']);
    }

    public function history(string $id, OwnershipLedger $ledger)
    {
        $listing = Listing::findOrFail($id);
        return [
            'check' => $ledger->verify($listing),
            'records' => OwnershipRecord::where('listing_id', $id)->orderBy('seq')->get()
        ];
    }
}
