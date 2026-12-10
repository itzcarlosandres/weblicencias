<?php
namespace App\Filament\Pages;

use App\Http\Controllers\Admin\SettingsController;
use App\Models\Setting;
use App\Support\BrandIconCatalog;
use App\Support\StorePalette;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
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
    public bool $resetPaletteRequested = false;

    private const SECRETS = ['paypal_client_secret', 'mercadopago_access_token', 'mercadopago_webhook_secret', 'wompi_private_key', 'wompi_events_secret', 'wompi_integrity_secret', 'gemini_api_key', 'deepseek_api_key', 'mail_password'];
    private const GROUPS = [
        'Tienda' => ['general', 'site_name' => 'Nombre de la tienda', 'site_tagline' => 'Lema', 'site_description' => 'Descripción', 'contact_email' => 'Correo de contacto', 'contact_phone' => 'Teléfono', 'contact_whatsapp' => 'WhatsApp', 'currency' => 'Moneda', 'currency_symbol' => 'Símbolo de moneda', 'exchange_rate_cop' => 'Tasa COP', 'footer_text' => 'Texto del pie'],
        'Portada' => ['appearance', 'hero_badge' => 'Etiqueta principal', 'hero_title' => 'Título principal', 'hero_subtitle' => 'Subtítulo', 'hero_description' => 'Descripción principal', 'hero_feature_1' => 'Ventaja 1', 'hero_feature_2' => 'Ventaja 2', 'hero_feature_3' => 'Ventaja 3'],
        'Diseño' => ['appearance', 'primary_color' => 'Color principal', 'logo_mode' => 'Estilo del logo', 'logo_icon' => 'Ícono del logo', 'logo_text' => 'Texto del logo', 'home_grid_columns' => 'Columnas de portada', 'home_featured_count' => 'Productos destacados', 'home_brands_count' => 'Marcas en portada', 'catalog_grid_columns' => 'Columnas del catálogo', 'catalog_layout' => 'Diseño del catálogo', 'product_page_max_width' => 'Ancho de producto', 'product_description_collapse_height' => 'Altura de descripción'],
        'SEO' => ['seo', 'meta_title' => 'Título SEO', 'meta_description' => 'Descripción SEO', 'meta_keywords' => 'Palabras clave', 'header_code' => 'Código de cabecera'],
        'Correo' => ['emails', 'mail_host' => 'Servidor SMTP', 'mail_port' => 'Puerto', 'mail_username' => 'Usuario SMTP', 'mail_password' => 'Contraseña SMTP', 'mail_encryption' => 'Cifrado', 'mail_from_address' => 'Correo remitente'],
        'Pagos' => ['payment', 'payment_paypal_enabled' => 'PayPal activo', 'paypal_mode' => 'Modo PayPal', 'paypal_client_id' => 'PayPal client ID', 'paypal_client_secret' => 'PayPal client secret', 'payment_mercadopago_enabled' => 'Mercado Pago activo', 'mercadopago_public_key' => 'Mercado Pago clave pública', 'mercadopago_access_token' => 'Mercado Pago token', 'mercadopago_webhook_secret' => 'Mercado Pago firma secreta del webhook', 'payment_wompi_enabled' => 'Wompi activo', 'wompi_sandbox_mode' => 'Wompi modo de pruebas', 'wompi_public_key' => 'Wompi clave pública', 'wompi_private_key' => 'Wompi clave privada', 'wompi_events_secret' => 'Wompi secreto de eventos', 'wompi_integrity_secret' => 'Wompi secreto de integridad'],
        'Integraciones' => ['ai', 'ai_provider' => 'Proveedor de IA activo', 'gemini_api_key' => 'Clave de Gemini', 'deepseek_api_key' => 'Clave de DeepSeek'],
        'Anuncios' => ['appearance', 'announcement_enabled' => 'Anuncio activo', 'announcement_mode' => 'Modo del anuncio', 'announcement_text' => 'Texto', 'announcement_link' => 'Enlace', 'announcement_color' => 'Color'],
        'Ventana emergente' => ['appearance', 'exit_intent_enabled' => 'Ventana activa', 'exit_intent_title' => 'Título', 'exit_intent_text' => 'Texto', 'exit_intent_coupon' => 'Cupón', 'exit_intent_timer' => 'Temporizador'],
        'Puntos y Cashback' => ['points', 'points_enabled' => 'Programa de puntos activo', 'points_per_dollar' => 'Puntos por cada $1 USD', 'points_redemption_rate' => 'Puntos por canje', 'points_discount_per_redemption' => 'Descuento por canje (USD)', 'points_min_redeem' => 'Mínimo para canjear', 'points_expiry_days' => 'Caducidad (días)', 'cashback_percentage' => 'Porcentaje de cashback (%)'],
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
        foreach (['global', ...array_keys(StorePalette::SECTIONS)] as $section) {
            foreach (StorePalette::DEFAULTS as $role => $default) {
                $key = StorePalette::key($section, $role);
                $data[$key] = StorePalette::valid($data[$key] ?? null) ? strtoupper($data[$key]) : $default;
            }
        }
        $data['ai_provider'] ??= 'gemini';
        $data['logo_mode'] ??= ! empty($data['logo']) ? 'image' : 'icon_text';
        $data['logo_icon'] ??= BrandIconCatalog::DEFAULT_ICON;
        $this->form->fill($data);
        $this->initialData = $this->form->getState();
    }

    public function form(Schema $schema): Schema
    {
        $tabs = [];
        foreach (self::GROUPS as $title => $fields) {
            if ($title === 'Diseño') {
                $tabs[] = Tab::make($title)->icon('heroicon-o-swatch')->schema($this->designFields())->columnSpanFull();
                continue;
            }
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
                    $hasSecret = fn () => filled(Setting::get($key));
                    $component = TextInput::make($key)
                        ->label($label)
                        ->password()
                        ->revealable()
                        ->placeholder(fn () => $hasSecret() ? '•••••••• (guardada)' : 'Sin configurar')
                        ->helperText(fn () => $hasSecret()
                            ? 'Credencial guardada. Deja este campo vacío para conservar la actual.'
                            : 'Ingresa la credencial. Una vez guardada no se volverá a mostrar por seguridad.');
                } elseif (in_array($key, ['currency', 'paypal_mode', 'mail_encryption', 'catalog_layout', 'announcement_mode', 'ai_provider'], true)) {
                    $options = match ($key) {
                        'currency' => ['USD' => 'USD', 'EUR' => 'EUR', 'MXN' => 'MXN', 'COP' => 'COP', 'ARS' => 'ARS'],
                        'paypal_mode' => ['sandbox' => 'Pruebas', 'live' => 'Producción'],
                        'mail_encryption' => ['tls' => 'TLS', 'ssl' => 'SSL'],
                        'catalog_layout' => ['grid' => 'Cuadrícula', 'list' => 'Lista'],
                        'announcement_mode' => ['top_bar' => 'Barra superior', 'floating' => 'Flotante'],
                        'ai_provider' => ['gemini' => 'Google Gemini', 'deepseek' => 'DeepSeek'],
                    };
                    $component = Select::make($key)->label($label)->options($options);
                    if ($key === 'ai_provider') {
                        $component = $component->default('gemini')->helperText('Proveedor usado al generar contenido con IA en productos y blog.');
                    }
                } elseif (str_ends_with($key, '_enabled') || $key === 'wompi_sandbox_mode') {
                    $component = Toggle::make($key)->label($label);
                } elseif (in_array($key, ['points_per_dollar', 'points_redemption_rate', 'points_discount_per_redemption', 'points_min_redeem', 'points_expiry_days', 'cashback_percentage'], true)) {
                    $helper = match ($key) {
                        'points_per_dollar' => 'Cantidad de puntos que recibe el cliente por cada dólar pagado.',
                        'points_redemption_rate' => 'Cuántos puntos equivalen a un bloque de descuento.',
                        'points_discount_per_redemption' => 'Descuento en USD aplicado al canjear un bloque de puntos.',
                        'points_min_redeem' => 'Saldo mínimo requerido para usar puntos en el checkout.',
                        'points_expiry_days' => 'Días de vigencia antes de que los puntos expiren (0 = sin caducidad).',
                        'cashback_percentage' => 'Porcentaje acreditado automáticamente al monedero tras la entrega.',
                    };
                    $component = TextInput::make($key)->label($label)->numeric()->minValue(0)->helperText($helper);
                } elseif (in_array($key, ['site_description', 'hero_description', 'meta_description', 'header_code', 'footer_text'], true)) {
                    $component = Textarea::make($key)->label($label)->rows(4)->columnSpanFull();
                } else {
                    $component = TextInput::make($key)->label($label)->maxLength(65535);
                }
                $components[$key] = $component;
            }
            $tabs[] = Tab::make($title)->icon($this->settingsTabIcon($title))->schema($this->groupSettingsFields($title, $components))->columnSpanFull();
        }
        $roles = ['accent' => 'Acento', 'background' => 'Fondo', 'surface' => 'Superficie', 'text' => 'Texto', 'dark' => 'Secciones oscuras'];
        $palette = [];
        foreach (['global' => 'Paleta general', ...StorePalette::SECTIONS] as $section => $title) {
            $fields = [];
            if ($section !== 'global') {
                $fields[] = Toggle::make(StorePalette::key($section, 'enabled'))->label('Personalizar esta sección')->live()->columnSpanFull();
            }
            foreach ($roles as $role => $label) {
                $field = ColorPicker::make(StorePalette::key($section, $role))->label($label)->hex()->required()->regex('/^#[0-9a-fA-F]{6}$/')->live(debounce: 300);
                if ($section !== 'global') $field->disabled(fn ($get) => ! $get(StorePalette::key($section, 'enabled')))->dehydrated();
                $fields[] = $field;
            }
            $palette[] = Section::make($title)->icon(match ($section) {
                'global' => 'heroicon-o-swatch', 'header' => 'heroicon-o-bars-3', 'hero' => 'heroicon-o-home',
                'cards' => 'heroicon-o-squares-2x2', 'buttons' => 'heroicon-o-cursor-arrow-rays',
                'cart' => 'heroicon-o-shopping-cart', default => 'heroicon-o-user-circle',
            })->description($section === 'global' ? 'Se aplica a la tienda y al área del cliente.' : 'Desactivada: hereda la paleta general.')->schema($fields)->columns(3)->collapsible();
        }
        $palette[] = View::make('filament.pages.store-palette-preview')->columnSpanFull();
        $tabs[] = Tab::make('Colores de la tienda')->icon('heroicon-o-paint-brush')->schema($palette)->columnSpanFull();
        return $schema->components([Tabs::make('Configuración')->tabs($tabs)->columnSpanFull()])->statePath('data');
    }

    private function settingsTabIcon(string $title): string
    {
        return match ($title) {
            'Tienda' => 'heroicon-o-building-storefront', 'Portada' => 'heroicon-o-home',
            'SEO' => 'heroicon-o-magnifying-glass', 'Correo' => 'heroicon-o-envelope',
            'Pagos' => 'heroicon-o-credit-card', 'Integraciones' => 'heroicon-o-puzzle-piece',
            'Anuncios' => 'heroicon-o-megaphone', 'Ventana emergente' => 'heroicon-o-window',
            'Puntos y Cashback' => 'heroicon-o-sparkles', default => 'heroicon-o-question-mark-circle',
        };
    }

    private function groupSettingsFields(string $title, array $fields): array
    {
        $groups = match ($title) {
            'Tienda' => [
                ['Identidad', 'Datos principales que describen tu tienda.', 'heroicon-o-building-storefront', ['site_name', 'site_tagline', 'site_description']],
                ['Contacto', 'Canales que los clientes pueden utilizar para comunicarse.', 'heroicon-o-chat-bubble-left-right', ['contact_email', 'contact_phone', 'contact_whatsapp']],
                ['Moneda', 'Preferencias de moneda y tasa de conversión.', 'heroicon-o-currency-dollar', ['currency', 'currency_symbol', 'exchange_rate_cop']],
                ['Pie de página', 'Información mostrada al final de la tienda.', 'heroicon-o-document-text', ['footer_text']],
            ],
            'Portada' => [
                ['Mensaje principal', 'Presenta tu tienda en la sección principal de inicio.', 'heroicon-o-home', ['hero_badge', 'hero_title', 'hero_subtitle', 'hero_description']],
                ['Ventajas destacadas', 'Textos breves que acompañan la presentación.', 'heroicon-o-check-badge', ['hero_feature_1', 'hero_feature_2', 'hero_feature_3']],
            ],
            'SEO' => [
                ['Resultados de búsqueda', 'Información para identificar la tienda en buscadores.', 'heroicon-o-magnifying-glass', ['meta_title', 'meta_description', 'meta_keywords']],
                ['Código de cabecera', 'Contenido adicional incluido en la cabecera de la tienda.', 'heroicon-o-code-bracket', ['header_code']],
            ],
            'Correo' => [
                ['Servidor de correo', 'Configuración de conexión y autenticación SMTP.', 'heroicon-o-server-stack', ['mail_host', 'mail_port', 'mail_username', 'mail_password', 'mail_encryption']],
                ['Remitente', 'Dirección desde la que se envían los mensajes.', 'heroicon-o-envelope', ['mail_from_address']],
            ],
            'Pagos' => [
                ['PayPal', 'Estado, entorno y credenciales de PayPal.', 'heroicon-o-credit-card', ['payment_paypal_enabled', 'paypal_mode', 'paypal_client_id', 'paypal_client_secret']],
                ['Mercado Pago', 'Cuenta de Colombia en COP. Configura el webhook de pagos con la URL pública /webhook/mercadopago.', 'heroicon-o-credit-card', ['payment_mercadopago_enabled', 'mercadopago_public_key', 'mercadopago_access_token', 'mercadopago_webhook_secret']],
                ['Wompi', 'URL de Eventos (Webhook): ' . url('/webhook/wompi') . ' · URL de redirección: ' . url('/wompi/callback'), 'heroicon-o-credit-card', ['payment_wompi_enabled', 'wompi_sandbox_mode', 'wompi_public_key', 'wompi_private_key', 'wompi_events_secret', 'wompi_integrity_secret']],
            ],
            'Integraciones' => [['Inteligencia artificial', 'Selecciona el proveedor activo y configura las credenciales de Gemini o DeepSeek.', 'heroicon-o-puzzle-piece', ['ai_provider', 'gemini_api_key', 'deepseek_api_key']]],
            'Anuncios' => [['Anuncio de tienda', 'Controla el mensaje y su presentación.', 'heroicon-o-megaphone', ['announcement_enabled', 'announcement_mode', 'announcement_text', 'announcement_link', 'announcement_color']]],
            'Ventana emergente' => [['Ventana emergente', 'Configura el contenido y el temporizador de la ventana.', 'heroicon-o-window', ['exit_intent_enabled', 'exit_intent_title', 'exit_intent_text', 'exit_intent_coupon', 'exit_intent_timer']]],
            'Puntos y Cashback' => [
                ['Acumulación de puntos', 'Activa el programa y define cuántos puntos gana el cliente por compra.', 'heroicon-o-star', ['points_enabled', 'points_per_dollar']],
                ['Canje y vigencia', 'Configura el valor de cada canje, el mínimo requerido y la caducidad.', 'heroicon-o-ticket', ['points_redemption_rate', 'points_discount_per_redemption', 'points_min_redeem', 'points_expiry_days']],
                ['Cashback al monedero', 'Define el porcentaje devuelto automáticamente al monedero del cliente.', 'heroicon-o-wallet', ['cashback_percentage']],
            ],
            'Ayuda' => [
                ['Preguntas frecuentes', 'Administra las respuestas frecuentes de la tienda.', 'heroicon-o-question-mark-circle', ['faq_content']],
                ['Centro de ayuda', 'Organiza los artículos disponibles para tus clientes.', 'heroicon-o-book-open', ['help_center_content']],
            ],
            default => [],
        };

        $sections = [];
        foreach ($groups as [$heading, $description, $icon, $keys]) {
            $sectionFields = [];
            foreach ($keys as $key) {
                if (isset($fields[$key])) {
                    $sectionFields[] = $fields[$key];
                    unset($fields[$key]);
                }
            }
            if ($title === 'Tienda' && $heading === 'Moneda') $sectionFields[] = View::make('filament.pages.trm-status')->columnSpanFull();
            $sections[] = Section::make($heading)->description($description)->icon($icon)->schema($sectionFields)->columns(2);
        }
        if ($fields !== []) $sections[] = Section::make('Otros ajustes')->schema(array_values($fields))->columns(2);
        return $sections;
    }

    private function designFields(): array
    {
        return [
            Section::make('Identidad de la tienda')
                ->description('Configura el logo en imagen, un ícono Lucide con texto o ambos combinados.')
                ->icon('heroicon-o-photo')
                ->schema([
                    Select::make('logo_mode')
                        ->label('Estilo del logo')
                        ->options([
                            'icon_text' => 'Ícono Lucide + texto',
                            'image' => 'Solo imagen',
                            'image_text' => 'Imagen + texto',
                        ])
                        ->default('icon_text')
                        ->helperText('Elige cómo se muestra tu marca en la tienda.'),
                    Select::make('logo_icon')
                        ->label('Ícono del logo (Lucide)')
                        ->options(BrandIconCatalog::htmlOptions())
                        ->allowHtml()
                        ->live()
                        ->default(BrandIconCatalog::DEFAULT_ICON)
                        ->searchable()
                        ->helperText('Se usa en el estilo "Ícono Lucide + texto" o si no hay imagen.'),
                    TextInput::make('logo_text')
                        ->label('Texto del logo')
                        ->live(onBlur: true)
                        ->placeholder('TodoKeys')
                        ->maxLength(80)
                        ->helperText('Déjalo vacío para usar el nombre de la tienda.'),
                    View::make('filament.pages.logo-icon-preview')->columnSpanFull(),
                    FileUpload::make('logo')->label('Logo en imagen')->helperText('Se muestra en la cabecera cuando usas imagen.')->disk('public')->directory('settings')->image()->maxSize(2048),
                    FileUpload::make('favicon')->label('Icono del navegador')->helperText('Se muestra en la pestaña del navegador.')->disk('public')->directory('settings')->image()->maxSize(2048),
                ])->columns(2),
            Section::make('Portada')
                ->description('Define la distribución y la cantidad de contenido visible en el inicio.')
                ->icon('heroicon-o-home')
                ->schema([
                    TextInput::make('home_grid_columns')->label('Columnas de productos')->prefixIcon('heroicon-o-squares-2x2')->helperText('Número de columnas para la cuadrícula de portada.'),
                    TextInput::make('home_featured_count')->label('Productos destacados')->prefixIcon('heroicon-o-star')->helperText('Cantidad de productos destacados que se consultan.'),
                    TextInput::make('home_brands_count')->label('Marcas en portada')->prefixIcon('heroicon-o-tag')->helperText('Cantidad máxima de marcas mostradas en inicio.'),
                ])->columns(3),
            Section::make('Catálogo')
                ->description('Configura la presentación inicial de la página de productos.')
                ->icon('heroicon-o-squares-2x2')
                ->schema([
                    TextInput::make('catalog_grid_columns')->label('Columnas del catálogo')->prefixIcon('heroicon-o-squares-2x2')->helperText('Número de columnas en la vista de cuadrícula.'),
                    Select::make('catalog_layout')->label('Vista predeterminada')->options(['grid' => 'Cuadrícula', 'list' => 'Lista'])->prefixIcon('heroicon-o-view-columns')->helperText('El cliente puede cambiar esta vista durante su visita.'),
                ])->columns(2),
            Section::make('Ficha de producto')
                ->description('Ajusta el espacio disponible para la información del producto.')
                ->icon('heroicon-o-cube')
                ->schema([
                    TextInput::make('product_page_max_width')->label('Ancho de la página')->prefixIcon('heroicon-o-arrows-pointing-out')->helperText('Clase de ancho existente; por ejemplo, max-w-7xl.'),
                    TextInput::make('product_description_collapse_height')->label('Altura de descripción')->prefixIcon('heroicon-o-document-text')->suffix('px')->helperText('Usa 0 para mostrar la descripción sin colapsar.'),
                ])->columns(2),
            Section::make('Color de correos')
                ->description('Este ajuste es independiente de la paleta visual de la tienda.')
                ->icon('heroicon-o-envelope')
                ->schema([
                    TextInput::make('primary_color')->label('Color principal de correos')->prefixIcon('heroicon-o-paint-brush')->helperText('Para personalizar los colores de la tienda, abre la pestaña «Colores de la tienda».'),
                ])->columns(2),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $paletteChanged = false;
        foreach (['global', ...array_keys(StorePalette::SECTIONS)] as $section) {
            $roles = array_keys(StorePalette::DEFAULTS);
            if ($section !== 'global') $roles[] = 'enabled';
            foreach ($roles as $role) {
                $key = StorePalette::key($section, $role);
                $value = $role === 'enabled' ? (string) (int) ($data[$key] ?? false) : ($data[$key] ?? '');
                if ($role !== 'enabled' && ! StorePalette::valid($value)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(["data.{$key}" => 'Introduce un color hexadecimal válido, por ejemplo #E8552E.']);
                }
                if ((string) ($this->initialData[$key] ?? ($role === 'enabled' ? '0' : '')) !== $value) $paletteChanged = true;
            }
        }
        if ($paletteChanged || $this->resetPaletteRequested) {
            $restored = $this->resetPaletteRequested;
            foreach (['global', ...array_keys(StorePalette::SECTIONS)] as $section) {
                foreach (StorePalette::DEFAULTS as $role => $default) {
                    $value = strtoupper($data[StorePalette::key($section, $role)]);
                    if ($value !== $default) $restored = false;
                    Setting::set(StorePalette::key($section, $role), $value, 'appearance');
                }
                if ($section !== 'global') {
                    $enabled = (string) (int) ($data[StorePalette::key($section, 'enabled')] ?? false);
                    if ($enabled === '1') $restored = false;
                    Setting::set(StorePalette::key($section, 'enabled'), $enabled, 'appearance');
                }
            }
            Setting::set('store_palette_configured', $restored ? '0' : '1', 'appearance');
            $this->resetPaletteRequested = false;
        }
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

    public function resetPalette(string $section = 'all'): void
    {
        if ($section !== 'all' && ! array_key_exists($section, StorePalette::SECTIONS) && $section !== 'global') return;
        if ($section === 'all') $this->resetPaletteRequested = true;
        foreach ($section === 'all' ? ['global', ...array_keys(StorePalette::SECTIONS)] : [$section] as $name) {
            foreach (StorePalette::DEFAULTS as $role => $default) $this->data[StorePalette::key($name, $role)] = $default;
            if ($name !== 'global') $this->data[StorePalette::key($name, 'enabled')] = false;
        }
        Notification::make()->title('Colores restaurados en el formulario')->body('Guarda la configuración para aplicarlos.')->success()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previewWelcome')->label('Vista previa: bienvenida')->color('gray')->url(route('admin.email-preview', 'welcome'))->openUrlInNewTab(),
            Action::make('previewLicense')->label('Vista previa: licencia')->color('gray')->url(route('admin.email-preview', 'license'))->openUrlInNewTab(),
            Action::make('previewReset')->label('Vista previa: contraseña')->color('gray')->url(route('admin.email-preview', 'reset'))->openUrlInNewTab(),
            Action::make('refreshRate')->label('Actualizar tasa COP')->color('gray')->requiresConfirmation()->modalDescription('Se consultará el servicio de tasas de cambio configurado.')->action(function (): void {
                try {
                    $rate = \App\Services\CurrencyService::refreshRate();
                    Notification::make()->title('TRM actualizada: '.$rate.' COP por USD')->success()->send();
                } catch (\Throwable $e) {
                    Notification::make()->title('No se pudo actualizar la TRM')->body('Se conserva la última tasa guardada.')->danger()->send();
                }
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
