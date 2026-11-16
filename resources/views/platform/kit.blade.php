{{-- The admin component kit, with illustrative data from the invented demo newsroom (_docs/design › mockups/AdminKit). Local only. --}}
<x-layouts.admin :title="__('platform.kit.title')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="['Newsforge' => route('admin.kit'), __('platform.kit.title')]" />
    </x-slot:breadcrumbs>

    <x-slot:actions>
        <button type="button" class="btn">Importă din WordPress</button>
        <button type="button" class="btn btn-primary"><x-icon name="plus" class="me-1" />Articol nou</button>
    </x-slot:actions>

    <p class="text-secondary mb-4">{{ __('platform.kit.intro') }}</p>

    <div class="row row-cards">
        <div class="col-12 col-lg-6">
            <section class="card h-100" aria-labelledby="kit-buttons">
                <div class="card-header"><h2 class="card-title" id="kit-buttons">{{ __('platform.kit.buttons') }}</h2></div>
                <div class="card-body">
                    <div class="btn-list mb-3">
                        <button type="button" class="btn btn-primary">Publică</button>
                        <button type="button" class="btn">Salvează ciorna</button>
                        <button type="button" class="btn btn-ghost-secondary">Renunță</button>
                    </div>
                    <div class="btn-list mb-3">
                        <button type="button" class="btn btn-danger">Retrage articolul</button>
                        <button type="button" class="btn btn-primary" disabled>Trimite la aprobare</button>
                        <button type="button" class="btn btn-icon" aria-label="Mai multe acțiuni" data-bs-toggle="tooltip" title="Mai multe acțiuni"><x-icon name="dots-vertical" /></button>
                    </div>
                    <p class="text-secondary small mb-0">Un singur buton principal pe ecran. Butoanele spun rezultatul; cele distructive repetă consecința.</p>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-6">
            <section class="card h-100" aria-labelledby="kit-statuses">
                <div class="card-header"><h2 class="card-title" id="kit-statuses">{{ __('platform.kit.statuses') }}</h2></div>
                <div class="card-body">
                    <p class="text-secondary small mb-2">Etape de lucru (după tipul etapei din fluxul secției)</p>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <x-stage-badge kind="draft">Ciornă</x-stage-badge>
                        <x-stage-badge kind="review">La corectură</x-stage-badge>
                        <x-stage-badge kind="signoff">Așteaptă aprobare</x-stage-badge>
                        <x-stage-badge kind="ready">Programat</x-stage-badge>
                        <x-stage-badge kind="published">Publicat</x-stage-badge>
                        <x-stage-badge kind="stopped">Oprit</x-stage-badge>
                    </div>
                    <p class="text-secondary small mb-2">Etichete editoriale (aceleași ca pe site)</p>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="nf-label nf-label--breaking">Ultima oră</span>
                        <span class="nf-label nf-label--live">În direct</span>
                        <span class="nf-label nf-label--opinion">Opinie</span>
                        <span class="nf-label nf-label--analysis">Analiză</span>
                        <span class="nf-label nf-label--sponsored">Conținut sponsorizat</span>
                        <span class="nf-label nf-label--correction">Corectură</span>
                        <span class="nf-label nf-label--premium">Pentru abonați</span>
                        <span class="nf-label nf-label--ai">Generat cu AI</span>
                    </div>
                    <p class="text-secondary small mb-2">Stări de sistem</p>
                    <div class="d-flex flex-wrap gap-2">
                        <x-status-badge tone="success">Trimis</x-status-badge>
                        <x-status-badge tone="pending">În coadă</x-status-badge>
                        <x-status-badge tone="info">Sincronizat</x-status-badge>
                        <x-status-badge tone="danger">Eșuat</x-status-badge>
                        <x-status-badge tone="primary">17 noi</x-status-badge>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-6">
            <section class="card" aria-labelledby="kit-forms">
                <div class="card-header"><h2 class="card-title" id="kit-forms">{{ __('platform.kit.forms') }}</h2></div>
                <div class="card-body">
                    <x-form.field name="headline" label="Titlu" value="Consiliul Județean aprobă bugetul pentru digurile din Deltă" required />
                    <div class="row">
                        <div class="col-sm-7">
                            <x-form.field name="slug" label="Adresă" value="bugetul-pe-2027" prefix="/" class="font-monospace" required />
                        </div>
                        <div class="col-sm-5">
                            <x-form.field name="desk" label="Secție" type="select">
                                <option value="local">Local</option>
                                <option value="delta">Delta</option>
                                <option value="sport">Sport</option>
                            </x-form.field>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <x-form.field name="embargo" label="Embargo până la" type="datetime-local" value="2026-11-18T06:00" class="nf-num" help="Articolul și imaginile lui rămân private până atunci." />
                        </div>
                        <div class="col-sm-6">
                            <x-form.field name="read_time" label="Timp de citire" value="4" suffix="min" inputmode="numeric" class="nf-num text-end" />
                        </div>
                    </div>
                    <x-form.field name="standfirst" label="Șapou" type="textarea" rows="3" help="Una-două fraze care spun ce s-a întâmplat și de ce contează." />
                    <x-form.checkbox name="premium" label="Doar pentru abonați" help="Cititorii fără abonament văd titlul, șapoul și primul paragraf." />
                    <x-form.switch name="comments" label="Comentarii deschise" checked />
                </div>
                <div class="card-footer text-end">
                    <button type="button" class="btn btn-primary">Salvează articolul</button>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-6">
            <section class="card mb-3" aria-labelledby="kit-type">
                <div class="card-header"><h2 class="card-title" id="kit-type">{{ __('platform.kit.type') }}</h2></div>
                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <div class="text-secondary small">Publicate azi</div>
                            <div class="h1 mb-0 nf-num">23</div>
                        </div>
                        <div class="col-6">
                            <div class="text-secondary small">Comentarii de moderat</div>
                            <div class="h1 mb-0 nf-num">17</div>
                        </div>
                    </div>
                    <dl class="row mb-0">
                        <dt class="col-5 fw-normal text-secondary">Articol</dt><dd class="col-7 font-monospace">GD-2026-01482</dd>
                        <dt class="col-5 fw-normal text-secondary">Actualizat</dt><dd class="col-7 nf-num">17 nov. 2026, 14:32</dd>
                        <dt class="col-5 fw-normal text-secondary">Marcaj audio</dt><dd class="col-7 font-monospace">00:12:47</dd>
                        <dt class="col-5 fw-normal text-secondary">Diacritice</dt><dd class="col-7">ș ț Ș Ț ă â î — „ghilimele” «citat»</dd>
                    </dl>
                    <p class="nf-article__body nf-end-mark mt-3 mb-0">Corpul articolului, în Source Serif, se încheie cu punctul pătrat al redacției</p>
                </div>
            </section>

            <section class="card" aria-labelledby="kit-empty">
                <div class="card-header"><h2 class="card-title" id="kit-empty">{{ __('platform.kit.empty') }}</h2></div>
                <div class="card-body">
                    <x-empty-state icon="news" heading="Încă nu ai articole">
                        Scrie primul articol sau importă arhiva din WordPress.
                        <x-slot:action>
                            <button type="button" class="btn btn-primary"><x-icon name="plus" class="me-1" />Articol nou</button>
                        </x-slot:action>
                    </x-empty-state>
                    <hr>
                    <x-empty-state filtered />
                </div>
            </section>
        </div>

        <div class="col-12">
            <section class="card" aria-labelledby="kit-lists">
                <div class="card-header"><h2 class="card-title" id="kit-lists">{{ __('platform.kit.lists') }}</h2></div>
                <div class="card-body border-bottom">
                    <x-filter-bar class="mb-0">
                        <div class="col-sm-4">
                            <label class="form-label" for="kit-q">Caută</label>
                            <input id="kit-q" type="search" name="q" class="form-control" placeholder="Titlu, autor sau cod articol">
                        </div>
                        <div class="col-sm-auto">
                            <label class="form-label" for="kit-desk">Secție</label>
                            <select id="kit-desk" name="desk" class="form-select">
                                <option value="">Toate</option>
                                <option value="local">Local</option>
                                <option value="delta">Delta</option>
                                <option value="sport">Sport</option>
                            </select>
                        </div>
                    </x-filter-bar>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr>
                                <th scope="col">Titlu</th>
                                <th scope="col">Secție</th>
                                <th scope="col">Autor</th>
                                <th scope="col">Etapă</th>
                                <th scope="col"><span class="visually-hidden">Acțiuni</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($stories as $story)
                                <tr>
                                    <td>
                                        <a href="#kit-lists">{{ $story['headline'] }}</a>
                                        <div class="small text-secondary font-monospace">{{ $story['id'] }}</div>
                                    </td>
                                    <td>{{ $story['desk'] }}</td>
                                    <td>{{ $story['author'] }}</td>
                                    <td><x-stage-badge :kind="$story['stage'][0]" :icon="$story['stage'][1]">{{ $story['stage'][2] }}</x-stage-badge></td>
                                    <td class="text-end">
                                        <x-delete-button :action="route('admin.kit.delete')" :name="$story['id']"
                                            :question="'Ștergi ciorna „'.$story['headline'].'”? Nu poate fi recuperată.'"
                                            confirm="Șterge ciorna" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-list-footer :items="$stories" />
            </section>
        </div>

        <div class="col-12">
            <section class="card" aria-labelledby="kit-icons">
                <div class="card-header"><h2 class="card-title" id="kit-icons">{{ __('platform.kit.icons') }}</h2></div>
                <div class="card-body">
                    <ul class="list-unstyled row row-cols-3 row-cols-sm-4 row-cols-md-6 row-cols-xl-8 g-3 mb-0">
                        @foreach (json_decode((string) file_get_contents(resource_path('icons/manifest.json')), true, flags: JSON_THROW_ON_ERROR) as $set => $names)
                            @continue($set === '$comment')
                            @foreach ($names as $icon)
                                <li class="col text-center">
                                    <x-icon :name="$icon" :size="24" />
                                    <div class="small text-secondary font-monospace text-truncate mt-1">{{ $icon }}</div>
                                </li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
