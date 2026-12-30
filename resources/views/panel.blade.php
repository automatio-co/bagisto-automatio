@php
    $assets = dirname((new ReflectionClass(\Automatio\Bagisto\Panel::class))->getFileName(), 2).'/resources/assets';
@endphp

<v-automatio-panel></v-automatio-panel>

@pushOnce('scripts')
    <style>{!! file_get_contents($assets.'/desk.css') !!}</style>

    <script>{!! file_get_contents($assets.'/desk.js') !!}</script>

    <script
        type="text/x-template"
        id="v-automatio-panel-template"
    >
        <details class="box-shadow mt-3.5 rounded bg-white dark:bg-gray-900 dark:text-white">
            <summary class="cursor-pointer p-4 text-base font-semibold text-gray-800 dark:text-white">
                @lang('automatio::app.panel.title')
            </summary>

            <div class="grid gap-3 px-4 pb-4">
                <p class="text-sm text-gray-600 dark:text-gray-300">@lang('automatio::app.panel.intro')</p>

                @if ($ready)
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="secondary-button"
                            @click="takeName"
                        >
                            @lang('automatio::app.panel.take-name')
                        </button>

                        <button
                            type="button"
                            class="secondary-button"
                            @click="takeDescription"
                        >
                            @lang('automatio::app.panel.take-description')
                        </button>
                    </div>

                    <div
                        ref="desk"
                        data-url="{{ $url }}"
                        data-fields="{{ json_encode(['_token' => csrf_token()]) }}"
                        data-labels="{{ json_encode($labels) }}"
                        data-insert="1"
                    ></div>
                @else
                    <p class="text-sm">
                        @lang('automatio::app.panel.no-key')

                        @if ($canSetUp)
                            <a
                                class="text-blue-600 underline"
                                href="{{ route('admin.settings.automatio.index') }}"
                            >@lang('automatio::app.panel.set-up')</a>
                        @else
                            @lang('automatio::app.panel.ask-admin')
                        @endif
                    </p>
                @endif
            </div>
        </details>
    </script>

    <script type="module">
        app.component('v-automatio-panel', {
            template: '#v-automatio-panel-template',

            mounted() {
                if (! this.$refs.desk) {
                    return;
                }

                window.AutomatioDesk.start(this.$refs.desk);

                this.$refs.desk.addEventListener('automatio:insert', (event) => this.describe(event.detail.html));
            },

            methods: {
                editor() {
                    return window.tinymce?.get('description');
                },

                field(name) {
                    return this.$el.closest('form').querySelector(`[name="${name}"]`);
                },

                put(kind, text) {
                    const box = this.$refs.desk.querySelector('textarea');

                    if (box.disabled || ! text) {
                        return;
                    }

                    if (kind) {
                        this.$refs.desk.automatioChoose(kind);
                        box.value = text;
                    } else {
                        box.value = `${box.value.trim()} ${text}`.trim();
                    }

                    box.focus();
                },

                takeName() {
                    this.put('', this.field('name')?.value.trim());
                },

                takeDescription() {
                    const text = this.editor()?.getContent({ format: 'text' }) ?? this.field('description')?.value ?? '';

                    this.put('check', text.trim());
                },

                // Fills the field on the page. The shop keeps it only when a person saves the product.
                describe(html) {
                    const editor = this.editor();

                    if (editor) {
                        editor.undoManager.transact(() => editor.setContent(html));
                        editor.fire('change');

                        return;
                    }

                    const field = this.field('description');

                    if (field) {
                        field.value = html;
                        field.dispatchEvent(new Event('input', { bubbles: true }));
                        field.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                },
            },
        });
    </script>
@endPushOnce
