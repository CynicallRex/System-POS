@php
    $cabana  = $getRecord();
    $imagenes = \App\Models\CabanaImagen::where('cabana_id', $cabana->id)
                    ->orderBy('orden')
                    ->get();
@endphp

@if ($imagenes->isEmpty())
    <div class="flex flex-col items-center justify-center py-12 text-gray-400 dark:text-gray-500">
        <x-heroicon-o-photo class="w-16 h-16 mb-3 opacity-40" />
        <p class="text-sm">Esta cabaña aún no tiene fotos en la galería.</p>
        <p class="text-xs mt-1">Edita la cabaña para agregar imágenes.</p>
    </div>
@else
    {{-- ── Contador ─────────────────────────────────────────── --}}
    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
        {{ $imagenes->count() }} {{ $imagenes->count() === 1 ? 'foto' : 'fotos' }}
    </p>

    {{-- ── Grid de fotos ────────────────────────────────────── --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3"
         x-data="galeriaLightbox({{ $imagenes->toJson() }})">

        @foreach ($imagenes as $index => $imagen)
            <div class="group relative cursor-pointer overflow-hidden rounded-xl shadow-md
                        transition-all duration-300 hover:shadow-xl hover:-translate-y-1"
                 style="aspect-ratio: 4/3;"
                 @click="abrir({{ $index }})">

                {{-- Imagen --}}
                <img src="{{ $imagen->url_imagen }}"
                     alt="{{ $imagen->titulo ?? 'Foto ' . ($index + 1) }}"
                     class="w-full h-full object-cover transition-transform duration-500
                            group-hover:scale-110"
                     onerror="this.src='https://ui-avatars.com/api/?name=IMG&background=4f7942&color=fff&size=400'" />

                {{-- Overlay al hacer hover --}}
                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/30
                            transition-all duration-300 flex items-center justify-center">
                    <x-heroicon-o-magnifying-glass-plus
                        class="w-8 h-8 text-white opacity-0 group-hover:opacity-100
                               transition-all duration-300 transform scale-75
                               group-hover:scale-100 drop-shadow-lg" />
                </div>

                {{-- Badge portada --}}
                @if ($imagen->es_portada)
                    <span class="absolute top-2 left-2 bg-amber-400 text-amber-900
                                 text-xs font-bold px-2 py-0.5 rounded-full shadow">
                        ★ Portada
                    </span>
                @endif

                {{-- Título de la foto --}}
                @if ($imagen->titulo)
                    <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t
                                from-black/70 to-transparent px-3 py-2
                                translate-y-full group-hover:translate-y-0
                                transition-transform duration-300">
                        <p class="text-white text-xs font-medium truncate">
                            {{ $imagen->titulo }}
                        </p>
                    </div>
                @endif
            </div>
        @endforeach

        {{-- ── Lightbox ──────────────────────────────────────── --}}
        <div x-show="abierto"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4"
             @click.self="cerrar()"
             @keydown.escape.window="cerrar()"
             @keydown.arrow-left.window="anterior()"
             @keydown.arrow-right.window="siguiente()">

            {{-- Contenedor imagen --}}
            <div class="relative max-w-5xl w-full flex flex-col items-center"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">

                {{-- Imagen principal --}}
                <img :src="imagenes[actual]?.url_imagen"
                     :alt="imagenes[actual]?.titulo ?? 'Foto'"
                     class="max-h-[80vh] max-w-full rounded-xl shadow-2xl object-contain" />

                {{-- Título y contador --}}
                <div class="mt-3 flex items-center gap-4">
                    <span class="text-white/60 text-sm"
                          x-text="(actual + 1) + ' / ' + imagenes.length">
                    </span>
                    <span class="text-white font-medium text-sm"
                          x-text="imagenes[actual]?.titulo ?? ''">
                    </span>
                </div>

                {{-- Botón cerrar --}}
                <button @click="cerrar()"
                        class="absolute -top-4 -right-4 bg-white/10 hover:bg-white/25
                               text-white rounded-full p-2 transition-colors duration-200
                               backdrop-blur-sm">
                    <x-heroicon-o-x-mark class="w-5 h-5" />
                </button>

                {{-- Botón anterior --}}
                <button @click="anterior()"
                        x-show="imagenes.length > 1"
                        class="absolute left-0 top-1/2 -translate-y-1/2 -translate-x-14
                               bg-white/10 hover:bg-white/25 text-white rounded-full p-3
                               transition-colors duration-200 backdrop-blur-sm">
                    <x-heroicon-o-chevron-left class="w-6 h-6" />
                </button>

                {{-- Botón siguiente --}}
                <button @click="siguiente()"
                        x-show="imagenes.length > 1"
                        class="absolute right-0 top-1/2 -translate-y-1/2 translate-x-14
                               bg-white/10 hover:bg-white/25 text-white rounded-full p-3
                               transition-colors duration-200 backdrop-blur-sm">
                    <x-heroicon-o-chevron-right class="w-6 h-6" />
                </button>
            </div>

            {{-- Miniaturas en el lightbox --}}
            <div x-show="imagenes.length > 1"
                 class="absolute bottom-4 left-0 right-0 flex justify-center gap-2 px-4">
                <template x-for="(img, i) in imagenes" :key="i">
                    <button @click="abrir(i)"
                            class="w-12 h-12 rounded-lg overflow-hidden border-2 transition-all duration-200 flex-shrink-0"
                            :class="i === actual
                                ? 'border-white scale-110 shadow-lg'
                                : 'border-white/30 opacity-60 hover:opacity-100'">
                        <img :src="img.url_imagen"
                             class="w-full h-full object-cover" />
                    </button>
                </template>
            </div>
        </div>
    </div>

    {{-- ── Alpine.js: lógica del lightbox ──────────────────── --}}
    <script>
        function galeriaLightbox(imagenes) {
            return {
                imagenes: imagenes,
                abierto: false,
                actual: 0,
                abrir(index) {
                    this.actual = index;
                    this.abierto = true;
                    document.body.style.overflow = 'hidden';
                },
                cerrar() {
                    this.abierto = false;
                    document.body.style.overflow = '';
                },
                siguiente() {
                    this.actual = (this.actual + 1) % this.imagenes.length;
                },
                anterior() {
                    this.actual = (this.actual - 1 + this.imagenes.length) % this.imagenes.length;
                },
            }
        }
    </script>
@endif