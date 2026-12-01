<?php
namespace App\Filament\Pages;

use App\Http\Controllers\Admin\SettingsController;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Http\Request;
use UnitEnum;

class StoreSettings extends Page
{
    protected static ?string $title = 'Configuración';
    protected static ?string $navigationLabel = 'Configuración';
    protected static string|UnitEnum|null $navigationGroup = 'Sistema';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected string $view = 'filament.pages.store-settings';
    public ?array $data = [];
    public array $initialData = [];

    private const SECRETS = ['paypal_client_secret', 'mercadopago_access_token', 'wompi_private_key', 'wompi_events_secret', 'gemini_api_key', 'mail_password'];
    private const GROUPS = [
        'Tienda' => ['general', 'site_name' => 'Nombre de la tienda', 'site_tagline' => 'Lema', 'site_description' => 'Descripción', 'contact_email' => 'Correo de contacto', 'contact_phone' => 'Teléfono', 'contact_whatsapp' => 'WhatsApp', 'currency' => 'Moneda', 'currency_symbol' => 'Símbolo de moneda', 'exchange_rate_cop' => 'Tasa COP', 'footer_text' => 'Texto del pie'],
        'Portada' => ['appearance', 'hero_badge' => 'Etiqueta principal', 'hero_title' => 'Título principal', 'hero_subtitle' => 'Subtítulo', 'hero_description' => 'Descripción principal', 'hero_feature_1' => 'Ventaja 1', 'hero_feature_2' => 'Ventaja 2', 'hero_feature_3' => 'Ventaja 3'],
        'Diseño' => ['appearance', 'primary_color' => 'Color principal', 'home_grid_columns' => 'Columnas de portada', 'home_featured_count' => 'Productos destacados', 'home_brands_count' => 'Marcas en portada', 'catalog_grid_columns' => 'Columnas del catálogo', 'catalog_layout' => 'Diseño del catálogo', 'product_page_max_width' => 'Ancho de producto', 'product_description_collapse_height' => 'Altura de descripción'],
        'SEO' => ['seo', 'meta_title' => 'Título SEO', 'meta_description' => 'Descripción SEO', 'meta_keywords' => 'Palabras clave', 'header_code' => 'Código de cabecera'],
        'Correo' => ['emails', 'mail_host' => 'Servidor SMTP', 'mail_port' => 'Puerto', 'mail_username' => 'Usuario SMTP', 'mail_password' => 'Contraseña SMTP', 'mail_encryption' => 'Cifrado', 'mail_from_address' => 'Correo remitente'],
        'Pagos' => ['payment', 'payment_paypal_enabled' => 'PayPal activo', 'paypal_mode' => 'Modo PayPal', 'paypal_client_id' => 'PayPal client ID', 'paypal_client_secret' => 'PayPal client secret', 'payment_mercadopago_enabled' => 'Mercado Pago activo', 'mercadopago_public_key' => 'Mercado Pago clave pública', 'mercadopago_access_token' => 'Mercado Pago token', 'payment_wompi_enabled' => 'Wompi activo', 'wompi_sandbox_mode' => 'Wompi modo de pruebas', 'wompi_public_key' => 'Wompi clave pública', 'wompi_private_key' => 'Wompi clave privada', 'wompi_events_secret' => 'Wompi secreto de eventos'],
        'Integraciones' => ['ai', 'gemini_api_key' => 'Clave de Gemini'],
        'Anuncios' => ['appearance', 'announcement_enabled' => 'Anuncio activo', 'announcement_mode' => 'Modo del anuncio', 'announcement_text' => 'Texto', 'announcement_link' => 'Enlace', 'announcement_color' => 'Color'],
        'Ventana emergente' => ['appearance', 'exit_intent_enabled' => 'Ventana activa', 'exit_intent_title' => 'Título', 'exit_intent_text' => 'Texto', 'exit_intent_coupon' => 'Cupón', 'exit_intent_timer' => 'Temporizador'],
        'Puntos y referidos' => ['points', 'points_enabled' => 'Puntos activos', 'points_per_dollar' => 'Puntos por dólar', 'points_redemption_rate' => 'Tasa de canje', 'points_discount_per_redemption' => 'Descuento por canje', 'points_min_redeem' => 'Mínimo de puntos', 'points_expiry_days' => 'Caducidad en días', 'cashback_percentage' => 'Porcentaje de devolución', 'referral_welcome_points' => 'Puntos de bienvenida', 'referral_reward_points' => 'Puntos por referido'],
        'Ayuda' => ['general', 'faq_content' => 'Preguntas frecuentes (JSON)', 'help_center_content' => 'Centro de ayuda (JSON)'],
    ];

