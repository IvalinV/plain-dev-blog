<?php

namespace App\Filament\Forms\Components;

use App\Filament\Forms\Components\Actions\SponsoredLinkAction;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Support\Icons\Heroicon;

class SponsoredRichEditor extends RichEditor
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->tools([
            RichEditorTool::make('link')
                ->label('Link')
                ->action(arguments: '{ url: $getEditor().getAttributes(\'link\')?.href, rel: $getEditor().getAttributes(\'link\')?.rel, shouldOpenInNewTab: $getEditor().getAttributes(\'link\')?.target === \'_blank\' }')
                ->toggle()
                ->icon(Heroicon::Link),
        ]);
    }

    /**
     * @return array<Action>
     */
    public function getDefaultActions(): array
    {
        return array_map(
            fn (Action $action): Action => $action->getName() === 'link'
                ? SponsoredLinkAction::make()
                : $action,
            parent::getDefaultActions(),
        );
    }
}
