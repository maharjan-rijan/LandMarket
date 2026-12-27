<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{DocumentRequest, Land, LandDocument};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DocumentAccessController extends Controller
{
    private function ownLand(Request $r, string $id): Land
    {
        $land = Land::findOrFail($id);
        abort_unless((string)$land->owner_id === (string)$r->user()->id, 403, 'Not your listing.');
        return $land;
    }

    private function approved(Request $r, string $landId): bool
    {
        return DocumentRequest::where('land_id', $landId)
            ->where('buyer_id', (string)$r->user()->id)->where('status', 'approved')->exists();
    }

    // ---- seller

    public function manage(Request $r, string $id)
    {
        $land = $this->ownLand($r, $id);
        return [
            'title' => $land->title,
            'types' => $land->documents ?? [],
            'documents' => LandDocument::where('land_id', $id)->get(),
            'requests' => DocumentRequest::where('land_id', $id)->latest()->get(),
        ];
    }

    /** Upload or replace the files of one document type */
    public function replace(Request $r, string $id)
    {
        $land = $this->ownLand($r, $id);
        $r->validate([
            'type' => ['required', Rule::in((array)$land->documents)],
            'files' => 'required|array|max:2',
            'files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        $type = $r->input('type');
        $files = $r->file('files');

        $clean = fn($s) => preg_replace('/[\s-]+/', '_', strtolower(trim($s)));
        $slug = $clean(preg_replace('/\(.*?\)/', '', $type));
        $names = array_map(fn($f) => $clean(pathinfo($f->getClientOriginalName(), PATHINFO_FILENAME)), $files);
        sort($names);
        $ok = $type === 'Citizenship'
            ? in_array($names, [['citizenship'], ['citizenship_back', 'citizenship_front']], true)
            : $names === [$slug];
        abort_unless($ok, 422, 'Please Rename the document.');

        $old = LandDocument::where('land_id', $id)->where('type', $type)->get();
        foreach ($files as $file) {
            LandDocument::create([
                'land_id' => $id, 'type' => $type,
                'name' => $file->getClientOriginalName(),
                'sha256' => hash_file('sha256', $file->getRealPath()),
                'path' => $file->store("land-documents/$id", 'local'),
            ]);
        }
        foreach ($old as $doc) { // removed only after the new files are saved
            Storage::disk('local')->delete($doc->path);
            $doc->delete();
        }
        return response()->noContent();
    }

    public function respond(Request $r, string $id)
    {
        $v = $r->validate(['status' => 'required|in:approved,rejected,revoked']);
        $req = DocumentRequest::findOrFail($id);
        $this->ownLand($r, $req->land_id);
        $req->update(['status' => $v['status']]);
        return $req;
    }

    // ---- buyer

    public function access(Request $r, string $id)
    {
        $req = DocumentRequest::where('land_id', $id)->where('buyer_id', (string)$r->user()->id)->first();
        return [
            'status' => $req?->status,
            'documents' => $req?->status === 'approved' ? LandDocument::where('land_id', $id)->get() : [],
        ];
    }

    public function requestAccess(Request $r, string $id)
    {
        $land = Land::findOrFail($id);
        abort_unless($land->status === 'active', 422, 'This land is not available.');
        $req = DocumentRequest::firstOrNew(['land_id' => $id, 'buyer_id' => (string)$r->user()->id]);
        if (!in_array($req->status, ['pending', 'approved'], true)) {
            $req->fill(['buyer_name' => $r->user()->name, 'buyer_email' => $r->user()->email,
                        'status' => 'pending'])->save();
        }
        return response()->json(['status' => $req->status], 201);
    }

    // ---- file: the owner, or a buyer the owner approved

    public function file(Request $r, string $id)
    {
        $doc = LandDocument::findOrFail($id);
        $land = Land::findOrFail($doc->land_id);
        abort_unless((string)$land->owner_id === (string)$r->user()->id
            || $this->approved($r, $doc->land_id), 403, 'You do not have access.');

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        return $disk->response($doc->path, $doc->name, ['Cache-Control' => 'private, no-store']);
    }
}
