<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSiteMediaRequest;
use App\Models\Site;
use App\Models\SiteMedia;
use App\Services\Sites\MediaUploader;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** The customer's own pictures: upload, list and delete in the editor; served to visitors at /site-media/<id>. */
class SiteMediaController extends Controller
{
    public function __construct(private readonly MediaUploader $uploader) {}

    public function index(Site $site): JsonResponse
    {
        $this->authorize('view', $site);

        return response()->json(['media' => $site->media()->latest()->get()->map->toEditor()]);
    }

    public function store(StoreSiteMediaRequest $request, Site $site): JsonResponse
    {
        $media = $this->uploader->store($site, $request->file('file'), $request->maxEdge());

        return response()->json(['media' => $media->toEditor()], 201);
    }

    public function destroy(Site $site, SiteMedia $media): JsonResponse
    {
        $this->authorize('update', $site);
        abort_unless($media->site_id === $site->id, 404);

        // A picture still on the page (saved or published) would leave a hole on the website.
        $ref = $media->ref();
        if (str_contains((string) json_encode([$site->page, $site->published]), $ref)) {
            return response()->json(['message' => 'This picture is still on your website. Remove it from the page, save and publish, then delete it.'], 422);
        }
        $this->uploader->delete($media);

        return response()->json(['deleted' => true]);
    }

    /** Public: pictures are shown only while the website's free month or paid period runs. */
    public function show(string $media): BinaryFileResponse
    {
        $item = SiteMedia::with('site.subscription')->find($media);
        abort_unless($item && $item->site?->isUsable(), 404);

        return response()->file($this->uploader->absolutePath($item), [
            'Content-Type' => $item->mime,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ]);
    }
}
