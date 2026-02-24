<?php
namespace App\Filament\Resources\SettingResource\Pages;

use App\Filament\Resources\SettingResource;
use App\Models\Setting;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;

class Settings extends Page implements HasForms
{
    use InteractsWithForms;
    protected static string $resource = SettingResource::class;

    protected static string $view = 'filament.resources.setting-resource.pages.settings';
    public function getTitle(): string
    {
        return __('filament.settings');
    }
    public ?array $data = [];
    public function mount(): void
    {
        $setting = Setting::firstOrCreate([]);

        $this->form->fill([
            'site_name_en' => $setting->getTranslation('site_name', 'en'),
            'site_name_ar' => $setting->getTranslation('site_name', 'ar'),
            'contact_email' => $setting->contact_email,
            'contact_phone' => $setting->contact_phone,
            'description_en' => $setting->getTranslation('description', 'en'),
            'description_ar' => $setting->getTranslation('description', 'ar'),
            'commission_percentage' => $setting->commission_percentage,
            'earn_commission' => $setting->earn_commission,
            'submission_task_duration' => $setting->submission_task_duration,
        ]);
    }
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('site_name_en')->label(__('filament.site_name_en'))->required(),
                TextInput::make('site_name_ar')->label(__('filament.site_name_ar'))->required(),
                TextInput::make('contact_email')->label(__('filament.email'))->email()->required(),
                TextInput::make('contact_phone')->label(__('filament.phone'))->required(),
                Textarea::make('description_en')->label(__('filament.description_en'))->required(),
                Textarea::make('description_ar')->label(__('filament.description_ar'))->required(),
                TextInput::make('commission_percentage')->label(__('filament.commission_percentage'))->numeric()->required(),
                TextInput::make('earn_commission')->label(__('filament.earn_commission'))->numeric()->required(),
                TextInput::make('submission_task_duration')->label(__('filament.submission_task_duration(sec)'))->numeric()->required(),

                SpatieMediaLibraryFileUpload::make('logo')
                    ->label(__('filament.logo'))
                    ->collection('logo')
                    ->image()
                    ->downloadable()
                    ->openable()
                    ->maxSize(2048), // 2MB
            ])
            ->statePath('data')
            ->model(Setting::firstOrCreate([]));
    }
    public function submit(): void
    {
        $data = $this->form->getState();
        $setting = Setting::firstOrCreate([]);

        // Update regular fields
        $setting->update([
            'site_name' => [
                'en' => $data['site_name_en'],
                'ar' => $data['site_name_ar'],
            ],
            'contact_email' => $data['contact_email'],
            'contact_phone' => $data['contact_phone'],
            'description' => [
                'en' => $data['description_en'],
                'ar' => $data['description_ar'],
            ],
            'commission_percentage' => $data['commission_percentage'],
            'earn_commission' => $data['earn_commission'],
            'submission_task_duration' => $data['submission_task_duration'],
        ]);

        Notification::make()
            ->title(__('filament.Settings_updated_successfully!'))
            ->success()
            ->send();
    }
}
