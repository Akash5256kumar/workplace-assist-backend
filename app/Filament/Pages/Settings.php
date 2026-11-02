<?php

namespace App\Filament\Pages;

use App\Models\OfficeSetting;
use App\Models\SupportedLanguage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Office settings (BRD §14) plus a read-only view of how the pilot is wired.
 *
 * @property-read Schema $form
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 9;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'office_name' => OfficeSetting::query()->where('key', 'office_name')->value('value')['value'] ?? 'SolutionBowl',
            'support_contact' => OfficeSetting::query()->where('key', 'support_contact')->value('value')['value'] ?? null,
            'languages' => SupportedLanguage::query()->orderBy('sort_order')->pluck('is_active', 'code')->all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Office')
                    ->columns(2)
                    ->schema([
                        TextInput::make('office_name')->required()->maxLength(120),
                        TextInput::make('support_contact')
                            ->label('Support contact')
                            ->helperText('Shown to staff who need help with the app.')
                            ->maxLength(120),
                    ]),
                Section::make('App languages')
                    ->description('English is always available (fallback).')
                    ->columns(3)
                    ->schema([
                        Toggle::make('languages.en')->label('English')->disabled(),
                        Toggle::make('languages.bn')->label('বাংলা (Bengali)'),
                        Toggle::make('languages.hi')->label('हिन्दी (Hindi)'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('settings-form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([Action::make('save')->label('Save settings')->submit('save')]),
                ]),
            Section::make('System (read-only)')
                ->description('Changed on the server, not here.')
                ->columns(2)
                ->schema([
                    TextEntry::make('otp')
                        ->label('Login OTP')
                        ->state(fn (): string => config('workplace.otp.fixed_code_in_production')
                            ? 'Pilot mode: fixed code accepted — turn off before real users'
                            : 'Sent via '.config('workplace.otp.driver'))
                        ->color(fn (): string => config('workplace.otp.fixed_code_in_production') ? 'danger' : 'success'),
                    TextEntry::make('push')->label('Push notifications')->state(fn (): string => strtoupper((string) config('workplace.push.driver'))),
                    TextEntry::make('speech')->label('Voice (TTS / speech-to-text / translation)')->state(fn (): string => ucfirst((string) config('workplace.speech.driver'))),
                    TextEntry::make('environment')->label('Environment')->state(fn (): string => app()->environment()),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        OfficeSetting::query()->updateOrCreate(['key' => 'office_name'], ['value' => ['value' => $data['office_name']]]);
        OfficeSetting::query()->updateOrCreate(['key' => 'support_contact'], ['value' => ['value' => $data['support_contact'] ?? null]]);
        foreach (['bn', 'hi'] as $code) {
            SupportedLanguage::query()->where('code', $code)->update(['is_active' => (bool) ($data['languages'][$code] ?? true)]);
        }

        Notification::make()->title('Settings saved')->success()->send();
    }
}
