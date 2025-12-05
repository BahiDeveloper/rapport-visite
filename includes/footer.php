<!-- /includes/ -->
<!-- Scripts de base -->
<?php
$baseUrl = $baseUrl ?? '';
if ($baseUrl !== '' && substr($baseUrl, -1) !== '/') {
    $baseUrl .= '/';
}

$includeApiUtils = $includeApiUtils ?? true;
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Scripts personnalisés - Ordre important! -->
<?php if ($includeApiUtils): ?>
<script src="<?php echo $baseUrl; ?>assets/js/api-utils.js"></script>
<?php endif; ?>
<script src="<?php echo $baseUrl; ?>assets/js/client-search.js"></script>
<script src="<?php echo $baseUrl; ?>assets/js/form-validation.js"></script>
<script src="<?php echo $baseUrl; ?>assets/js/navigation.js"></script>
<script src="<?php echo $baseUrl; ?>assets/js/pdf-generation.js"></script>
<script src="<?php echo $baseUrl; ?>assets/js/image-optimization.js"></script>
<script src="<?php echo $baseUrl; ?>assets/js/ouvrage-management.js"></script>
<!-- Commenté: <script src="<?php echo $baseUrl; ?>assets/js/ouvrage-manager.js"></script> -->
<!-- <script src="<?php echo $baseUrl; ?>assets/js/form-autosave.js"></script> -->
 <script src="<?php echo $baseUrl; ?>assets/js/offline-photo-store.js"></script>
<script src="<?php echo $baseUrl; ?>assets/js/reliable-form-save.js"></script>
</body>

</html>