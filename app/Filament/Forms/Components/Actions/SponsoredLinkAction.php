<?php

namespace App\Filament\Forms\Components\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\Width;
use InvalidArgumentException;

class SponsoredLinkAction
{
    /**
     * @param  array{url?: string|null, rel?: string|null, shouldOpenInNewTab?: bool}  $data
     * @return array{href: string|null, target: string|null, rel: string|null}
     */
    public static function linkAttributes(array $data): array
    {
        $url = $data['url'] ?? null;

        if (filled($url) && (
            ! filter_var($url, FILTER_VALIDATE_URL)
            || ! in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)
        )) {
            throw new InvalidArgumentException('Only HTTP and HTTPS URLs are allowed.');
        }

        return [
            'href' => $url,
            'target' => ($data['shouldOpenInNewTab'] ?? false) ? '_blank' : null,
            'rel' => filled($data['rel'] ?? null) ? $data['rel'] : null,
        ];
    }

    public static function make(): Action
    {
        return Action::make('link')
            ->label('Link')
            ->modalHeading('Insert link')
            ->modalWidth(Width::Large)
            ->fillForm(fn (array $arguments): array => [
                'url' => $arguments['url'] ?? null,
                'rel' => $arguments['rel'] ?? null,
                'shouldOpenInNewTab' => $arguments['shouldOpenInNewTab'] ?? false,
            ])
            ->schema([
                TextInput::make('url')
                    ->label('URL')
                    ->inputMode('url')
                    ->rules(['nullable', 'url:http,https']),
                Select::make('rel')
                    ->label('Link relationship')
                    ->placeholder('Normal link')
                    ->options([
                        'sponsored' => 'Sponsored',
                        'nofollow' => 'Nofollow',
                        'ugc' => 'User-generated content',
                    ]),
                Checkbox::make('shouldOpenInNewTab')
                    ->label('Open in new tab'),
            ])
            ->action(function (array $arguments, array $data, RichEditor $component): void {
                $isSingleCharacterSelection = ($arguments['editorSelection']['head'] ?? null) === ($arguments['editorSelection']['anchor'] ?? null);

                if (blank($data['url'] ?? null)) {
                    $component->runCommands(
                        [
                            ...($isSingleCharacterSelection ? [EditorCommand::make(
                                'extendMarkRange',
                                arguments: ['link'],
                            )] : []),
                            EditorCommand::make('unsetLink'),
                        ],
                        editorSelection: $arguments['editorSelection'],
                    );

                    return;
                }

                $component->runCommands(
                    [
                        ...($isSingleCharacterSelection ? [EditorCommand::make(
                            'extendMarkRange',
                            arguments: ['link'],
                        )] : []),
                        EditorCommand::make(
                            'setLink',
                            arguments: [self::linkAttributes($data)],
                        ),
                    ],
                    editorSelection: $arguments['editorSelection'],
                );
            });
    }
}
