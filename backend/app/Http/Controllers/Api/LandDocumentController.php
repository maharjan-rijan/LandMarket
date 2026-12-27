<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Land, LandDocument};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LandDocumentController extends Controller
{
    public function store(Request $request, string $id)
    {
        $land = Land::findOrFail($id);
        abort_unless((string)$land->owner_id === (string)$request->user()->id, 403);
        $request->validate([
            'documents' => 'required|array',
            'documents.*' => 'required|array|max:2',
            'documents.*.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        $groups = $request->file('documents');
        $types = array_keys($groups);
        $declared = (array)$land->documents;

        $this->check(!array_diff(['Lalpurja', 'Citizenship'], $types), 'Lalpurja and Citizenship are required.');
        $this->check(
            !array_diff($types, $declared) && !array_diff($declared, $types),
            'Upload exactly the documents you selected.'
        );

        // "Naksa (trace map)" expects naksa.pdf: text in brackets is ignored
        $clean = fn($s) => preg_replace('/[\s-]+/', '_', strtolower(trim($s)));
        $slug = fn($type) => $clean(preg_replace('/\(.*?\)/', '', $type));
        foreach ($groups as $type => $files) {
            $names = array_map(fn($f) => $clean(pathinfo($f->getClientOriginalName(), PATHINFO_FILENAME)), $files);
            sort($names);
            $ok = $type === 'Citizenship'
                ? in_array($names, [['citizenship'], ['citizenship_back', 'citizenship_front']], true)
                : $names === [$slug($type)];
            $this->check($ok, "Please Rename the document. ($type)");
        }

        LandDocument::where('land_id', (string)$land->id)->delete(); // replace on re-upload
        foreach ($groups as $type => $files) {
            foreach ($files as $file) {
                LandDocument::create([
                    'land_id' => (string)$land->id,
                    'type' => $type,
                    'name' => $file->getClientOriginalName(),
                    'sha256' => hash_file('sha256', $file->getRealPath()),
                    'path' => $file->store("land-documents/{$land->id}", 'local'), // private
                ]);
            }
        }
        return response()->json(['message' => 'Documents uploaded.'], 201);
    }

    private function check(bool $ok, string $message): void
    {
        if (!$ok) throw ValidationException::withMessages(['documents' => $message]);
    }
}
