<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Post;
use App\Models\PostCategory;
use App\Services\ShortcodeService;
use App\Services\TocService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BlogController extends Controller
{
    /**
     * Display the blog catalog with search, category filtering, and featured post.
     */
    public function index(Request $request)
    {
        $query = Post::published()
            ->with(['category', 'author', 'products'])
            ->latest('published_at');

        if ($request->filled('category')) {
            $query->byCategory($request->query('category'));
        }

        if ($request->filled('search')) {
            $query->search($request->query('search'));
        }

        $categories = PostCategory::active()
            ->ordered()
            ->withPublishedPostsCount()
            ->get();

        $featuredPost = Post::published()
            ->featured()
            ->with(['category', 'author'])
            ->latest('published_at')
            ->first();

        $posts = $query->paginate(9)->withQueryString();

        return view('storefront.blog.index', compact('posts', 'categories', 'featuredPost'));
    }

    /**
     * Display a single blog article with Table of Contents, contextual commerce, and related posts.
     */
    public function show(string $slug, TocService $tocService, ShortcodeService $shortcodeService)
    {
        $post = Post::where('slug', $slug)
            ->when(! auth()->check(), fn ($q) => $q->published())
            ->with([
                'category',
                'author',
                'products' => fn ($q) => $q->active()->with('category'),
            ])
            ->firstOrFail();

        $tocResult = $tocService->generate($post->body);
        $toc = $tocResult['toc'];
        $anchoredBody = $shortcodeService->parse($tocResult['html']);

        $relatedPosts = $post->getRelatedPosts(3);

        // Sidebar banner (position = blog_sidebar)
        class_exists(Banner::class);
        /** @var mixed $blogSidebarBanner */
        $blogSidebarBanner = Cache::remember(
            'blog_sidebar_banner',
            3600,
            fn () => Banner::active()->position(Banner::POSITION_BLOG_SIDEBAR)->ordered()->first()
        );
        if ($blogSidebarBanner instanceof \__PHP_Incomplete_Class) {
            Cache::forget('blog_sidebar_banner');
            $blogSidebarBanner = Banner::active()->position(Banner::POSITION_BLOG_SIDEBAR)->ordered()->first();
        }

        return view('storefront.blog.show', compact('post', 'toc', 'anchoredBody', 'relatedPosts', 'blogSidebarBanner'));
    }
}
