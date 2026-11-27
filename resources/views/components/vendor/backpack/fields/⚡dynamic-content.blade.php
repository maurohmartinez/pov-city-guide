<?php

use App\Enums\ImageAspectRatioEnum;
use App\Services\ImageProcessingService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component {

    use WithFileUploads;

    private const string IMAGES_DISK = 'articles';

    private const string TEXT = 'text';

    private const string IMAGES = 'images';

    private const string VIDEO = 'video';

    private const string MAP = 'map';

    private const string PLACES = 'places';

    private const array TYPES_MAPPED = [
        self::TEXT => 'Text',
        self::IMAGES => 'Images',
        self::VIDEO => 'Video',
        self::MAP => 'Map',
        self::PLACES => 'Places',
    ];

    private const string SIZE_4_4 = '12';

    private const string SIZE_3_4 = '9';

    private const string SIZE_2_4 = '6';

    private const string SIZE_1_4 = '3';

    private const array SIZES_MAPPED = [
        self::SIZE_4_4 => '4/4',
        self::SIZE_3_4 => '3/4',
        self::SIZE_2_4 => '2/4',
        self::SIZE_1_4 => '1/4',
    ];

    public array $content = [];

    public string $fieldName = 'content';

    // Transient upload of the image the admin just cropped. Moved to disk in addCroppedPhoto().
    public $croppedPhoto = null;

    public function mount(mixed $value = null, string $fieldName = 'content'): void
    {
        $this->fieldName = $fieldName;

        $decoded = is_array($value) ? $value : json_decode((string)$value, true);
        $this->content = is_array($decoded) ? $decoded : [];

        // Give every row a stable key so Livewire can track rows across add/remove.
        // Keys are stripped from the submitted JSON (see the hidden input), so they
        // never reach the database.
        foreach ($this->content as $i => $row) {
            if (empty($row['key'])) {
                $this->content[$i]['key'] = (string)Str::uuid();
            }
        }
    }

    public function addRow(): void
    {
        $this->content[] = [
            'key' => (string)Str::uuid(),
            'type' => 'text',
            'size' => '12',
            'value' => null,
        ];
    }

    public function removeRow(int $index): void
    {
        if (!isset($this->content[$index])) {
            return;
        }

        // Clean up any images this row uploaded so they don't linger on disk.
        $this->deleteRowImages($this->content[$index]['value'] ?? null);

        unset($this->content[$index]);
        $this->content = array_values($this->content);
    }

    // Swap a row with its neighbour. $direction is -1 (up/before) or +1 (down/after).
    public function moveRow(int $index, int $direction): void
    {
        $target = $index + $direction;

        if (!isset($this->content[$index], $this->content[$target])) {
            return;
        }

        [$this->content[$index], $this->content[$target]] = [$this->content[$target], $this->content[$index]];

        $this->content = array_values($this->content);
    }

    // Changing a row's type clears its value (the admin confirms this client-side), so the
    // new type never tries to parse data left over from the previous one.
    public function changeType(string $key, string $type): void
    {
        if (!array_key_exists($type, self::TYPES_MAPPED)) {
            return;
        }

        $index = array_search($key, array_column($this->content, 'key'), true);

        if ($index === false) {
            return;
        }

        $this->deleteRowImages($this->content[$index]['value'] ?? null);

        $this->content[$index]['type'] = $type;
        $this->content[$index]['value'] = null;

        if ($type === self::IMAGES) {
            $this->content[$index]['aspect_ratio'] = ImageAspectRatioEnum::default()->value;
        } else {
            unset($this->content[$index]['aspect_ratio']);
        }
    }

    /**
     * Set an images block's crop ratio (an ImageAspectRatioEnum value) by its stable key.
     * Every image of the block is cropped to it, so its carousel stays uniform. Locked once the block has images (they
     * were cropped to the current ratio), unless the block has none yet (blocks saved before ratios existed).
     */
    public function changeAspectRatio(string $key, string $aspectRatio): void
    {
        if (ImageAspectRatioEnum::tryFrom($aspectRatio) === null) {
            return;
        }

        $index = array_search($key, array_column($this->content, 'key'), true);

        if ($index === false || !$this->canChangeAspectRatio($this->content[$index])) {
            return;
        }

        $this->content[$index]['aspect_ratio'] = $aspectRatio;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function canChangeAspectRatio(array $row): bool
    {
        return ($row['type'] ?? null) === self::IMAGES
            && (empty($row['aspect_ratio']) || empty($row['value']));
    }

    // Set a row's size by its stable key (index-based binding breaks when rows are reordered).
    public function changeSize(string $key, string $size): void
    {
        if (!array_key_exists($size, self::SIZES_MAPPED)) {
            return;
        }

        $index = array_search($key, array_column($this->content, 'key'), true);

        if ($index === false) {
            return;
        }

        $this->content[$index]['size'] = $size;
    }

    // Delete image files referenced by a row value (a plain list of paths). Video values are
    // associative arrays, so array_is_list keeps them from being treated as files to delete.
    private function deleteRowImages(mixed $value): void
    {
        if (is_array($value) && array_is_list($value)) {
            foreach ($value as $path) {
                if (is_string($path) && $path !== '') {
                    Storage::disk(self::IMAGES_DISK)->delete($path);
                }
            }
        }
    }

    /**
     * Called after the browser uploaded the image the admin cropped (to $croppedPhoto) to the
     * block's ratio. Stores it compressed on the images disk and appends its path to the row's value.
     */
    public function addCroppedPhoto(string $key): void
    {
        $index = array_search($key, array_column($this->content, 'key'), true);

        if (
            $index === false
            || ($this->content[$index]['type'] ?? null) !== self::IMAGES
            || ImageAspectRatioEnum::tryFrom((string)($this->content[$index]['aspect_ratio'] ?? '')) === null
        ) {
            $this->reset('croppedPhoto');

            return;
        }

        $validator = Validator::make(
            ['image' => $this->croppedPhoto],
            ['image' => ['required', 'image', 'mimes:jpeg,png,webp,gif', 'max:5120']], // 5 MB
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->addError('croppedPhoto.' . $key, $message);
            }
            $this->reset('croppedPhoto');

            return;
        }

        $images = $this->content[$index]['value'] ?? [];
        $images = is_array($images) ? array_values($images) : [];

        // Compress to the "large" size and store that instead of the raw upload.
        $images[] = ImageProcessingService::storeCompressedLarge(
            $this->croppedPhoto->getRealPath(),
            self::IMAGES_DISK,
        );

        $this->content[$index]['value'] = $images;
        $this->reset('croppedPhoto');
    }

    public function removePhoto(int $index, int $photoIndex): void
    {
        $files = $this->content[$index]['value'] ?? [];

        if (!is_array($files) || !isset($files[$photoIndex])) {
            return;
        }

        Storage::disk(self::IMAGES_DISK)->delete($files[$photoIndex]);

        unset($files[$photoIndex]);
        $this->content[$index]['value'] = array_values($files);
    }

    public function ckeditorConfig(): array
    {
        return [
            'language' => app()->getLocale(),
            'toolbar' => [
                'undo', 'redo', '|', 'heading', '|',
                'bold', 'italic', '|',
                'link', 'blockQuote', 'bulletedList', 'numberedList', 'insertTable',
            ],
        ];
    }
};
?>

