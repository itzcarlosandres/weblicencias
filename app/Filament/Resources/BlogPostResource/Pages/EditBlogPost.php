<?php
namespace App\Filament\Resources\BlogPostResource\Pages;

use App\Filament\Resources\BlogPostResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EditBlogPost extends EditRecord
{
    protected static string $resource = BlogPostResource::class;

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        $oldImage = $record->image;
        $record->update($data);
        if ($oldImage && $oldImage !== $record->image) {
            Storage::disk('public')->delete($oldImage);
        }
        return $record;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['slug'] = Str::slug($data['title']);
        if (($data['is_published'] ?? false) && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewPost')
                ->label('Ver artículo')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->url(fn () => route('blog.show', $this->record->slug))
                ->openUrlInNewTab()
                ->visible(fn () => (bool) $this->record->is_published),
            DeleteAction::make()->after(function (): void {
                if ($this->record->image) {
                    Storage::disk('public')->delete($this->record->image);
                }
            }),
        ];
    }
}
