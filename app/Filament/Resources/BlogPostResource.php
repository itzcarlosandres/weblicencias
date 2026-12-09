<?php
namespace App\Filament\Resources;

use App\Filament\Resources\BlogPostResource\Pages\CreateBlogPost;
use App\Filament\Resources\BlogPostResource\Pages\EditBlogPost;
use App\Filament\Resources\BlogPostResource\Pages\ListBlogPosts;
use App\Http\Controllers\Admin\AiController;
use App\Models\BlogPost;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Http\Request;
use UnitEnum;

class BlogPostResource extends Resource
{
    protected static ?string $model = BlogPost::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected static string|UnitEnum|null $navigationGroup = 'Contenido';
    protected static ?string $modelLabel = 'artículo';
    protected static ?string $pluralModelLabel = 'artículos';
    protected static ?string $navigationLabel = 'Blog';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->schema([
                Group::make([
                    Section::make('Artículo')
                        ->description('Redacta el título, resumen y contenido completo de la guía.')
                        ->schema([
                            TextInput::make('title')
                                ->label('Título')
                                ->required()
                                ->maxLength(255)
                                ->suffixAction(
                                    Action::make('generateAi')
                                        ->label('Generar con IA')
                                        ->icon('heroicon-o-sparkles')
                                        ->requiresConfirmation()
                                        ->modalDescription('Se enviará el título al servicio de IA y se reemplazarán el contenido, resumen y SEO.')
                                        ->action(function (Get $get, Set $set): void {
                                            $title = $get('title');
                                            if (! is_string($title) || trim($title) === '') {
                                                Notification::make()->title('Escribe primero el título')->warning()->send();
                                                return;
                                            }
                                            $response = app(AiController::class)->generateBlogSeo(Request::create('/', 'POST', ['blog_title' => $title]));
                                            $result = $response->getData(true);
                                            if (! ($result['success'] ?? false)) {
                                                Notification::make()->title('No se pudo generar el artículo')->body($result['message'] ?? 'Inténtalo de nuevo.')->danger()->send();
                                                return;
                                            }
                                            foreach (['content', 'excerpt', 'meta_title', 'meta_description'] as $field) {
                                                if (isset($result['data'][$field])) {
                                                    $set($field, $result['data'][$field]);
                                                }
                                            }
                                            Notification::make()->title('Contenido generado. Revísalo antes de publicar.')->success()->send();
                                        })
                                ),
                            Textarea::make('excerpt')
                                ->label('Resumen')
                                ->maxLength(500)
                                ->rows(3)
                                ->helperText('Se muestra en el listado del blog y en la cabecera del artículo.'),
                            RichEditor::make('content')
                                ->label('Contenido')
                                ->required()
                                ->fileAttachmentsDisk('public')
                                ->fileAttachmentsDirectory('blog/attachments')
                                ->minHeight('320px')
                                ->maxHeight('540px')
                                ->columnSpanFull(),
                        ]),
                ])->columnSpan(['lg' => 2]),

                Group::make([
                    Section::make('Imagen de portada')
                        ->description('Opcional. Formato recomendado 16:9.')
                        ->schema([
                            FileUpload::make('image')
                                ->hiddenLabel()
                                ->disk('public')
                                ->directory('blog')
                                ->image()
                                ->imageEditor()
                                ->maxSize(2048),
                        ]),
                    Section::make('Publicación')
                        ->description('Visibilidad y fecha de salida.')
                        ->schema([
                            Toggle::make('is_published')->label('Publicado'),
                            DateTimePicker::make('published_at')
                                ->label('Fecha de publicación')
                                ->native(false),
                        ]),
                    Section::make('Posicionamiento SEO')
                        ->description('Personaliza cómo aparece en buscadores.')
                        ->collapsible()
                        ->schema([
                            TextInput::make('meta_title')
                                ->label('Título SEO')
                                ->maxLength(255)
                                ->helperText('Recomendado: máximo 60 caracteres.'),
                            Textarea::make('meta_description')
                                ->label('Descripción SEO')
                                ->rows(3)
                                ->maxLength(500)
                                ->helperText('Recomendado: máximo 160 caracteres.'),
                        ]),
                ])->columnSpan(['lg' => 1]),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->label('Artículo')->searchable()->sortable(),
            TextColumn::make('author.name')->label('Autor')->placeholder('—'),
            IconColumn::make('is_published')->label('Publicado')->boolean(),
            TextColumn::make('published_at')->label('Fecha')->dateTime()->placeholder('Sin publicar')->sortable(),
            TextColumn::make('views_count')->label('Visitas')->sortable(),
        ])->recordActions([EditAction::make()])->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListBlogPosts::route('/'), 'create' => CreateBlogPost::route('/create'), 'edit' => EditBlogPost::route('/{record}/edit')];
    }
}