<div x-data="{
    content: $wire.entangle('content'),
    confirmMsg: @js(__('backoffice.confirm_change_block_type')),
    // Confirm before switching a block's type when it holds data. Reads the reactive `content`
    // (not $wire.content) so values written by deferred $wire.set(..., false) — map/video/CKEditor —
    // are seen, otherwise the prompt would only fire for values loaded from the server.
    changeType(key, newType, event) {
        const row = this.content.find(r => r.key === key);
        const current = row ? row.type : newType;
        const hasValue = row && row.value != null && row.value !== ''
            && ! (Array.isArray(row.value) && row.value.length === 0);
        if (hasValue && ! confirm(this.confirmMsg)) {
            event.target.value = current;
            return;
        }
        $wire.changeType(key, newType);
    },
}">
    {{-- Mirrors $content into the Backpack form as JSON so the plain POST submit picks it up.
         The per-row `key` is stripped here so it never gets persisted. --}}
    <input type="hidden" name="{{ $fieldName }}" :value="JSON.stringify(content.map(({ key, ...row }) => row))">

    <div class="row">
        @foreach($content as $index => $el)
            <div class="col-md-{{ $el['size'] }} px-2 my-5" wire:key="row-{{ $el['key'] }}">
                <div class="d-flex align-items-start gap-2">
                    @php($isImagesRow = $el['type'] === self::IMAGES)
                    <div class="row flex-grow-1">
                        <div class="{{ $isImagesRow ? 'col-md-4' : 'col-md-6' }}">
                            <select
                                class="form-control type"
                                x-on:change="changeType(@js($el['key']), $event.target.value, $event)"
                            >
                                @foreach(self::TYPES_MAPPED as $type => $name)
                                    <option value="{{ $type }}" @selected($type === $el['type'])>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="{{ $isImagesRow ? 'col-md-4' : 'col-md-6' }}">
                            <select
                                class="form-control size"
                                x-on:change="$wire.changeSize(@js($el['key']), $event.target.value)"
                            >
                                @foreach(self::SIZES_MAPPED as $size => $name)
                                    {{-- cast both sides: numeric-string array keys become ints in PHP --}}
                                    <option value="{{ $size }}" @selected((string) $size === (string) $el['size'])>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if($isImagesRow)
                            {{-- Every image of the block is cropped to this ratio; locked once it has images. --}}
                            <div class="col-md-4">
                                <select
                                    class="form-control aspect-ratio"
                                    title="{{ __('backoffice.image_aspect_ratio') }}"
                                    x-on:change="$wire.changeAspectRatio(@js($el['key']), $event.target.value)"
                                    @disabled(! $this->canChangeAspectRatio($el))
                                >
                                    @if(empty($el['aspect_ratio']))
                                        <option value="" selected disabled>{{ __('backoffice.image_aspect_ratio_choose') }}</option>
                                    @endif
                                    @foreach(ImageAspectRatioEnum::cases() as $aspectRatio)
                                        <option value="{{ $aspectRatio->value }}" @selected($aspectRatio->value === ($el['aspect_ratio'] ?? null))>{{ __('backoffice.image_aspect_ratio') }} {{ $aspectRatio->label() }}</option>
                                    @endforeach
                                </select>
                                @if(! empty($el['aspect_ratio']) && ! empty($el['value']))
                                    <div class="form-text">{{ __('backoffice.image_aspect_ratio_locked') }}</div>
                                @endif
                            </div>
                        @endif
                    </div>
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        title="Move up"
                        wire:click="moveRow({{ $index }}, -1)"
                        @disabled($index === 0)
                    ><i class="la la-arrow-up"></i></button>
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        title="Move down"
                        wire:click="moveRow({{ $index }}, 1)"
                        @disabled($index === count($content) - 1)
                    ><i class="la la-arrow-down"></i></button>
                    <button
                        type="button"
                        class="btn btn-outline-danger"
                        title="{{ __('backoffice.delete_block') }}"
                        wire:click="removeRow({{ $index }})"
                        wire:confirm="{{ __('backoffice.confirm_delete_block') }}"
                    ><i class="la la-trash"></i></button>
                </div>

                @if($el['type'] === self::TEXT)
                    <div
                        class="col-12 mt-2"
                        wire:key="ckeditor-{{ $el['key'] }}"
                        wire:ignore
                        x-data="{
                        init() {
                            // Resolve the row's *current* index by its stable key so edits keep
                            // targeting the right row after other rows are added/removed.
                            const setData = (html) => {
                                // Don't write back while tearing down (e.g. on a type switch that
                                // just cleared this row's value) — that would resurrect stale data.
                                if ($el._destroying) return;
                                const i = $wire.content.findIndex(r => r.key === @js($el['key']));
                                if (i !== -1) $wire.set('content.' + i + '.value', html, false);
                            };
                            const create = () => window.ClassicEditor
                                .create($refs.input, @js($this->ckeditorConfig()))
                                .then(editor => {
                                    // Store on the DOM node, NOT on reactive `this`: Alpine would wrap
                                    // the editor in a Proxy and CKEditor's internals break on teardown.
                                    $el._ckeditor = editor;
                                    editor.model.document.on('change:data', () => setData(editor.getData()));
                                })
                                .catch(error => console.error(error));

                            // CKEditor loads once in after_scripts; wait for it if it isn't ready yet.
                            (function wait() {
                                window.ClassicEditor ? create() : setTimeout(wait, 50);
                            })();
                        },
                        destroy() {
                            $el._destroying = true;
                            $el._ckeditor?.destroy();
                            $el._ckeditor = null;
                        },
                    }"
                    >
                        <textarea x-ref="input">{!! $el['value'] !!}</textarea>
                    </div>
                @endif

                @if($el['type'] === self::IMAGES)
                    <div class="mt-2" wire:key="images-{{ $el['key'] }}">
                        {{-- Each selected file is cropped client-side to the chosen ratio, then uploaded. --}}
                        <div
                            wire:ignore
                            x-data="imagesField({
                                key: @js($el['key']),
                                aspectRatios: @js(collect(ImageAspectRatioEnum::cases())->mapWithKeys(fn ($case) => [$case->value => $case->ratio()])),
                                aspectRatioLabels: @js(collect(ImageAspectRatioEnum::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])),
                                uploadError: @js(__('backoffice.image_crop_upload_failed')),
                            })"
                            x-effect="syncCropperAspectRatio(aspectRatio())"
                        >
                            <input
                                type="file"
                                class="form-control"
                                x-ref="file"
                                x-on:change="queueFiles($event.target.files)"
                                :disabled="current !== null || !aspectRatio()"
                                multiple
                                accept="image/*"
                            >
                            <div class="form-text" x-show="!aspectRatio()" x-cloak>{{ __('backoffice.image_aspect_ratio_required') }}</div>

                            <div class="border rounded p-2 mt-2" x-show="current !== null" x-cloak>
                                <div style="max-height: 420px; overflow: hidden;">
                                    <img x-ref="cropImage" alt="" style="display: block; max-width: 100%;">
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                    <span class="badge bg-primary-lt" x-text="@js(__('backoffice.image_aspect_ratio')) + ' ' + aspectRatioLabels[aspectRatio()]"></span>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-light" title="{{ __('backoffice.image_rotate_left') }}" x-on:click="rotate(-90)" :disabled="uploading"><i class="la la-rotate-left"></i></button>
                                        <button type="button" class="btn btn-sm btn-light" title="{{ __('backoffice.image_rotate_right') }}" x-on:click="rotate(90)" :disabled="uploading"><i class="la la-rotate-right"></i></button>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-success" x-on:click="confirm()" :disabled="uploading">
                                        <i class="la la-check" x-show="!uploading"></i>
                                        <i class="la la-spinner la-spin" x-show="uploading" x-cloak></i>
                                        {{ __('backoffice.image_crop_confirm') }}
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" x-on:click="next()" :disabled="uploading">
                                        {{ __('backoffice.image_crop_skip') }}
                                    </button>
                                    <small class="text-muted" x-show="queue.length > 0" x-text="@js(__('backoffice.image_crop_remaining')) + ' ' + queue.length"></small>
                                </div>
                            </div>

                            <div class="text-danger small mt-1" x-show="error" x-text="error" x-cloak></div>
                        </div>

                        @foreach($errors->get('croppedPhoto.'.$el['key']) as $message)
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @endforeach

                        @php($images = is_array($el['value'] ?? null) ? $el['value'] : [])
                        @if(count($images))
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                @foreach($images as $photoIndex => $path)
                                    @continue(! is_string($path))
                                    <div class="position-relative border rounded p-1" wire:key="img-{{ $index }}-{{ $photoIndex }}">
                                        <img src="{{ \Storage::disk('articles')->url($path) }}" alt="" style="height: 96px; width: auto; display: block;">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-danger position-absolute top-0 end-0"
                                            title="Remove image"
                                            wire:click="removePhoto({{ $index }}, {{ $photoIndex }})"
                                        ><i class="la la-remove"></i></button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                @if($el['type'] === self::VIDEO)
                    <div
                        class="mt-2"
                        wire:key="video-{{ $el['key'] }}"
                        wire:ignore
                        x-data="videoField({ key: @js($el['key']), value: @js($el['value']) })"
                    >
                        <div class="input-group">
                            <input
                                type="url"
                                class="form-control video-link"
                                placeholder="YouTube or Vimeo URL"
                                x-ref="link"
                                x-on:change="onChange($event.target.value)"
                            >
                            <span class="input-group-text" x-show="preview.url" x-cloak>
                            <a :href="preview.url" target="_blank" class="text-decoration-none">
                                <i class="la la-lg" :class="'la-' + preview.provider"></i>
                            </a>
                        </span>
                        </div>

                        <div class="d-flex align-items-center gap-2 mt-2" x-show="preview.url" x-cloak>
                            <img :src="preview.image" :alt="preview.title" style="max-height: 72px;" x-show="preview.image">
                            <small class="text-muted" x-text="preview.title"></small>
                        </div>
                    </div>
                @endif

                @if($el['type'] === self::MAP)
                    <div
                        class="mt-2"
                        wire:key="map-{{ $el['key'] }}"
                        wire:ignore
                        x-data="mapField({
                            key: @js($el['key']),
                            value: @js($el['value']),
                            defaultLat: @js((float) config('services.google_places.default_lat', 44.4267674)),
                            defaultLng: @js((float) config('services.google_places.default_lng', 26.1025384)),
                        })"
                    >
                        <div class="d-flex gap-2 align-items-center">
                            {{-- The Places Autocomplete (New) web component is injected here at runtime.
                                 The legacy SearchBox/Autocomplete need the legacy Places API, which is
                                 disabled on the project — the new element uses Places API (New). --}}
                            <div x-ref="searchContainer" class="flex-grow-1"></div>
                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                title="{{ __('backoffice.map_locate') }}"
                                x-on:click="locate()"
                            ><i class="la la-map-marker"></i></button>
                        </div>
                        <div x-ref="map" class="mt-2 rounded border" style="width: 100%; height: 350px;"></div>
                        <p class="text-muted small mt-1 mb-0" x-show="address" x-cloak>
                            <i class="la la-map-marker"></i> <span x-text="address"></span>
                        </p>
                    </div>
                @endif

                @if($el['type'] === self::PLACES)
                    <div
                        class="mt-2"
                        wire:key="places-{{ $el['key'] }}"
                        wire:ignore
                        x-data="placesField({
                            key: @js($el['key']),
                            value: @js($el['value']),
                            defaultLat: @js((float) config('services.google_places.default_lat', 44.4267674)),
                            defaultLng: @js((float) config('services.google_places.default_lng', 26.1025384)),
                        })"
                    >
                        <div class="d-flex gap-2 align-items-center">
                            {{-- Places Autocomplete (New) web component is injected here at runtime,
                                 same as the single MAP block. Selecting a result appends a place. --}}
                            <div x-ref="searchContainer" class="flex-grow-1"></div>
                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                title="{{ __('backoffice.map_locate') }}"
                                x-on:click="locate()"
                            ><i class="la la-map-marker"></i></button>
                        </div>
                        <div x-ref="map" class="mt-2 rounded border" style="width: 100%; height: 350px;"></div>

                        <p class="text-muted small mt-2 mb-1" x-show="places.length === 0" x-cloak>
                            {{ __('backoffice.places_empty') }}
                        </p>

                        <ul class="list-group mt-2" x-show="places.length > 0" x-cloak>
                            <template x-for="(place, i) in places" :key="place.key">
                                <li
                                    class="list-group-item places-row-item"
                                    :class="{ 'border border-primary': active === i }"
                                    x-on:mouseenter="emphasize(i, true)"
                                    x-on:mouseleave="emphasize(i, false)"
                                >
                                    <div class="d-flex align-items-start gap-2">
                                        <span
                                            class="badge bg-danger rounded-pill mt-1"
                                            style="cursor: pointer;"
                                            title="{{ __('backoffice.places_focus') }}"
                                            x-text="i + 1"
                                            x-on:click="focusMarker(i)"
                                        ></span>
                                        <div class="flex-grow-1">
                                            <input
                                                type="text"
                                                class="form-control form-control-sm mb-1"
                                                placeholder="{{ __('backoffice.places_name') }}"
                                                x-model="place.name"
                                                x-on:input="save()"
                                            >
                                            <input
                                                type="text"
                                                class="form-control form-control-sm"
                                                placeholder="{{ __('backoffice.places_note') }}"
                                                x-model="place.note"
                                                x-on:input="save()"
                                            >
                                            <small class="text-muted d-block mt-1" x-show="place.formatted_address" x-cloak>
                                                <i class="la la-map-marker"></i> <span x-text="place.formatted_address"></span>
                                            </small>
                                        </div>
                                        <div class="d-flex flex-column gap-1">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-secondary"
                                                title="{{ __('backoffice.places_move_up') }}"
                                                x-on:click="move(i, -1)"
                                                :disabled="i === 0"
                                            ><i class="la la-arrow-up"></i></button>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-secondary"
                                                title="{{ __('backoffice.places_move_down') }}"
                                                x-on:click="move(i, 1)"
                                                :disabled="i === places.length - 1"
                                            ><i class="la la-arrow-down"></i></button>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                title="{{ __('backoffice.places_remove') }}"
                                                x-on:click="remove(i)"
                                            ><i class="la la-trash"></i></button>
                                        </div>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                @endif
            </div>

        @endforeach
    </div>

    <button class="btn btn-outline-primary mt-5" type="button" wire:click="addRow">
        <i class="la la-plus"></i> Add block
    </button>
