<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Models;

use FluxErp\Contracts\ExcludedFromSearch;
use FluxErp\Models\FluxModel;
use FluxErp\Models\Role;
use FluxErp\Models\Tenant;
use FluxErp\Models\User;
use FluxErp\Settings\SearchSettings;
use FluxErp\Traits\Model\Categorizable;
use FluxErp\Traits\Model\HasAttributeTranslations;
use FluxErp\Traits\Model\HasPackageFactory;
use FluxErp\Traits\Model\HasTenantAssignment;
use FluxErp\Traits\Model\HasTenants;
use FluxErp\Traits\Model\HasUserModification;
use FluxErp\Traits\Model\HasUuid;
use FluxErp\Traits\Model\InteractsWithMedia;
use FluxErp\Traits\Model\SoftDeletes;
use FluxErp\Traits\Scout\Searchable;
use Generator;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\File;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Database\Factories\KnowledgeArticleFactory;

class KnowledgeArticle extends FluxModel implements ExcludedFromSearch, HasMedia
{
    use Categorizable, HasAttributeTranslations, HasPackageFactory, HasTenantAssignment, HasTenants, HasUserModification, HasUuid, InteractsWithMedia, SoftDeletes;
    use Searchable {
        embedderDefinition as protected baseEmbedderDefinition;
    }

    protected static function booted(): void
    {
        static::creating(function (KnowledgeArticle $article): void {
            if (! $article->slug) {
                $article->slug = Str::slug($article->title);
            }
        });
    }

    protected static function newFactory(): Factory
    {
        return KnowledgeArticleFactory::new();
    }

