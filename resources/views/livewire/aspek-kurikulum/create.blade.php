<div wire:ignore.self class="modal fade" id="AspekCreate" tabindex="-1" aria-labelledby="AspekCreateLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            {{-- HEADER --}}
            <div class="modal-header border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar-sm">
                        <div class="avatar-title bg-primary-subtle text-primary rounded-circle fs-20">
                            <i class="ri-book-open-line">
                            </i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">
                            Tambah Aspek Kurikulum
                        </h5>
                        <small class="text-muted">
                            Tambahkan aspek pembinaan generus pada kurikulum
                        </small>
                    </div>
                </div>
                <button type="button" class="btn btn-light btn-icon rounded-circle ms-auto" data-bs-dismiss="modal">
                    <i class="ri-close-line fs-18">
                    </i>
                </button>
            </div>
            {{-- FORM --}}
            <form wire:submit.prevent="save" class="d-flex flex-column overflow-hidden">
                <div class="modal-body">
                    {{-- INFORMASI --}}
                    <div class="alert alert-light border mb-4">
                        <div class="d-flex align-items-start gap-3">
                            <div class="fs-20 text-primary">
                                <i class="ri-information-line">
                                </i>
                            </div>
                            <div>
                                <div class="fw-semibold text-body mb-1">
                                    Konteks Kurikulum
                                </div>
                                <small class="text-muted">
                                    Aspek akan ditambahkan pada:
                                    <span class="fw-semibold text-body">
                                        {{ $periode?->nama_periode ?? '-' }}
                                    </span>
                                    •
                                    <span class="fw-semibold text-body">
                                        {{ $jenjang?->nama_jenjang ?? '-' }}
                                    </span>
                                </small>
                            </div>
                        </div>
                    </div>
                    {{-- INFORMASI ASPEK --}}
                    <div class="mb-4">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">
                                Informasi Aspek
                            </span>
                        </div>
                        <div class="row g-4">
                            {{-- NAMA ASPEK --}}
                            <div class="col-lg-12">
                                <label class="form-label fw-semibold">
                                    Nama Aspek
                                    <span class="text-danger">
                                        *
                                    </span>
                                </label>
                                <input type="text" wire:model.defer="nama_aspek"
                                    class="form-control @error('nama_aspek') is-invalid @enderror"
                                    placeholder="Contoh : Aqidah, Adab, Ibadah">
                                <small class="text-muted mt-1 d-block">
                                    Gunakan nama aspek yang jelas dan mudah dipahami pengurus kelompok
                                </small>
                                @error('nama_aspek')
                                <small class="text-danger d-block mt-1">
                                    {{ $message }}
                                </small>
                                @enderror
                            </div>
                            {{-- URUTAN --}}
                            <div class="col-lg-4">
                                <label class="form-label fw-semibold">
                                    Urutan
                                    <span class="text-danger">
                                        *
                                    </span>
                                </label>
                                <input type="number" min="1" wire:model.defer="urutan"
                                    class="form-control @error('urutan') is-invalid @enderror">
                                @error('urutan')
                                <small class="text-danger d-block mt-1">
                                    {{ $message }}
                                </small>
                                @enderror
                            </div>
                        </div>
                    </div>
                    {{-- DESKRIPSI --}}
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">
                                Deskripsi Tambahan
                            </span>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">
                                Deskripsi
                            </label>
                            <textarea wire:model.defer="deskripsi" class="form-control" rows="3"
                                placeholder="Tambahkan penjelasan atau tujuan aspek kurikulum">
              </textarea>
                            @error('deskripsi')
                            <small class="text-danger d-block mt-1">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>
                    </div>
                </div>
                {{-- FOOTER --}}
                <div class="modal-footer border-0 px-4 pb-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">
                        <i class="ri-close-line me-1">
                        </i>
                        Tutup
                    </button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" wire:loading.attr="disabled"
                        wire:target="save">
                        <span wire:loading.remove wire:target="save">
                            <i class="ri-save-3-line me-1"></i>
                            Simpan Aspek
                        </span>
                        <span wire:loading wire:target="save">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                            Menyimpan...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>