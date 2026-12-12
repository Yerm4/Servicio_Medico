<?php $modalId = 'modalRegistrarOferta'; $modalTitulo = 'Registrar Oferta Académica'; $modalClase = ''; $modalCardClase = ''; $modalCerradoPor = 'any'; $modalCierre = true; $modalNotaRequerido = true; include __DIR__ . '/partials/modal-inicio.php'; ?>

        <form class="form-configuracion-flex" id="formRegistrarOferta">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

                <label for="id_nucleo_oferta" class="form-card__label col-flexible"><span class="texto-label-negrita">Seleccione el Núcleo</span>
                    <select class="form-card__input" id="id_nucleo_oferta" name="id_nucleo" required>
                        <option value="" disabled selected>Seleccione una sede...</option>
                        <?php if (!empty($nucleos)): ?>
                            <?php foreach ($nucleos as $n): ?>
                                <option value="<?= $n['id_nucleo'] ?>"><?= e($n['nombre_nucleo']) ?></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="" disabled>No hay núcleos disponibles</option>
                        <?php endif; ?>
                    </select>
                </label>

                <div class="form-card__label">
                    <div class="oferta-pnf-encabezado">
                        <span class="texto-label-negrita">Seleccione el/los PNF</span>
                        <?php if (!empty($pnfs)): ?>
                            <label class="oferta-pnf-todos">
                                <input type="checkbox" id="seleccionarTodosPnfs">
                                <span>Seleccionar todos</span>
                            </label>
                        <?php endif; ?>
                    </div>

                    <div id="pnf-checkbox-group">
                        <?php if (!empty($pnfs)): ?>
                            <?php foreach ($pnfs as $pnf): ?>
                                <label class="pnf-checkbox-label">
                                    <input type="checkbox" name="id_pnf[]" value="<?= $pnf['id_pnf'] ?>" class="pnf-checkbox">
                                    <span class="pnf-checkbox-nombre"><?= e($pnf['nombre_pnf']) ?></span>
                                    <small class="pnf-badge-asignado">(Ya asignado)</small>
                                </label>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="oferta-pnf-vacio">No hay PNFs disponibles</span>
                        <?php endif; ?>
                    </div>
                </div>

            <div class="form-card__button-grid class-margin-top-10">
                <button type="button" class="form-card__button form-card__button--danger" data-cerrar-modal>Cancelar</button>
                <button type="submit" class="form-card__button">Guardar Oferta Academica</button>
            </div>
        </form>
    </div>
<?php include __DIR__ . '/partials/modal-cierre.php'; ?>