    public function mount(): void
    {
        $data = Setting::query()->whereNotIn('key', self::SECRETS)->pluck('value', 'key')->all();
        foreach (['faq_content', 'help_center_content'] as $key) {
            if (isset($data[$key])) {
                $decoded = json_decode($data[$key], true);
                if (! is_array($decoded) || ! array_is_list($decoded)) {
                    throw new \RuntimeException('El contenido de ayuda guardado no tiene un formato compatible. No se ha modificado.');
                }
                $data[$key] = $decoded;
            }
        }
        foreach (['logo', 'favicon'] as $file) if (! empty($data[$file])) $data[$file] = 'settings/'.$data[$file];
        $this->form->fill($data);
        $this->initialData = $this->form->getState();
    }

    public function form(Schema $schema): Schema
    {
        $tabs = [];
        foreach (self::GROUPS as $title => $fields) {
            $components = [];
            foreach ($fields as $key => $label) {
                if (is_int($key)) continue;
                if (in_array($key, ['faq_content', 'help_center_content'], true)) {
                    $entryFields = [];
                    if ($key === 'help_center_content') $entryFields[] = Select::make('category')->label('Categoría')->options(['activation' => 'Activación', 'delivery' => 'Entregas', 'payments' => 'Pagos', 'refunds' => 'Reembolsos'])->required();
                    $entryFields[] = TextInput::make('question')->label('Pregunta o título')->required();
                    $entryFields[] = Textarea::make('answer')->label('Respuesta')->required()->rows(4)->columnSpanFull();
                    $component = Repeater::make($key)->label($key === 'faq_content' ? 'Preguntas frecuentes' : 'Artículos del centro de ayuda')->schema($entryFields)->columns(2)->defaultItems(0)->addActionLabel('Agregar')->columnSpanFull();
                } elseif (in_array($key, self::SECRETS, true)) {
                    $component = TextInput::make($key)->label($label)->password()->revealable()->helperText('Deja este campo vacío para conservar la credencial actual.');
                } elseif (in_array($key, ['currency', 'paypal_mode', 'mail_encryption', 'catalog_layout', 'announcement_mode'], true)) {
                    $options = match ($key) {
                        'currency' => ['USD' => 'USD', 'EUR' => 'EUR', 'MXN' => 'MXN', 'COP' => 'COP', 'ARS' => 'ARS'],
                        'paypal_mode' => ['sandbox' => 'Pruebas', 'live' => 'Producción'],
                        'mail_encryption' => ['tls' => 'TLS', 'ssl' => 'SSL'],
                        'catalog_layout' => ['grid' => 'Cuadrícula', 'list' => 'Lista'],
                        'announcement_mode' => ['top_bar' => 'Barra superior', 'floating' => 'Flotante'],
                    };
                    $component = Select::make($key)->label($label)->options($options);
                } elseif (str_ends_with($key, '_enabled') || $key === 'wompi_sandbox_mode') {
                    $component = Toggle::make($key)->label($label);
                } elseif (in_array($key, ['site_description', 'hero_description', 'meta_description', 'header_code', 'footer_text'], true)) {
                    $component = Textarea::make($key)->label($label)->rows(4)->columnSpanFull();
                } else {
                    $component = TextInput::make($key)->label($label)->maxLength(65535);
                }
                $components[] = $component;
            }
            if ($title === 'Diseño') {
                $components[] = FileUpload::make('logo')->label('Logo')->disk('public')->directory('settings')->image()->maxSize(2048);
                $components[] = FileUpload::make('favicon')->label('Favicon')->disk('public')->directory('settings')->image()->maxSize(2048);
            }
            $tabs[] = Tab::make($title)->schema($components)->columns(2);
        }
        return $schema->components([Tabs::make('Configuración')->tabs($tabs)->columnSpanFull()])->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        foreach (self::GROUPS as $fields) {
            $group = $fields[0];
            foreach ($fields as $key => $label) {
                if (is_int($key) || ! array_key_exists($key, $data)) continue;
                if (in_array($key, self::SECRETS, true) && blank($data[$key])) continue;
                if (! in_array($key, self::SECRETS, true) && ($data[$key] ?? null) === ($this->initialData[$key] ?? null)) continue;
                if ($data[$key] === null && ! Setting::where('key', $key)->exists()) continue;
                if (in_array($key, ['home_grid_columns', 'home_featured_count', 'home_brands_count', 'catalog_grid_columns', 'catalog_layout', 'product_page_max_width', 'product_description_collapse_height'], true)) $group = 'general';
                $value = $data[$key];
                if (in_array($key, ['faq_content', 'help_center_content'], true)) $value = json_encode(array_values($value ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                Setting::set($key, is_bool($value) ? (string) (int) $value : $value, $group);
            }
        }
        foreach (['logo', 'favicon'] as $file) {
            if (! empty($data[$file]) && $data[$file] !== ($this->initialData[$file] ?? null)) Setting::set($file, basename($data[$file]), 'appearance');
        }
        foreach (self::SECRETS as $secret) $this->data[$secret] = null;
        $this->initialData = $this->form->getState();
        Notification::make()->title('Configuración guardada')->success()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previewWelcome')->label('Vista previa: bienvenida')->color('gray')->url(route('admin.email-preview', 'welcome'))->openUrlInNewTab(),
            Action::make('previewLicense')->label('Vista previa: licencia')->color('gray')->url(route('admin.email-preview', 'license'))->openUrlInNewTab(),
            Action::make('previewReset')->label('Vista previa: contraseña')->color('gray')->url(route('admin.email-preview', 'reset'))->openUrlInNewTab(),
            Action::make('refreshRate')->label('Actualizar tasa COP')->color('gray')->requiresConfirmation()->modalDescription('Se consultará el servicio de tasas de cambio configurado.')->action(function (): void {
                $rate = \App\Services\CurrencyService::refreshRate();
                Notification::make()->title('Tasa consultada: '.$rate)->success()->send();
            }),
            Action::make('testMail')->label('Enviar correo de prueba')->icon('heroicon-o-envelope')->modalDescription('Esta acción enviará un correo real a la dirección indicada.')->modalSubmitActionLabel('Enviar prueba')->schema([
            TextInput::make('email')->label('Destinatario')->email()->required(),
            Select::make('type')->label('Plantilla')->options(['welcome' => 'Bienvenida', 'order' => 'Entrega de pedido', 'license' => 'Licencia asignada', 'marketing' => 'Marketing', 'abandoned_cart' => 'Carrito abandonado', 'stock' => 'Stock', 'referral' => 'Referido', 'price_drop' => 'Bajada de precio'])->required(),
        ])->action(function (array $data): void {
            $result = app(SettingsController::class)->testSendMail(Request::create('/', 'POST', $data))->getData(true);
            $notification = Notification::make()->title($result['message']);
            (($result['success'] ?? false) ? $notification->success() : $notification->danger())->send();
        })];
    }
}
