<?php

namespace App\Filament\Support;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * Helpers to render bilingual (ar/en) inputs bound to JSON attributes
 * such as "title.ar" / "title.en". Arabic is the primary language.
 */
class Bilingual
{
    public static function text(string $name, string $label, bool $requiredArabic = false, int $max = 255): Grid
    {
        return Grid::make(2)->schema([
            TextInput::make("$name.ar")->label($label . ' (' . __('admin.lang.ar') . ')')->required($requiredArabic)->maxLength($max)->extraInputAttributes(['dir' => 'rtl']),
            TextInput::make("$name.en")->label($label . ' (' . __('admin.lang.en') . ')')->maxLength($max)->extraInputAttributes(['dir' => 'ltr']),
        ])->columnSpanFull();
    }

    public static function textarea(string $name, string $label, bool $requiredArabic = false, int $rows = 3): Grid
    {
        return Grid::make(2)->schema([
            Textarea::make("$name.ar")->label($label . ' (' . __('admin.lang.ar') . ')')->required($requiredArabic)->rows($rows)->maxLength(2000)->extraInputAttributes(['dir' => 'rtl']),
            Textarea::make("$name.en")->label($label . ' (' . __('admin.lang.en') . ')')->rows($rows)->maxLength(2000)->extraInputAttributes(['dir' => 'ltr']),
        ])->columnSpanFull();
    }

    /** Rich text: sanitized server-side on save (App\Services\Html). No script/iframe/style. */
    public static function rich(string $name, string $label, bool $requiredArabic = false): Tabs
    {
        $toolbar = [['bold', 'italic', 'underline', 'strike', 'link'], ['h2', 'h3'], ['blockquote', 'bulletList', 'orderedList'], ['undo', 'redo']];

        return Tabs::make($label)->tabs([
            Tab::make(__('admin.lang.ar'))->schema([
                RichEditor::make("$name.ar")->label($label)->required($requiredArabic)->toolbarButtons($toolbar)->extraInputAttributes(['dir' => 'rtl']),
            ]),
            Tab::make(__('admin.lang.en'))->schema([
                RichEditor::make("$name.en")->label($label)->toolbarButtons($toolbar)->extraInputAttributes(['dir' => 'ltr']),
            ]),
        ])->columnSpanFull();
    }
}
