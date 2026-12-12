<dialog id="<?= e($modalId) ?>" class="modal-crud<?= !empty($modalClase) ? ' ' . e($modalClase) : '' ?>" closedby="<?= e($modalCerradoPor ?? 'any') ?>">
    <div class="form-card<?= !empty($modalCardClase) ? ' ' . e($modalCardClase) : '' ?>">
        <h3 class="form-card__title"><?= e($modalTitulo) ?></h3>
<?php if (!empty($modalNotaRequerido)): ?>
        <p class="campo-requerido-nota"><span class="campo-requerido" aria-hidden="true">*</span> Campos requeridos</p>
<?php endif; ?>
