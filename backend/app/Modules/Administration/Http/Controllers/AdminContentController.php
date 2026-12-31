<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Modules\Administration\Models\Banner;
use App\Modules\Administration\Models\InfoPage;
use App\Modules\Notifications\Models\MessageTemplate;
use App\Modules\Products\Models\Category;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Administration du contenu (ADM-02/04/06) : catégories, bannières,
 * pages d'information, modèles de messages.
 */
class AdminContentController extends ApiController
{
    // ---------------- Catégories (ADM-02) ----------------

    /** GET /admin/categories — arborescence des catégories. */
    public function categories(): JsonResponse
    {
        return $this->ok(Category::with('parent:id,name')->orderBy('position')->get()
            ->map(fn (Category $c) => [
                'id' => $c->id, 'name' => $c->name, 'slug' => $c->slug,
                'parent_id' => $c->parent_id, 'is_active' => $c->is_active,
                'position' => $c->position,
            ]));
    }

    /** POST /admin/categories — créer une catégorie. */
    public function storeCategory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'icon' => ['nullable', 'string', 'max:50'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);

        $category = Category::create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug(Category::class, $data['name']),
            'parent_id' => $data['parent_id'] ?? null,
            'icon' => $data['icon'] ?? null,
            'position' => $data['position'] ?? 0,
        ]);

        return $this->created(['id' => $category->id, 'slug' => $category->slug]);
    }

    /** PATCH /admin/categories/{category} — modifier / activer-désactiver. */
    public function updateCategory(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'icon' => ['nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);

        $category->update($data);

        return $this->ok(['id' => $category->id, 'is_active' => $category->is_active]);
    }

    // ---------------- Bannières (ADM-04) ----------------

    /** GET /admin/banners */
    public function banners(): JsonResponse
    {
        return $this->ok(Banner::orderBy('position_order')->get()
            ->map(fn (Banner $b) => $this->bannerPayload($b)));
    }

    /** POST /admin/banners */
    public function storeBanner(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'image' => ['nullable', 'image', 'max:4096'],
            'link' => ['nullable', 'string', 'max:500'],
            'position' => ['sometimes', Rule::in(['home_hero', 'home_mid', 'catalog_top'])],
            'audience' => ['sometimes', Rule::in(['all', 'client', 'merchant', 'courier'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
            'position_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $banner = Banner::create([
            ...$data,
            'image_path' => $request->hasFile('image') ? $request->file('image')->store('banners', 'public') : null,
        ]);

        return $this->created($this->bannerPayload($banner));
    }

    /** PATCH /admin/banners/{banner} */
    public function updateBanner(Request $request, Banner $banner): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:150'],
            'image' => ['nullable', 'image', 'max:4096'],
            'link' => ['nullable', 'string', 'max:500'],
            'position' => ['sometimes', Rule::in(['home_hero', 'home_mid', 'catalog_top'])],
            'audience' => ['sometimes', Rule::in(['all', 'client', 'merchant', 'courier'])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
            'position_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('banners', 'public');
        }
        unset($data['image']);

        $banner->update($data);

        return $this->ok($this->bannerPayload($banner->fresh()));
    }

    /** DELETE /admin/banners/{banner} */
    public function destroyBanner(Banner $banner): JsonResponse
    {
        $banner->delete();

        return $this->ok(['deleted' => true]);
    }

    // ---------------- Pages d'information (ADM-04) ----------------

    /** GET /admin/info-pages */
    public function infoPages(): JsonResponse
    {
        return $this->ok(InfoPage::orderBy('slug')->get()
            ->map(fn (InfoPage $p) => $this->infoPagePayload($p)));
    }

    /** POST /admin/info-pages */
    public function storeInfoPage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:80', 'alpha_dash'],
            'title' => ['required', 'string', 'max:150'],
            'content' => ['required', 'string'],
            'type' => ['sometimes', Rule::in(['page', 'faq', 'legal'])],
            'locale' => ['sometimes', 'string', 'size:2'],
            'audience' => ['sometimes', Rule::in(['all', 'client', 'merchant', 'courier'])],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $page = InfoPage::create($data);

        return $this->created($this->infoPagePayload($page));
    }

    /** PATCH /admin/info-pages/{infoPage} */
    public function updateInfoPage(Request $request, InfoPage $infoPage): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:150'],
            'content' => ['sometimes', 'string'],
            'type' => ['sometimes', Rule::in(['page', 'faq', 'legal'])],
            'locale' => ['sometimes', 'string', 'size:2'],
            'audience' => ['sometimes', Rule::in(['all', 'client', 'merchant', 'courier'])],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $infoPage->update($data);

        return $this->ok($this->infoPagePayload($infoPage->fresh()));
    }

    /** DELETE /admin/info-pages/{infoPage} */
    public function destroyInfoPage(InfoPage $infoPage): JsonResponse
    {
        $infoPage->delete();

        return $this->ok(['deleted' => true]);
    }

    // ---------------- Modèles de messages (ADM-06) ----------------

    /** GET /admin/message-templates */
    public function templates(): JsonResponse
    {
        return $this->ok(MessageTemplate::orderBy('key')->orderBy('locale')->get()
            ->map(fn (MessageTemplate $t) => [
                'id' => $t->id, 'key' => $t->key, 'channel' => $t->channel,
                'locale' => $t->locale, 'subject' => $t->subject, 'body' => $t->body,
                'is_active' => $t->is_active,
            ]));
    }

    /** POST /admin/message-templates — créer ou mettre à jour (upsert par key+channel+locale). */
    public function storeTemplate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:60'],
            'channel' => ['sometimes', Rule::in(['push', 'sms', 'whatsapp', 'in_app'])],
            'locale' => ['sometimes', 'string', 'size:2'],
            'subject' => ['nullable', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $template = MessageTemplate::updateOrCreate(
            [
                'key' => $data['key'],
                'channel' => $data['channel'] ?? 'push',
                'locale' => $data['locale'] ?? 'fr',
            ],
            [
                'subject' => $data['subject'] ?? null,
                'body' => $data['body'],
                'is_active' => $data['is_active'] ?? true,
            ]
        );

        return $this->created(['id' => $template->id, 'key' => $template->key]);
    }

    // ------------------------------------------------------------------

    private function bannerPayload(Banner $b): array
    {
        return [
            'id' => $b->id, 'title' => $b->title, 'image_path' => $b->image_path,
            'link' => $b->link, 'position' => $b->position, 'audience' => $b->audience,
            'starts_at' => $b->starts_at?->toIso8601String(), 'ends_at' => $b->ends_at?->toIso8601String(),
            'is_active' => $b->is_active, 'position_order' => $b->position_order,
        ];
    }

    private function infoPagePayload(InfoPage $p): array
    {
        return [
            'id' => $p->id, 'slug' => $p->slug, 'title' => $p->title, 'content' => $p->content,
            'type' => $p->type, 'locale' => $p->locale, 'audience' => $p->audience,
            'is_published' => $p->is_published,
        ];
    }

    private function uniqueSlug(string $model, string $name): string
    {
        $slug = Str::slug($name);
        $base = $slug;
        $i = 1;
        while ($model::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }
}
