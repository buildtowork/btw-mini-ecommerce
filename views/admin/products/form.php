<?php

/**
 * @var array<string, mixed>|null $product
 * @var array<string, mixed> $old
 * @var list<string> $errors
 * @var list<array<string, mixed>> $categories
 * @var float|int|string $maxUploadMb
 * @var string $csrfToken
 */
$isEdit = $product !== null;
$action = $isEdit ? '/admin/products/' . (int) $product['id'] : '/admin/products';
$currentImage = is_string($old['image'] ?? null) && $old['image'] !== '' ? $old['image'] : null;
?>
<div class="page-head">
    <h1><?= $isEdit ? 'Ubah Produk' : 'Tambah Produk' ?></h1>
    <a class="btn btn-ghost" href="/admin/products">&larr; Kembali</a>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-error" role="alert">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="card form-card">
    <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">

    <div class="form-grid">
        <div class="field">
            <label for="name">Nama produk *</label>
            <input class="input" id="name" name="name" type="text" required maxlength="150" value="<?= e($old['name']) ?>">
        </div>
        <div class="field">
            <label for="slug">Slug URL (opsional)</label>
            <input class="input" id="slug" name="slug" type="text" maxlength="180" value="<?= e($old['slug']) ?>" placeholder="otomatis dari nama">
        </div>
        <div class="field">
            <label for="sku">SKU (opsional)</label>
            <input class="input" id="sku" name="sku" type="text" maxlength="60" value="<?= e($old['sku']) ?>" placeholder="otomatis jika kosong">
        </div>
        <div class="field">
            <label for="category_name">Kategori (opsional)</label>
            <input class="input" id="category_name" name="category_name" type="text" list="category-options" maxlength="100" value="<?= e($old['category_name'] ?? '') ?>" placeholder="Pilih atau ketik kategori baru">
            <datalist id="category-options">
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['name']) ?>"></option>
                <?php endforeach; ?>
            </datalist>
        </div>
        <div class="field">
            <label for="price">Harga (Rp) *</label>
            <input class="input" id="price" name="price" type="number" required min="1000" max="999999999" step="1" value="<?= e($old['price']) ?>" inputmode="numeric">
        </div>
        <div class="field">
            <label for="weight">Berat (gram) *</label>
            <input class="input" id="weight" name="weight" type="number" required min="1" max="30000" step="1" value="<?= e($old['weight']) ?>" inputmode="numeric">
        </div>
        <div class="field">
            <label for="stock">Stok *</label>
            <input class="input" id="stock" name="stock" type="number" required min="0" max="100000" step="1" value="<?= e($old['stock']) ?>" inputmode="numeric">
        </div>
    </div>

    <div class="field">
        <label for="description">Deskripsi (opsional)</label>
        <textarea class="input" id="description" name="description" rows="4" maxlength="2000"><?= e($old['description']) ?></textarea>
    </div>

    <div class="field">
        <label for="image">Gambar produk (JPG, PNG, atau WEBP; maks <?= e((string) $maxUploadMb) ?> MB)</label>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="input-file" data-image-input>
        <?php if ($currentImage !== null): ?>
            <div class="current-image">
                <img src="<?= e($currentImage) ?>" alt="Gambar saat ini" width="96" height="96" data-image-preview>
                <label class="checkbox"><input type="checkbox" name="remove_image" value="1"> Hapus gambar saat ini</label>
            </div>
        <?php else: ?>
            <div class="current-image" data-image-preview-wrap hidden>
                <img src="/assets/img/placeholder.svg" alt="Pratinjau gambar" width="96" height="96" data-image-preview>
            </div>
        <?php endif; ?>
    </div>

    <div class="field">
        <label class="checkbox"><input type="checkbox" name="is_active" value="1" <?= (int) $old['is_active'] === 1 ? 'checked' : '' ?>> Tampilkan produk di toko (aktif)</label>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Produk' ?></button>
        <a class="btn btn-ghost" href="/admin/products">Batal</a>
    </div>
</form>
