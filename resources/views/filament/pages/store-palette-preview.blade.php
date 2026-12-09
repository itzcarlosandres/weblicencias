        <section x-data="{
            contrast(a, b) {
                if (!/^#[0-9a-f]{6}$/i.test(a || '') || !/^#[0-9a-f]{6}$/i.test(b || '')) return 21;
                const luminance = c => { const v = [1,3,5].map(i => parseInt(c.slice(i, i + 2), 16) / 255).map(x => x <= .04045 ? x / 12.92 : ((x + .055) / 1.055) ** 2.4); return .2126 * v[0] + .7152 * v[1] + .0722 * v[2]; };
                const x = luminance(a), y = luminance(b); return (Math.max(x,y) + .05) / (Math.min(x,y) + .05);
            }
        }" class="palette-preview" aria-label="Vista previa de colores">
            <div class="palette-preview__heading"><h2>Vista previa de la paleta</h2>
            <p>Los cambios se publican al guardar. Los colores de cada sección pueden heredarse o personalizarse.</p></div>
            <div class="palette-preview__canvas" :style="'background:' + ($wire.data.store_palette_global_background || '#F5F5F5') + ';color:' + ($wire.data.store_palette_global_text || '#12141A')">
                <div class="palette-preview__sample" :style="'background:' + ($wire.data.store_palette_global_surface || '#FFFFFF')">
                    <strong>Vista previa de tu tienda</strong>
                    <p>Así se combinan el texto, las superficies y el acento.</p>
                    <span class="palette-preview__accent" :style="'background:' + ($wire.data.store_palette_global_accent || '#E8552E') + ';color:#ffffff'">Botón de ejemplo</span>
                </div>
                <div class="palette-preview__dark" :style="'background:' + ($wire.data.store_palette_global_dark || '#12141A') + ';color:#ffffff'">Sección oscura</div>
            </div>
            <div class="palette-preview__grid">
                @foreach(\App\Support\StorePalette::SECTIONS as $key => $label)
                    <div class="palette-preview__card" x-data="{ section: '{{ $key }}', value(role) { const prefix = $wire.data['store_palette_' + this.section + '_enabled'] ? this.section : 'global'; return $wire.data['store_palette_' + prefix + '_' + role] || ({accent:'#E8552E',background:'#F5F5F5',surface:'#FFFFFF',text:'#12141A',dark:'#12141A'})[role]; } }" :style="'background:' + value('background') + ';color:' + value('text')">
                        <div class="palette-preview__sample palette-preview__sample--small" :style="'background:' + value('surface')">
                            <strong>{{ $label }}</strong>
                            <div class="palette-preview__dark" :style="'background:' + value('dark') + ';color:#fff'">Sección oscura</div>
                            <span class="palette-preview__accent" :style="'background:' + value('accent') + ';color:#fff'">Acento</span>
                        </div>
                        <p x-cloak x-show="contrast(value('text'), value('surface')) < 4.5 || contrast('#FFFFFF', value('dark')) < 4.5 || contrast('#FFFFFF', value('accent')) < 4.5" role="status" class="palette-preview__warning">Contraste bajo: comprueba la legibilidad.</p>
                    </div>
                @endforeach
            </div>
            <p x-cloak x-show="contrast($wire.data.store_palette_global_text || '#12141A', $wire.data.store_palette_global_surface || '#FFFFFF') < 4.5 || contrast('#FFFFFF', $wire.data.store_palette_global_accent || '#E8552E') < 4.5 || contrast('#FFFFFF', $wire.data.store_palette_global_dark || '#12141A') < 4.5" role="status" class="palette-preview__warning palette-preview__warning--global">Algunos colores tienen poco contraste y podrían dificultar la lectura. Puedes guardarlos igualmente.</p>
            <div class="palette-preview__actions">
                <x-filament::button type="button" color="gray" wire:click="resetPalette('all')">Restaurar toda la paleta</x-filament::button>
                @foreach(\App\Support\StorePalette::SECTIONS as $key => $label)
                    <x-filament::button type="button" color="gray" wire:click="resetPalette('{{ $key }}')">Restaurar {{ mb_strtolower($label) }}</x-filament::button>
                @endforeach
            </div>
        </section>
