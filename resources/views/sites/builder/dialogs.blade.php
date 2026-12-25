{{-- The editor's dialogs (shared anysio/ui confirmation modal). They run inside the siteBuilder component. --}}
<x-modals.confirmation-modal id="add-section" title="Add a section" max-width="sm:max-w-2xl">
    <div class="grid gap-3 p-6 sm:grid-cols-2">
        <template x-for="[key, t] in Object.entries(cfg.library.types)" :key="key">
            <button type="button" @click="add(key)" class="flex items-start gap-3 rounded-xl border border-gray-200 p-4 text-left hover:border-indigo-500 hover:bg-indigo-50">
                <svg class="mt-0.5 h-6 w-6 shrink-0 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use :href="'#i-' + t.icon"></use></svg>
                <span>
                    <span class="block text-xs font-semibold uppercase tracking-widest text-slate-800" x-text="t.label"></span>
                    <span class="mt-1 block text-sm text-gray-500" x-text="t.description"></span>
                </span>
            </button>
        </template>
    </div>
</x-modals.confirmation-modal>

<x-modals.confirmation-modal id="delete-section" title="Delete this section?">
    <div class="space-y-4 p-6">
        <p class="text-sm text-gray-600">Its text goes too. Your pictures stay in your picture library. To keep it for later, hide it instead.</p>
        <div class="flex justify-end gap-2">
            <x-form.secondary-button @click="$dispatch('close-delete-section')">Cancel</x-form.secondary-button>
            <x-form.danger-button type="button" @click="remove()">Delete</x-form.danger-button>
        </div>
    </div>
</x-modals.confirmation-modal>

<x-modals.confirmation-modal id="picture-picker" title="Your pictures" max-width="sm:max-w-3xl">
    <div class="space-y-4 p-6">
        <div class="flex flex-wrap items-center gap-3">
            <label class="inline-flex cursor-pointer items-center justify-center rounded-md border border-transparent bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700"
                   :class="uploading ? 'pointer-events-none opacity-60' : ''">
                <span x-text="uploading ? 'Uploading…' : 'Upload a picture'"></span>
                <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" @change="upload($event)">
            </label>
            <span class="text-xs text-gray-500">JPG, PNG or WebP, up to 10 MB. Large photos are made smaller for fast loading.</span>
        </div>
        <p class="text-sm text-red-600" x-show="uploadError" x-text="uploadError"></p>

        <div class="grid max-h-[55vh] grid-cols-3 gap-3 overflow-y-auto sm:grid-cols-4">
            <template x-for="path in cfg.designAssets" :key="path">
                <button type="button" @click="choosePicture('asset:' + path)" class="overflow-hidden rounded-lg border border-gray-200 hover:ring-2 hover:ring-indigo-500" title="The design's picture">
                    <img :src="cfg.assetBase + path" alt="The design's picture" class="aspect-square w-full object-cover">
                </button>
            </template>
            <template x-for="m in media" :key="m.id">
                <div class="group relative">
                    <button type="button" @click="choosePicture(m.ref)" class="block w-full overflow-hidden rounded-lg border border-gray-200 hover:ring-2 hover:ring-indigo-500" :title="m.name || 'Picture'">
                        <img :src="m.url" :alt="m.name || 'Picture'" class="aspect-square w-full object-cover" loading="lazy">
                    </button>
                    <button type="button" @click="deletePicture(m)" class="absolute right-1 top-1 hidden rounded bg-white/90 px-1.5 text-xs font-semibold uppercase text-rose-600 shadow group-hover:block focus:block" aria-label="Delete picture">Delete</button>
                </div>
            </template>
        </div>
        <p x-show="media.length === 0" class="text-sm text-gray-500">No pictures yet. Upload photos of your place, team or work.</p>
    </div>
</x-modals.confirmation-modal>

<x-modals.confirmation-modal id="icon-picker" title="Choose an icon" max-width="sm:max-w-lg">
    <div class="grid grid-cols-6 gap-2 p-6 sm:grid-cols-8">
        <template x-for="icon in cfg.icons" :key="icon">
            <button type="button" @click="chooseIcon(icon)" :aria-label="icon" :title="icon"
                    :class="iconTarget && iconTarget.obj[iconTarget.key] === icon ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-gray-200 text-slate-700 hover:border-indigo-400'"
                    class="flex aspect-square items-center justify-center rounded-lg border">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use :href="'#i-' + icon"></use></svg>
            </button>
        </template>
        <button type="button" @click="chooseIcon('')" class="col-span-2 rounded-lg border border-gray-200 text-xs font-semibold uppercase text-gray-600 hover:border-indigo-400" aria-label="No icon">None</button>
    </div>
</x-modals.confirmation-modal>