</div>

@push('after_styles')
    @basset('https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.css')
@endpush

@push('after_scripts')
    @basset('https://cdn.ckeditor.com/ckeditor5/37.1.0/classic/ckeditor.js')
    @basset('https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.js')

    <script>
        // Video link parsing helpers, reused verbatim from Backpack's crud::fields.video.
        // Defined here (guarded) because that field view depends on $crud and its own
        // field-init loop, neither of which are available inside a Livewire component.
        if (typeof window.parseVideoLink !== 'function') {
            window.tryYouTube = function (link) {
                // `group` is the capture group holding the video ID for each supported form.
                let patterns = [
                    { re: /^https?:\/\/(www\.)?youtube\.com\/watch\?v=([^?&]+)/i, group: 2 }, // standard
                    { re: /^https?:\/\/(www\.)?youtube\.com\/v\/([^\/\?]+)/i,     group: 2 }, // alternate
                    { re: /^https?:\/\/youtu\.be\/([^\/\?]+)/i,                   group: 1 }, // short link
                    { re: /^https?:\/\/(www\.)?youtube\.com\/embed\/([^\/\?]+)/i, group: 2 }, // embed
                    { re: /^https?:\/\/(www\.)?youtube\.com\/shorts\/([^\/\?]+)/i, group: 2 }, // shorts
                ];
                for (let i = 0; i < patterns.length; i++) {
                    let match = link.match(patterns[i].re);
                    if (match != null) {
                        return match[patterns[i].group];
                    }
                }
                return null;
            };

            window.tryVimeo = function (link) {
                // Accept any standard Vimeo URL; the numeric id is resolved via oEmbed in fetchVimeo().
                // Covers vimeo.com/ID, vimeo.com/ID/HASH (unlisted), player.vimeo.com/video/ID, channels, etc.
                let regExp = /^https?:\/\/(www\.|player\.)?vimeo\.com\/.+/i;
                return regExp.test(link) ? link : null;
            };

            window.fetchYouTube = function (videoId, callback, apiKey) {
                let video = {
                    provider: 'youtube',
                    id: videoId,
                    title: null,
                    image: null,
                    url: 'https://www.youtube.com/watch?v=' + videoId
                };
                if (!apiKey) {
                    video.image = 'https://img.youtube.com/vi/' + videoId + '/hqdefault.jpg';
                    return callback(video);
                }
                let api = 'https://www.googleapis.com/youtube/v3/videos?id=' + videoId + '&key=' + apiKey + '&part=snippet';
                $.ajax({
                    dataType: "jsonp",
                    url: api,
                    crossDomain: true,
                    success: function (data) {
                        if (typeof (data.items[0]) != "undefined") {
                            let v = data.items[0].snippet;
                            video.title = v.title;
                            video.image = v.thumbnails.maxres ? v.thumbnails.maxres.url : v.thumbnails.default.url;
                            callback(video);
                        }
                    }
                });
            };

            window.fetchVimeo = function (link, callback) {
                // oEmbed resolves the numeric id (and title/thumbnail) for any public Vimeo URL,
                // including unlisted vimeo.com/ID/HASH and player.vimeo.com URLs. The legacy
                // api/v2 endpoint only accepted numeric ids and never called back on failure.
                let api = 'https://vimeo.com/api/oembed.json?url=' + encodeURIComponent(link);
                let video = {provider: 'vimeo', id: null, title: null, image: null, url: link};
                fetch(api).then(function (response) {
                    if (response.ok) {
                        response.json().then(function (v) {
                            video.id = v.video_id;
                            video.title = v.title;
                            video.image = v.thumbnail_url;
                            video.url = 'https://vimeo.com/' + v.video_id;
                            callback(video);
                        });
                    } else {
                        // Not a resolvable public video (e.g. a vimeo.com/share/<uuid> link).
                        callback(null);
                    }
                }).catch(function () {
                    callback(null);
                });
            };

            window.parseVideoLink = function (link, callback, apiKey, messages) {
                messages = messages || {};
                let response = {success: false, message: messages.unknownError || '', data: []};
                try {
                    document.createElement('a');
                } catch (e) {
                    response.message = messages.invalidUrl || '';
                    return response;
                }

                let id = window.tryYouTube(link, apiKey);
                if (id) {
                    return window.fetchYouTube(id, function (video) {
                        if (video) {
                            response.success = true;
                            response.message = 'video found';
                            response.data = video;
                        }
                        callback(response);
                    }, apiKey);
                } else {
                    id = window.tryVimeo(link);
                    if (id) {
                        return window.fetchVimeo(id, function (video) {
                            if (video) {
                                response.success = true;
                                response.message = 'video found';
                                response.data = video;
                            }
                            callback(response);
                        });
                    }
                }
                response.message = messages.idNotDetected || '';
                return callback(response);
            };
        }

        // Alpine factory: bridges the parsed video object into the row's value, resolving the
        // row's current index by its stable key (robust to rows being added/removed).
        window.videoField = (config) => ({
            preview: {},
            setValue(val) {
                const i = this.$wire.content.findIndex(r => r.key === config.key);
                if (i !== -1) this.$wire.set('content.' + i + '.value', val, false);
            },
            init() {
                const v = config.value;
                if (v && v.url) {
                    this.preview = v;
                    this.$refs.link.value = v.url;
                }
            },
            onChange(url) {
                if (!url.length) {
                    this.preview = {};
                    this.setValue(null);
                    return;
                }
                window.parseVideoLink(url, (res) => {
                    if (res.success) {
                        this.preview = res.data;
                        this.$refs.link.value = res.data.url;
                        this.setValue(res.data);
                    } else {
                        console.error('Video field:', res.message);
                    }
                }, '', {});
            },
        });

        // Alpine factory for an images block: queues the selected files and opens each one in
        // Cropper.js, locked to the block's aspect ratio (the crop box can still be moved and
        // resized). Confirming uploads the cropped image to $croppedPhoto, then addCroppedPhoto()
        // stores it on the row identified by its stable key.
        window.imagesField = (config) => ({
            aspectRatioLabels: config.aspectRatioLabels,
            queue: [],
            current: null,
            uploading: false,
            error: null,
            // The block's ratio label, read live: it's chosen in the block header, outside this wire:ignore area.
            aspectRatio() {
                const row = this.$wire.content.find(r => r.key === config.key);
                return row && config.aspectRatios[row.aspect_ratio] ? row.aspect_ratio : null;
            },
            queueFiles(files) {
                this.error = null;
                this.queue.push(...Array.from(files).filter(file => /^image\//.test(file.type)));
                this.$refs.file.value = '';
                if (this.current === null) {
                    this.next();
                }
            },
            next() {
                this.destroyCropper();
                this.current = this.queue.shift() ?? null;
                if (this.current === null || !this.aspectRatio()) {
                    this.current = null;
                    this.queue = [];
                    return;
                }
                // Cropper instance and object URL live on the DOM node, NOT on reactive `this`:
                // Alpine would wrap them in a Proxy (same reason as the CKEditor block above).
                const image = this.$refs.cropImage;
                image._objectUrl = URL.createObjectURL(this.current);
                image.src = image._objectUrl;
                this.$nextTick(() => {
                    image._cropper = new Cropper(image, {
                        viewMode: 2,
                        autoCropArea: 1,
                        responsive: true,
                        aspectRatio: config.aspectRatios[this.aspectRatio()],
                    });
                });
            },
            // Keeps an open crop box in line if the block's ratio changes before the first image is added.
            syncCropperAspectRatio(label) {
                if (label) {
                    this.$refs.cropImage._cropper?.setAspectRatio(config.aspectRatios[label]);
                }
            },
            rotate(degrees) {
                this.$refs.cropImage._cropper?.rotate(degrees);
            },
            confirm() {
                const cropper = this.$refs.cropImage._cropper;
                if (!cropper || this.uploading) {
                    return;
                }
                this.uploading = true;
                this.error = null;
                const name = this.current.name.replace(/\.[^.]+$/, '') + '.jpg';
                // The server scales images down to 2400px wide anyway; cap the canvas to keep uploads small.
                cropper.getCroppedCanvas({ maxWidth: 2400, maxHeight: 2400, fillColor: '#fff', imageSmoothingQuality: 'high' })
                    .toBlob((blob) => {
                        const file = new File([blob], name, { type: 'image/jpeg' });
                        this.$wire.upload('croppedPhoto', file,
                            () => this.$wire.addCroppedPhoto(config.key).then(() => {
                                this.uploading = false;
                                this.next();
                            }),
                            () => {
                                this.uploading = false;
                                this.error = config.uploadError;
                            },
                        );
                    }, 'image/jpeg', 0.92);
            },
            destroyCropper() {
                const image = this.$refs.cropImage;
                image._cropper?.destroy();
                image._cropper = null;
                if (image._objectUrl) {
                    URL.revokeObjectURL(image._objectUrl);
                    image._objectUrl = null;
                }
                image.removeAttribute('src');
            },
            destroy() {
                this.destroyCropper();
            },
        });

        // Loads the Google Maps JS API once per page, regardless of how many map rows exist.
        // Returns a promise that resolves when `google.maps` is ready. The Backpack native
        // google_map field relies on $crud and a jQuery init loop that aren't available inside
        // a Livewire component, so the map is reimplemented here (same reason the video helpers
        // above are redefined).
        if (typeof window.loadGoogleMaps !== 'function') {
            window.loadGoogleMaps = function () {
                if (window._googleMapsPromise) {
                    return window._googleMapsPromise;
                }
                window._googleMapsPromise = new Promise((resolve, reject) => {
                    if (typeof google !== 'undefined' && google.maps) {
                        resolve();
                        return;
                    }
                    // If a Maps script is already on the page (e.g. a Backpack google_map field),
                    // wait for it instead of injecting a second copy — a double include is itself
                    // a cause of the "This page can't load Google Maps correctly" overlay.
                    if (document.querySelector('script[src*="maps.googleapis.com/maps/api/js"]')) {
                        const poll = setInterval(() => {
                            if (typeof google !== 'undefined' && google.maps) {
                                clearInterval(poll);
                                resolve();
                            }
                        }, 100);
                        return;
                    }
                    window._googleMapsInit = () => resolve();
                    const script = document.createElement('script');
                    const params = new URLSearchParams({
                        key: @js(config('services.google_places.key')),
                        libraries: 'places,marker',
                        callback: '_googleMapsInit',
                        loading: 'async',
                        language: @js(app()->getLocale()),
                    });
                    script.src = 'https://maps.googleapis.com/maps/api/js?' + params.toString();
                    script.async = true;
                    script.defer = true;
                    script.onerror = reject;
                    document.head.appendChild(script);
                });
                return window._googleMapsPromise;
            };
        }

        // Alpine factory: renders a Google Map with a draggable marker, a Places Autocomplete (New)
        // search box and a geolocate button. The value is stored as {lat, lng, formatted_address} —
        // the same shape Backpack's google_map field persists — keyed to the row by its stable key.
        window.mapField = (config) => ({
            map: null,
            marker: null,
            address: '',
            setValue(val) {
                const i = this.$wire.content.findIndex(r => r.key === config.key);
                if (i !== -1) this.$wire.set('content.' + i + '.value', val, false);
            },
            async init() {
                await window.loadGoogleMaps();

                const v = config.value || {};
                const hasValue = v && v.lat != null && v.lng != null;
                const center = hasValue
                    ? { lat: parseFloat(v.lat), lng: parseFloat(v.lng) }
                    : { lat: config.defaultLat, lng: config.defaultLng };

                this.address = hasValue ? (v.formatted_address || '') : '';

                this.map = new google.maps.Map(this.$refs.map, {
                    center,
                    zoom: hasValue ? 16 : 12,
                    mapTypeId: 'roadmap',
                    mapId: 'dynamic-map-' + config.key,
                });

                this.marker = new google.maps.marker.AdvancedMarkerElement({
                    map: this.map,
                    position: center,
                    gmpDraggable: true,
                });

                this.marker.addListener('dragend', () => this.savePosition(this.marker.position));
                this.map.addListener('click', ({ latLng }) => {
                    this.marker.position = latLng;
                    this.savePosition(latLng);
                });

                // Places Autocomplete (New) — a web component appended into the search container.
                const autocomplete = new google.maps.places.PlaceAutocompleteElement();
                autocomplete.style.width = '100%';
                this.$refs.searchContainer.appendChild(autocomplete);
                autocomplete.addEventListener('gmp-select', async ({ placePrediction }) => {
                    const place = placePrediction.toPlace();
                    await place.fetchFields({ fields: ['location', 'formattedAddress'] });
                    const loc = place.location;
                    if (!loc) return;
                    this.map.panTo(loc);
                    this.map.setZoom(16);
                    this.marker.position = loc;
                    this.savePosition(loc, place.formattedAddress);
                });
            },
            locate() {
                if (!navigator.geolocation) return;
                navigator.geolocation.getCurrentPosition((position) => {
                    const loc = { lat: position.coords.latitude, lng: position.coords.longitude };
                    this.map.panTo(loc);
                    this.map.setZoom(16);
                    this.marker.position = loc;
                    this.savePosition(loc);
                });
            },
            async savePosition(pos, address) {
                const lat = typeof pos.lat === 'function' ? pos.lat() : pos.lat;
                const lng = typeof pos.lng === 'function' ? pos.lng() : pos.lng;
                if (address === undefined) {
                    address = await this.reverseGeocode({ lat, lng });
                }
                this.address = address || '';
                this.setValue({ lat, lng, formatted_address: address || '' });
            },
            reverseGeocode(latlng) {
                return new Promise(resolve => {
                    const geocoder = new google.maps.Geocoder();
                    geocoder.geocode({ location: latlng }, (results, status) => {
                        resolve(status === 'OK' && results[0] ? results[0].formatted_address : '');
                    });
                });
            },
        });

        // Alpine factory: a multi-place picker. Renders one Google Map with a draggable marker
        // per place, a Places Autocomplete (New) search box and a geolocate button; map clicks
        // add a place too. The value is stored as an ordered list of
        // {name, note, formatted_address, lat, lng}, keyed to the row by its stable key — the
        // same persistence pattern as mapField. Reuses window.loadGoogleMaps() from above.
        window.placesField = (config) => ({
            map: null,
            markers: [],
            places: [],
            active: null,
            uid() {
                // Local-only stable key for x-for; stripped before persisting (see save()).
                return 'p-' + this.markers.length + '-' + (this._seq = (this._seq || 0) + 1);
            },
            async init() {
                await window.loadGoogleMaps();

                const seed = Array.isArray(config.value) ? config.value : [];
                this.places = seed.map((p) => ({
                    key: this.uid(),
                    name: p.name || '',
                    note: p.note || '',
                    formatted_address: p.formatted_address || '',
                    lat: p.lat != null ? parseFloat(p.lat) : null,
                    lng: p.lng != null ? parseFloat(p.lng) : null,
                }));

                const first = this.places.find(p => p.lat != null && p.lng != null);
                const center = first
                    ? { lat: first.lat, lng: first.lng }
                    : { lat: config.defaultLat, lng: config.defaultLng };

                this.map = new google.maps.Map(this.$refs.map, {
                    center,
                    zoom: first ? 12 : 11,
                    mapTypeId: 'roadmap',
                    mapId: 'dynamic-places-' + config.key,
                });

                this.map.addListener('click', ({ latLng }) => this.addFromLatLng(latLng));

                const autocomplete = new google.maps.places.PlaceAutocompleteElement();
                autocomplete.style.width = '100%';
                this.$refs.searchContainer.appendChild(autocomplete);
                autocomplete.addEventListener('gmp-select', async ({ placePrediction }) => {
                    const place = placePrediction.toPlace();
                    await place.fetchFields({ fields: ['location', 'formattedAddress', 'displayName'] });
                    const loc = place.location;
                    if (!loc) return;
                    this.pushPlace({
                        name: place.displayName || '',
                        formatted_address: place.formattedAddress || '',
                        lat: loc.lat(),
                        lng: loc.lng(),
                    });
                    this.map.panTo(loc);
                    this.map.setZoom(14);
                });

                this.renderMarkers();
            },
            locate() {
                if (!navigator.geolocation) return;
                navigator.geolocation.getCurrentPosition((position) => {
                    const loc = { lat: position.coords.latitude, lng: position.coords.longitude };
                    this.addFromLatLng(loc);
                    this.map.panTo(loc);
                    this.map.setZoom(14);
                });
            },
            async addFromLatLng(latLng) {
                const lat = typeof latLng.lat === 'function' ? latLng.lat() : latLng.lat;
                const lng = typeof latLng.lng === 'function' ? latLng.lng() : latLng.lng;
                const address = await this.reverseGeocode({ lat, lng });
                this.pushPlace({ name: '', formatted_address: address || '', lat, lng });
            },
            pushPlace(p) {
                this.places.push({
                    key: this.uid(),
                    name: p.name || '',
                    note: '',
                    formatted_address: p.formatted_address || '',
                    lat: p.lat,
                    lng: p.lng,
                });
                this.renderMarkers();
                this.save();
            },
            remove(i) {
                this.places.splice(i, 1);
                this.renderMarkers();
                this.save();
            },
            move(i, dir) {
                const t = i + dir;
                if (t < 0 || t >= this.places.length) return;
                [this.places[i], this.places[t]] = [this.places[t], this.places[i]];
                this.renderMarkers();
                this.save();
            },
            renderMarkers() {
                (this.markers || []).forEach(m => { if (m) m.map = null; });
                this.markers = [];
                const bounds = new google.maps.LatLngBounds();
                let count = 0;
                this.places.forEach((place, i) => {
                    // Keep marker indices aligned with place indices (null slot for coordless rows).
                    if (place.lat == null || place.lng == null) { this.markers[i] = null; return; }
                    const pos = { lat: place.lat, lng: place.lng };
                    const marker = new google.maps.marker.AdvancedMarkerElement({
                        map: this.map,
                        position: pos,
                        gmpDraggable: true,
                        gmpClickable: true,
                        content: this.makePin(i + 1),
                    });
                    marker.addListener('dragend', async () => {
                        const np = marker.position;
                        const lat = typeof np.lat === 'function' ? np.lat() : np.lat;
                        const lng = typeof np.lng === 'function' ? np.lng() : np.lng;
                        place.lat = lat;
                        place.lng = lng;
                        place.formatted_address = await this.reverseGeocode({ lat, lng });
                        this.save();
                    });
                    // Clicking a marker highlights and scrolls to its row.
                    marker.addListener('click', () => this.setActive(i));
                    this.markers[i] = marker;
                    bounds.extend(pos);
                    count++;
                });
                if (count > 1) {
                    this.map.fitBounds(bounds);
                }
            },
            // Numbered teardrop pin, matching the number badge on each list row, so the editor
            // can tell which marker is which when several places are on the map.
            makePin(n) {
                const wrap = document.createElement('div');
                wrap.style.transition = 'transform .15s ease';
                wrap.style.transformOrigin = 'bottom center';
                wrap.style.cursor = 'pointer';
                wrap.innerHTML = '<svg width="30" height="42" viewBox="0 0 30 42" xmlns="http://www.w3.org/2000/svg">'
                    + '<path d="M15 0C6.7 0 0 6.7 0 15c0 11.25 15 27 15 27s15-15.75 15-27C30 6.7 23.3 0 15 0z" fill="#e4572e"/>'
                    + '<circle cx="15" cy="15" r="9" fill="#ffffff"/>'
                    + '<text x="15" y="19" text-anchor="middle" font-size="12" font-weight="700" fill="#e4572e" font-family="sans-serif">' + n + '</text>'
                    + '</svg>';
                return wrap;
            },
            // Marker clicked → highlight and scroll to its row.
            setActive(i) {
                this.active = i;
                const rows = this.$root.querySelectorAll('.places-row-item');
                if (rows[i]) rows[i].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            },
            // Row number clicked → pan the map to that marker and emphasize it.
            focusMarker(i) {
                const marker = this.markers[i];
                if (!marker) return;
                this.map.panTo(marker.position);
                this.active = i;
                this.emphasize(i, true);
                setTimeout(() => this.emphasize(i, false), 1200);
            },
            // Row hovered → enlarge and raise its marker.
            emphasize(i, on) {
                const marker = this.markers[i];
                if (!marker || !marker.content) return;
                marker.content.style.transform = on ? 'scale(1.4)' : 'scale(1)';
                marker.zIndex = on ? 1000 : null;
            },
            save() {
                const i = this.$wire.content.findIndex(r => r.key === config.key);
                if (i === -1) return;
                const clean = this.places.map(({ key, ...rest }) => rest);
                this.$wire.set('content.' + i + '.value', clean, false);
            },
            reverseGeocode(latlng) {
                return new Promise(resolve => {
                    const geocoder = new google.maps.Geocoder();
                    geocoder.geocode({ location: latlng }, (results, status) => {
                        resolve(status === 'OK' && results[0] ? results[0].formatted_address : '');
                    });
                });
            },
        });
    </script>
@endpush
