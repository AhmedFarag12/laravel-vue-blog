<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\PostService;
use App\Services\TrendingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PostController extends Controller
{
    public function __construct(
        private readonly PostService $posts,
        private readonly TrendingService $trending,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $feed = $this->posts->feed(
            filters: $request->only(['category', 'tag', 'search']),
            perPage: (int) $request->integer('per_page', 9),
            page: (int) $request->integer('page', 1),
        );

        return PostResource::collection($feed);
    }

    public function trending(): AnonymousResourceCollection
    {
        return PostResource::collection($this->trending->top(5));
    }

    public function show(string $slug): PostResource
    {
        return new PostResource($this->posts->show($slug));
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $post = $this->posts->create($request->user(), $request->validated());

        return (new PostResource($post))->response()->setStatusCode(201);
    }

    public function update(UpdatePostRequest $request, Post $post): PostResource
    {
        $this->authorize('update', $post);

        return new PostResource($this->posts->update($post, $request->validated()));
    }

    public function destroy(Request $request, Post $post): JsonResponse
    {
        $this->authorize('delete', $post);

        $this->posts->delete($post);

        return response()->json(['message' => 'Post deleted.']);
    }
}
