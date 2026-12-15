<?php

namespace App\Livewire\Ksdas;

use App\Services\DocumentModuleAService;

class DocumentsLivewire extends RoleScopedLivewire
{
    public string $docType = '';

    public function mount(): void
    {
        parent::mount();
    }

    protected function reactPage(): string
    {
        return 'shared/documents';
    }

    protected function reactProps(): array
    {
        $props = parent::reactProps();
        $auth = request()->attributes->get('auth');
        $type = $this->docType !== '' ? $this->docType : null;

        return array_merge($props, [
            'docType' => $type,
            'documents' => app(DocumentModuleAService::class)->listDocuments($type, $auth),
        ]);
    }
}