    protected function casts(): array
    {
        return [
            'is_locked' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        // The indexed text is the markdown copy derived on save, or the stripped
        // HTML content when that copy is missing. This plain text is what both the
        // keyword index and the embedder receive; the raw HTML is never indexed.
        return [
            'id' => $this->getKey(),
            'title' => $this->title,
            'content_markdown' => $this->content_markdown ?: trim(strip_tags((string) $this->content)),
            'is_published' => $this->is_published,
            'visibility_mode' => $this->visibility_mode,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('editor-images')
            ->acceptsFile(function (File $file): bool {
                return str_starts_with($file->mimeType, 'image/');
            })
            ->useDisk('local');

        $this->addMediaCollection('attachments')
            ->useDisk('local');

        $this->addMediaCollection('scans')
            ->acceptsFile(function (File $file): bool {
                return $file->mimeType === 'application/pdf'
                    || str_starts_with($file->mimeType, 'image/');
            })
            ->useDisk('local');
    }

    /**
     * Whoever may read the article may read its files, same as the route knowledge.media.
     */
    public function allowsMediaAccess(): bool
    {
        $user = auth()->user();

        return resolve_static(static::class, 'query')
            ->visibleToUser($user)
            ->draftsOnlyForEditors($user, resolve_static(UpdateKnowledgeArticle::class, 'canPerformAction', [false]))
            ->whereKey($this->getKey())
            ->exists();
    }

    public function storesMediaPrivately(): bool
    {
        return true;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'knowledge_article_role')
            ->withPivot('permission_level')
            ->withTimestamps();
    }

    /**
     * The tenants this article belongs to. None means every tenant, and a user
     * assigned to tenants only reads the articles of theirs (HasTenantAssignment).
     */
    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'knowledge_article_tenant');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'knowledge_article_user')
            ->withPivot('permission_level')
            ->withTimestamps();
    }

    public function versions(): HasMany
    {
        return $this->hasMany(KnowledgeArticleVersion::class)->orderByDesc('version_number');
    }

    /**
     * Every stored text an embedded image can sit in, the current ones first.
     *
     * @return Generator<int, ?string>
     */
    public function textsWithImages(bool $withVersions = true): Generator
    {
        yield $this->getRawOriginal('content');
        yield from $this->translatedContents($this);

        if (! $withVersions) {
            return;
        }

        foreach ($this->versions()->pluck('id') as $versionId) {
            // One at a time, a single text can be many megabytes large
            $version = $this->versions()->whereKey($versionId)->first(['id', 'content']);

            yield $version?->getRawOriginal('content');

            if ($version) {
                yield from $this->translatedContents($version);
            }
        }
    }

    /**
     * What this article was condensed from, when it was not written by hand -- a
     * closed ticket or order. Polymorphic because condensation feeds on both.
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Drafts are for whoever may edit articles, plus the author of each draft so a
     * freshly written one can be read back.
     */
    public function scopeDraftsOnlyForEditors(Builder $query, ?Authenticatable $user, bool $mayEditArticles): Builder
    {
        if ($mayEditArticles) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user): void {
            $q->where('is_published', true);

            if ($user instanceof Model) {
                $q->orWhere($this->getCreatedByColumn(), $user->getMorphClass().':'.$user->getKey());
            }
        });
    }

    public function scopeVisibleToUser(Builder $query, ?Authenticatable $user): Builder
    {
        if (! $user) {
            return $query->where('visibility_mode', 'public');
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return $query;
        }

        // Direct assignments point at users; any other authenticatable (an API token) with the same key matches none
        $userId = $user instanceof User ? $user->getKey() : null;
        $userRoleIds = [];
        if (method_exists($user, 'roles')) {
            $userRoleIds = $user->roles->pluck('id')->toArray();
        }

        return $query->where(function (Builder $q) use ($userId, $userRoleIds): void {
            // Public articles are always visible
            $q->where('visibility_mode', 'public');

            // Whitelist: user is directly assigned OR has matching role
            $q->orWhere(function (Builder $sub) use ($userId, $userRoleIds): void {
                $sub->where('visibility_mode', 'whitelist')
                    ->where(function (Builder $inner) use ($userId, $userRoleIds): void {
                        // Article has direct user assignment
                        $inner->whereHas('users', function (Builder $userQuery) use ($userId): void {
                            $userQuery->where('users.id', $userId);
                        });

                        if (! empty($userRoleIds)) {
                            // OR article has matching role
                            $inner->orWhereHas('roles', function (Builder $roleQuery) use ($userRoleIds): void {
                                $roleQuery->whereIn('roles.id', $userRoleIds);
                            });
                        }

                        // OR no own assignments -> fallback to category
                        $inner->orWhere(function (Builder $fallback) use ($userId, $userRoleIds): void {
                            $fallback->whereDoesntHave('roles')
                                ->whereDoesntHave('users')
                                ->where(function (Builder $catFallback) use ($userId, $userRoleIds): void {
                                    // Category has matching user
                                    $catFallback->whereHas('categories', function (Builder $catQuery) use ($userId): void {
                                        $catQuery->whereHas('knowledgeUsers', function (Builder $cuQuery) use ($userId): void {
                                            $cuQuery->where('visibility_mode', 'whitelist')
                                                ->where('knowledge_category_user.user_id', $userId);
                                        });
                                    });

                                    if (! empty($userRoleIds)) {
                                        // OR category has matching role
                                        $catFallback->orWhereHas('categories', function (Builder $catQuery) use ($userRoleIds): void {
                                            $catQuery->whereHas('knowledgeRoles', function (Builder $crQuery) use ($userRoleIds): void {
                                                $crQuery->where('visibility_mode', 'whitelist')
                                                    ->whereIn('knowledge_category_role.role_id', $userRoleIds);
                                            });
                                        });
                                    }
                                });
                        });

                        // OR no own assignments and no category assignments -> visible
                        $inner->orWhere(function (Builder $noRestriction): void {
                            $noRestriction->whereDoesntHave('roles')
                                ->whereDoesntHave('users')
                                ->whereDoesntHave('categories', function (Builder $catQuery): void {
                                    $catQuery->where(function (Builder $catCheck): void {
                                        $catCheck->whereHas('knowledgeRoles', function (Builder $crQuery): void {
                                            $crQuery->where('visibility_mode', 'whitelist');
                                        })
                                            ->orWhereHas('knowledgeUsers', function (Builder $cuQuery): void {
                                                $cuQuery->where('visibility_mode', 'whitelist');
                                            });
                                    });
                                });
                        });
                    });
            });

            // Blacklist: user is NOT directly assigned AND does NOT have matching role
            $q->orWhere(function (Builder $sub) use ($userId, $userRoleIds): void {
                $sub->where('visibility_mode', 'blacklist')
                    ->where(function (Builder $inner) use ($userId, $userRoleIds): void {
                        // Article has own assignments and user is NOT in them
                        $inner->where(function (Builder $hasAssignments) use ($userId, $userRoleIds): void {
                            $hasAssignments->where(function (Builder $check): void {
                                $check->whereHas('roles')->orWhereHas('users');
                            })
                                ->whereDoesntHave('users', function (Builder $userQuery) use ($userId): void {
                                    $userQuery->where('users.id', $userId);
                                })
                                ->where(function (Builder $roleCheck) use ($userRoleIds): void {
                                    if (! empty($userRoleIds)) {
                                        $roleCheck->whereDoesntHave('roles', function (Builder $roleQuery) use ($userRoleIds): void {
                                            $roleQuery->whereIn('roles.id', $userRoleIds);
                                        });
                                    }
                                });
                        })
                        // OR no own assignments -> fallback to category
                            ->orWhere(function (Builder $fallback) use ($userId, $userRoleIds): void {
                                $fallback->whereDoesntHave('roles')
                                    ->whereDoesntHave('users')
                                    ->where(function (Builder $catCheck) use ($userId, $userRoleIds): void {
                                        // Category has blacklist assignments and user is NOT in them
                                        $catCheck->where(function (Builder $hasCatAssignments) use ($userId, $userRoleIds): void {
                                            $hasCatAssignments->whereHas('categories', function (Builder $catQuery): void {
                                                $catQuery->where(function (Builder $check): void {
                                                    $check->whereHas('knowledgeRoles', function (Builder $crQuery): void {
                                                        $crQuery->where('visibility_mode', 'blacklist');
                                                    })
                                                        ->orWhereHas('knowledgeUsers', function (Builder $cuQuery): void {
                                                            $cuQuery->where('visibility_mode', 'blacklist');
                                                        });
                                                });
                                            })
                                                ->whereDoesntHave('categories', function (Builder $catQuery) use ($userId): void {
                                                    $catQuery->whereHas('knowledgeUsers', function (Builder $cuQuery) use ($userId): void {
                                                        $cuQuery->where('visibility_mode', 'blacklist')
                                                            ->where('knowledge_category_user.user_id', $userId);
                                                    });
                                                });

                                            if (! empty($userRoleIds)) {
                                                $hasCatAssignments->whereDoesntHave('categories', function (Builder $catQuery) use ($userRoleIds): void {
                                                    $catQuery->whereHas('knowledgeRoles', function (Builder $crQuery) use ($userRoleIds): void {
                                                        $crQuery->where('visibility_mode', 'blacklist')
                                                            ->whereIn('knowledge_category_role.role_id', $userRoleIds);
                                                    });
                                                });
                                            }
                                        })
                                        // OR no category assignments -> visible
                                            ->orWhereDoesntHave('categories', function (Builder $catQuery): void {
                                                $catQuery->where(function (Builder $check): void {
                                                    $check->whereHas('knowledgeRoles', function (Builder $crQuery): void {
                                                        $crQuery->where('visibility_mode', 'blacklist');
                                                    })
                                                        ->orWhereHas('knowledgeUsers', function (Builder $cuQuery): void {
                                                            $cuQuery->where('visibility_mode', 'blacklist');
                                                        });
                                                });
                                            });
                                    });
                            });
                    });
            });
        });
    }

    public function userCanEdit(?Authenticatable $user): bool
    {
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }

        // The author keeps edit rights on their own article, whatever the assignments say
        if (
            $user instanceof Model
            && $this->getRawOriginal($this->getCreatedByColumn()) === $user->getMorphClass().':'.$user->getKey()
        ) {
            return true;
        }

        // Direct assignments point at users; any other authenticatable (an API token) with the same key matches none
        $userId = $user instanceof User ? $user->getKey() : null;
        $userRoleIds = [];
        if (method_exists($user, 'roles')) {
            $userRoleIds = $user->roles->pluck('id')->toArray();
        }

        // Check article-level direct user assignment
        $hasArticleUserEdit = $this->users()
            ->wherePivot('permission_level', 'edit')
            ->where('users.id', $userId)
            ->exists();

        if ($hasArticleUserEdit) {
            return true;
        }

        // Check article-level roles
        $articleEditRoles = $this->roles()
            ->wherePivot('permission_level', 'edit')
            ->pluck('roles.id')
            ->toArray();

        // Read assignments mean nothing on a public article, so only edit rows take over from the categories
        $hasArticleAssignments = $this->visibility_mode === 'public'
            ? ! empty($articleEditRoles) || $this->users()->wherePivot('permission_level', 'edit')->exists()
            : $this->roles()->count() > 0 || $this->users()->count() > 0;

        if ($hasArticleAssignments) {
            return ! empty($userRoleIds) && ! empty(array_intersect($userRoleIds, $articleEditRoles));
        }

        // Fallback to category-level assignments
        $categoryIds = $this->categories()->pluck('categories.id')->toArray();

        if (empty($categoryIds)) {
            return false;
        }

        // Check category-level user assignment
        $hasCategoryUserEdit = KnowledgeCategoryUser::query()
            ->whereIn('category_id', $categoryIds)
            ->where('user_id', $userId)
            ->where('permission_level', 'edit')
            ->exists();

        if ($hasCategoryUserEdit) {
            return true;
        }

        // Check category-level role assignment
        if (! empty($userRoleIds)) {
            return KnowledgeCategoryRole::query()
                ->whereIn('category_id', $categoryIds)
                ->whereIn('role_id', $userRoleIds)
                ->where('permission_level', 'edit')
                ->exists();
        }

        return false;
    }

    /**
     * @return Generator<int, ?string>
     */
    protected function translatedContents(KnowledgeArticle|KnowledgeArticleVersion $model): Generator
    {
        $translations = $model->attributeTranslations()->where('attribute', 'content');

        foreach ((clone $translations)->pluck('id') as $translationId) {
            yield (clone $translations)->whereKey($translationId)->value('value');
        }
    }

    protected function translatableAttributes(): array
    {
        return ['title', 'content', 'content_markdown'];
    }

    protected static function embedderDefinition(SearchSettings $search): array
    {
        return array_merge(static::baseEmbedderDefinition($search), [
            'documentTemplate' => '{{doc.title}}: {{doc.content_markdown}}',
            'documentTemplateMaxBytes' => 20000,
        ]);
    }
}
