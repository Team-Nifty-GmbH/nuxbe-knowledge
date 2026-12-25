<?php

namespace TeamNiftyGmbH\NuxbeKnowledge\Livewire\Forms;

use FluxErp\Livewire\Forms\FluxForm;
use FluxErp\Support\Livewire\Attributes\ExcludeFromActionData;
use Livewire\Attributes\Locked;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\CreateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Actions\KnowledgeArticle\UpdateKnowledgeArticle;
use TeamNiftyGmbH\NuxbeKnowledge\Support\KnowledgeHtml;

class KnowledgeArticleForm extends FluxForm
{
    public ?string $change_summary = null;

    public ?string $content = null;

    #[ExcludeFromActionData, Locked]
    public bool $contentLoaded = true;

    #[Locked]
    public ?int $id = null;

    public array $categories = [];

    public bool $is_published = true;

    public array $roles = [];

    public int $sort_order = 0;

    public array $tenants = [];

    public array $users = [];

    public ?string $title = null;

    public string $visibility_mode = 'public';

    public function getActions(): array
    {
        return [
            'create' => CreateKnowledgeArticle::class,
            'update' => UpdateKnowledgeArticle::class,
        ];
    }

    /**
     * Reading an article leaves its text out of the page state. Such a form must not save an empty text.
     */
    public function toActionData(): array
    {
        $data = parent::toActionData();

        if (! $this->contentLoaded) {
            unset($data['content']);
        }

        return $data;
    }

    public function dropContent(): void
    {
        $this->content = null;
        $this->contentLoaded = false;
        unset($this->loadedData['content']);
    }

    public function loadContent(?string $content): void
    {
        $this->content = $content;
        $this->contentLoaded = true;
        $this->loadedData['content'] = $content;
    }

    /**
     * A save that fails leaves the stored text in the form, and the editor drops images that sit in the text.
     */
    public function linkImages(): void
    {
        $this->content = KnowledgeHtml::linkImages($this->content, $this->id);

        // Linked the same way, so an untouched text still counts as untouched
        if (isset($this->loadedData['content'])) {
            $this->loadedData['content'] = KnowledgeHtml::linkImages($this->loadedData['content'], $this->id);
        }
    }

    public function modalName(): string
    {
        return 'edit-knowledge-article-modal';
    }
}
